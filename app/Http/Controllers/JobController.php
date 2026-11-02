<?php

namespace App\Http\Controllers;

use App\Enums\JobStatus;
use App\Models\Booking;
use App\Models\Job;
use App\Services\JobService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JobController extends Controller
{
    public function index(Request $request, WorkspaceContext $context, WorkspacePermission $permissions): Response
    {
        $this->authorize('viewAny', Job::class);

        $workspace = $context->workspace();
        $membership = $context->membership();
        $canAll = $permissions->can($request->user('web'), 'job.view.all');
        $canCustomer = $permissions->can($request->user('web'), 'customer.view');

        $query = $workspace->jobs()
            ->with(['customer:id,name,email,phone', 'booking', 'activeAssignments'])
            ->latest();

        if (! $canAll) {
            $query->whereHas('activeAssignments', fn ($builder) => $builder->where('workspace_membership_id', $membership->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(function ($builder) use ($search) {
                $builder->where('reference', 'like', $search)
                    ->orWhere('title', 'like', $search);
            });
        }

        $jobs = $query->paginate(20)->withQueryString()->through(fn (Job $job) => [
            'id' => $job->id,
            'reference' => $job->reference,
            'title' => $job->title,
            'status' => $job->status->value,
            'status_label' => $job->status->label(),
            'due_date' => $job->due_date?->toDateString(),
            'customer_name' => $job->customer?->name,
            'customer' => $canCustomer ? $job->customer : null,
            'booking_reference' => $job->booking?->reference,
            'assignee_count' => $job->activeAssignments->count(),
        ]);

        return Inertia::render('workspace/jobs/index', [
            'jobs' => $jobs,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
            'statuses' => collect(JobStatus::cases())->map(fn ($status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
            'scope' => $canAll ? 'all' : 'assigned',
        ]);
    }

    public function show(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        string $job,
    ): Response {
        $workspace = $context->workspace();
        $record = $workspace->jobs()
            ->with([
                'customer:id,name,email,phone',
                'booking:id,reference,status,local_date,location,workspace_id',
                'quotation:id,reference,total_minor,workspace_id',
                'activeAssignments.membership.user',
                'tasks.assignee.user',
                'deliveryLinks',
                'invoices',
                'activityLogs',
            ])
            ->findOrFail($job);

        $this->authorize('view', $record);

        $canAll = $permissions->can($request->user('web'), 'job.view.all');
        $canCustomer = $permissions->can($request->user('web'), 'customer.view');
        $canAssign = $permissions->can($request->user('web'), 'job.assign');
        $canManageInternal = $permissions->can($request->user('web'), 'job.manage');
        $canUpdate = $request->user('web')->can('update', $record);

        $members = $workspace->memberships()
            ->with('user')
            ->where('status', 'ACTIVE')
            ->get()
            ->map(fn ($membership) => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'role' => $membership->role->label(),
            ]);

        return Inertia::render('workspace/jobs/show', [
            'job' => [
                'id' => $record->id,
                'reference' => $record->reference,
                'title' => $record->title,
                'description' => $record->description,
                'status' => $record->status->value,
                'status_label' => $record->status->label(),
                'due_date' => $record->due_date?->toDateString(),
                'customer_name' => $record->customer?->name,
                'customer' => $canCustomer ? $record->customer : null,
                'booking' => $record->booking,
                'quotation' => $record->quotation && $canCustomer ? [
                    'id' => $record->quotation->id,
                    'reference' => $record->quotation->reference,
                    'total_minor' => $record->quotation->total_minor,
                ] : null,
                'customer_notes' => $record->customer_notes,
                'internal_notes' => $canManageInternal ? $record->internal_notes : null,
                'completed_at' => $record->completed_at?->toIso8601String(),
                'assignments' => $canManageInternal ? $record->activeAssignments->map(fn ($assignment) => [
                    'id' => $assignment->id,
                    'membership_id' => $assignment->workspace_membership_id,
                    'name' => $assignment->membership->user->name,
                    'role' => $assignment->membership->role->label(),
                ])->values() : [],
                'tasks' => $record->tasks->map(fn ($task) => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'notes' => $task->notes,
                    'is_done' => $task->is_done,
                    'due_date' => $task->due_date?->toDateString(),
                    'assignee' => $task->assignee?->user?->name,
                ])->values(),
                'delivery_links' => $record->deliveryLinks->map(fn ($link) => [
                    'id' => $link->id,
                    'label' => $link->label,
                    'url' => $link->url,
                    'visibility' => $link->visibility->value,
                    'visibility_label' => $link->visibility->label(),
                ])->values(),
                'invoices' => $canCustomer ? $record->invoices->map(fn ($invoice) => [
                    'id' => $invoice->id,
                    'number' => $invoice->number,
                    'total_minor' => $invoice->total_minor,
                    'outstanding_minor' => $invoice->outstandingTotalMinor(),
                ])->values() : [],
                'activity' => $canManageInternal ? $record->activityLogs : [],
            ],
            'allowedTransitions' => collect($record->status->allowedTransitions())->map(fn ($status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
            'members' => $canAssign ? $members : [],
            'can' => [
                'update' => $canUpdate,
                'assign' => $canAssign,
                'manage' => $canManageInternal,
                'view_all' => $canAll,
            ],
        ]);
    }

    public function store(Request $request, WorkspaceContext $context, JobService $jobs): RedirectResponse
    {
        $this->authorize('create', Job::class);

        $workspace = $context->workspace();

        $data = $request->validate([
            'booking_id' => ['required', 'integer'],
        ]);

        $booking = Booking::query()
            ->where('workspace_id', $workspace->id)
            ->with(['customer', 'job'])
            ->whereKey($data['booking_id'])
            ->firstOrFail();

        if (! $booking->isConfirmed()) {
            return back()->withErrors(['booking' => 'Pekerjaan hanya dapat dibuat dari booking yang sudah dikonfirmasi.']);
        }

        $job = $jobs->createFromBooking($booking, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pekerjaan '.$job->reference.' dibuat.']);

        return to_route('workspace.jobs.show', [
            'workspace' => $workspace->slug,
            'job' => $job->id,
        ]);
    }

    public function update(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        JobService $jobs,
        string $job,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('update', $record);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'customer_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (! $permissions->can($request->user('web'), 'job.manage')) {
            unset($data['internal_notes']);
        }

        $jobs->updateDetails($record, $data, $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pekerjaan diperbarui.']);

        return back();
    }

    public function updateStatus(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('update', $record);

        $data = $request->validate([
            'status' => ['required', Rule::enum(JobStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $jobs->updateStatus($record, JobStatus::from($data['status']), $request->user('web'), $data['note'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status pekerjaan diperbarui.']);

        return back();
    }

    public function assign(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('assign', $record);

        $data = $request->validate([
            'membership_id' => ['required', 'integer'],
        ]);

        $jobs->assign($record, (int) $data['membership_id'], $request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Anggota ditugaskan.']);

        return back();
    }

    public function unassign(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
        string $assignment,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('assign', $record);

        $assignmentRecord = $record->assignments()->findOrFail($assignment);
        $jobs->unassign($record, $assignmentRecord, $request->user('web'));

        return back();
    }

    public function storeTask(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('updateTask', $record);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'assigned_membership_id' => ['nullable', 'integer'],
        ]);

        $jobs->addTask($record, $data, $request->user('web'));

        return back();
    }

    public function updateTask(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
        string $task,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('updateTask', $record);

        $taskRecord = $record->tasks()->findOrFail($task);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_done' => ['sometimes', 'boolean'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'assigned_membership_id' => ['nullable', 'integer'],
        ]);

        $jobs->updateTask($record, $taskRecord, $data, $request->user('web'));

        return back();
    }

    public function destroyTask(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
        string $task,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('updateTask', $record);

        $taskRecord = $record->tasks()->findOrFail($task);
        $jobs->deleteTask($record, $taskRecord, $request->user('web'));

        return back();
    }

    public function storeDeliveryLink(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('update', $record);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:160'],
            'url' => ['required', 'url', 'max:1000'],
            'visibility' => ['required', 'in:INTERNAL,CUSTOMER_SHARED'],
        ]);

        $jobs->addDeliveryLink($record, $data, $request->user('web'));

        return back();
    }

    public function destroyDeliveryLink(
        Request $request,
        WorkspaceContext $context,
        JobService $jobs,
        string $job,
        string $link,
    ): RedirectResponse {
        $record = $context->workspace()->jobs()->findOrFail($job);
        $this->authorize('update', $record);

        $jobs->removeDeliveryLink($record, (int) $link, $request->user('web'));

        return back();
    }
}
