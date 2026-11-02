<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\DeliveryVisibility;
use App\Enums\JobStatus;
use App\Models\Booking;
use App\Models\Job;
use App\Models\JobAssignment;
use App\Models\JobTask;
use App\Models\User;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobService
{
    public function __construct(
        protected SequenceService $sequences,
        protected ActivityLogger $activity,
        protected OutboxService $outbox,
    ) {}

    public function createFromBooking(Booking $booking, User $actor): Job
    {
        if (! $booking->isConfirmed()) {
            throw ValidationException::withMessages([
                'booking' => 'Pekerjaan hanya dapat dibuat dari booking yang sudah dikonfirmasi.',
            ]);
        }

        if ($booking->job()->exists()) {
            throw ValidationException::withMessages([
                'booking' => 'Booking ini sudah memiliki pekerjaan.',
            ]);
        }

        return DB::transaction(function () use ($booking, $actor) {
            $job = Job::query()->create([
                'workspace_id' => $booking->workspace_id,
                'booking_id' => $booking->id,
                'quotation_id' => $booking->quotation_id,
                'workspace_customer_id' => $booking->workspace_customer_id,
                'reference' => $this->sequences->next('job', $booking->workspace_id, 'JOB'),
                'title' => $booking->service_snapshot['name'] ?? 'Pekerjaan',
                'description' => $booking->notes,
                'status' => JobStatus::NotStarted,
                'due_date' => $booking->local_date,
                'created_by' => $actor->id,
            ]);

            $this->activity->log($booking->workspace, 'job.created', $job, [
                'reference' => $job->reference,
                'booking_reference' => $booking->reference,
            ], $actor);

            $this->outbox->queue($booking->workspace, 'job.created', $booking->customer?->email, [
                'job_reference' => $job->reference,
                'booking_reference' => $booking->reference,
            ]);

            return $job->fresh(['customer', 'booking']);
        });
    }

    public function updateStatus(Job $job, JobStatus $status, User $actor, ?string $note = null): Job
    {
        return DB::transaction(function () use ($job, $status, $actor, $note) {
            $job = Job::query()->lockForUpdate()->findOrFail($job->id);

            if ($job->status === $status) {
                return $job;
            }

            if (! $job->status->canTransitionTo($status)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status pekerjaan tidak diizinkan dari status saat ini.',
                ]);
            }

            $job->update([
                'status' => $status,
                'completed_at' => $status === JobStatus::Completed ? now() : $job->completed_at,
            ]);

            if ($status === JobStatus::Completed && $job->booking?->status === BookingStatus::Confirmed) {
                $job->booking->update([
                    'status' => BookingStatus::Completed,
                ]);
            }

            $this->activity->log($job->workspace, 'job.status_changed', $job, [
                'from' => $job->getOriginal('status'),
                'to' => $status->value,
                'note' => $note,
            ], $actor);

            $this->outbox->queue($job->workspace, 'job.status_changed', $job->customer?->email, [
                'job_reference' => $job->reference,
                'status' => $status->value,
            ]);

            return $job->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDetails(Job $job, array $data, User $actor): Job
    {
        $job->update(array_filter([
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'internal_notes' => $data['internal_notes'] ?? null,
            'customer_notes' => $data['customer_notes'] ?? null,
        ], fn ($value) => $value !== null));

        $this->activity->log($job->workspace, 'job.updated', $job, [], $actor);

        return $job->fresh();
    }

    public function assign(Job $job, int $membershipId, User $actor): JobAssignment
    {
        $membership = WorkspaceMembership::query()
            ->where('workspace_id', $job->workspace_id)
            ->where('status', 'ACTIVE')
            ->findOrFail($membershipId);

        return DB::transaction(function () use ($job, $membership, $actor) {
            $assignment = JobAssignment::query()->firstOrCreate(
                [
                    'job_id' => $job->id,
                    'workspace_membership_id' => $membership->id,
                ],
                [
                    'assigned_by' => $actor->id,
                    'assigned_at' => now(),
                ],
            );

            if ($assignment->removed_at !== null) {
                $assignment->update(['removed_at' => null, 'assigned_at' => now(), 'assigned_by' => $actor->id]);
            }

            $this->activity->log($job->workspace, 'job.assigned', $job, [
                'membership_id' => $membership->id,
                'member' => $membership->user->name,
            ], $actor);

            $this->outbox->queue($job->workspace, 'job.assigned', $membership->user->email, [
                'job_reference' => $job->reference,
                'title' => $job->title,
            ]);

            return $assignment->fresh();
        });
    }

    public function unassign(Job $job, JobAssignment $assignment, User $actor): void
    {
        if ($assignment->job_id !== $job->id) {
            abort(404);
        }

        $assignment->update(['removed_at' => now()]);

        $this->activity->log($job->workspace, 'job.unassigned', $job, [
            'membership_id' => $assignment->workspace_membership_id,
        ], $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addTask(Job $job, array $data, User $actor): JobTask
    {
        $this->assertTaskAssigneeBelongsToWorkspace($job, $data['assigned_membership_id'] ?? null);

        $task = $job->tasks()->create([
            'title' => $data['title'],
            'notes' => $data['notes'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'assigned_membership_id' => $data['assigned_membership_id'] ?? null,
            'sort_order' => (int) $job->tasks()->max('sort_order') + 1,
        ]);

        $this->activity->log($job->workspace, 'job.task_created', $job, [
            'task' => $task->title,
        ], $actor);

        return $task;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTask(Job $job, JobTask $task, array $data, User $actor): JobTask
    {
        if ($task->job_id !== $job->id) {
            abort(404);
        }

        if (array_key_exists('assigned_membership_id', $data)) {
            $this->assertTaskAssigneeBelongsToWorkspace($job, $data['assigned_membership_id']);
        }

        $done = array_key_exists('is_done', $data) ? (bool) $data['is_done'] : $task->is_done;

        $task->update([
            'title' => $data['title'] ?? $task->title,
            'notes' => $data['notes'] ?? $task->notes,
            'is_done' => $done,
            'completed_at' => $done ? ($task->completed_at ?? now()) : null,
            'due_date' => $data['due_date'] ?? $task->due_date,
            'assigned_membership_id' => $data['assigned_membership_id'] ?? $task->assigned_membership_id,
        ]);

        $this->activity->log($job->workspace, 'job.task_updated', $job, [
            'task' => $task->title,
            'is_done' => $task->is_done,
        ], $actor);

        return $task->fresh();
    }

    public function deleteTask(Job $job, JobTask $task, User $actor): void
    {
        if ($task->job_id !== $job->id) {
            abort(404);
        }

        $task->delete();

        $this->activity->log($job->workspace, 'job.task_deleted', $job, [
            'task' => $task->title,
        ], $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addDeliveryLink(Job $job, array $data, User $actor): void
    {
        $url = $data['url'];

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            throw ValidationException::withMessages([
                'url' => 'Tautan harus berupa URL http atau https yang valid.',
            ]);
        }

        $job->deliveryLinks()->create([
            'label' => $data['label'],
            'url' => $url,
            'visibility' => $data['visibility'] ?? DeliveryVisibility::Internal,
            'created_by' => $actor->id,
        ]);

        $this->activity->log($job->workspace, 'job.delivery_link_added', $job, [
            'label' => $data['label'],
            'visibility' => $data['visibility'] ?? DeliveryVisibility::Internal->value,
        ], $actor);
    }

    protected function assertTaskAssigneeBelongsToWorkspace(Job $job, ?int $membershipId): void
    {
        if ($membershipId === null) {
            return;
        }

        $exists = WorkspaceMembership::query()
            ->where('workspace_id', $job->workspace_id)
            ->where('status', 'ACTIVE')
            ->whereKey($membershipId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'assigned_membership_id' => 'Anggota yang dipilih bukan anggota aktif workspace ini.',
            ]);
        }
    }

    public function removeDeliveryLink(Job $job, int $linkId, User $actor): void
    {
        $link = $job->deliveryLinks()->findOrFail($linkId);
        $link->delete();

        $this->activity->log($job->workspace, 'job.delivery_link_removed', $job, [
            'label' => $link->label,
        ], $actor);
    }
}
