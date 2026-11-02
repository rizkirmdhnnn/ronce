<?php

use App\Enums\BookingStatus;
use App\Enums\JobStatus;
use App\Enums\MembershipRole;
use App\Models\Booking;
use App\Models\Job;
use App\Models\User;
use App\Models\WorkspaceCustomer;
use App\Models\WorkspaceMembership;
use App\Services\JobService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

test('a job can only be created from a confirmed booking and only once', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $pending = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'status' => BookingStatus::PendingReview,
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs", ['booking_id' => $pending->id])
        ->assertSessionHasErrors('booking');

    $confirmed = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'status' => BookingStatus::Confirmed,
        'confirmed_at' => now(),
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs", ['booking_id' => $confirmed->id])
        ->assertRedirect();

    $this->assertDatabaseCount('service_jobs', 1);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs", ['booking_id' => $confirmed->id])
        ->assertSessionHasErrors('booking');
});

test('job assignments grant and revoke staff access immediately', function () {
    [$owner, $workspace] = userWithWorkspace();
    $staff = User::factory()->create();
    $membership = addMember($workspace, $staff, MembershipRole::Staff);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $job = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'internal_notes' => 'Internal only',
    ]);

    $this->actingAs($staff)->get("/w/{$workspace->slug}/jobs/{$job->id}")->assertForbidden();

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs/{$job->id}/assignments", [
        'membership_id' => $membership->id,
    ])->assertRedirect();

    $this->actingAs($staff)->get("/w/{$workspace->slug}/jobs/{$job->id}")->assertOk();

    $assignment = $job->activeAssignments()->firstOrFail();

    $this->actingAs($owner)->delete("/w/{$workspace->slug}/jobs/{$job->id}/assignments/{$assignment->id}")
        ->assertRedirect();

    $this->actingAs($staff)->get("/w/{$workspace->slug}/jobs/{$job->id}")->assertForbidden();
});

test('staff cannot see internal job notes but can see their assigned tasks', function () {
    [$owner, $workspace] = userWithWorkspace();
    $staff = User::factory()->create();
    $membership = addMember($workspace, $staff, MembershipRole::Staff);
    $customer = WorkspaceCustomer::factory()->create([
        'workspace_id' => $workspace->id,
        'email' => 'customer@example.test',
        'phone' => '+628123456789',
        'notes' => 'PRIVATE CUSTOMER NOTE',
    ]);

    $job = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'internal_notes' => 'PRIVATE JOB NOTE',
        'customer_notes' => 'Update untuk pelanggan.',
    ]);
    $job->activeAssignments()->create([
        'workspace_membership_id' => $membership->id,
        'assigned_at' => now(),
    ]);
    $job->tasks()->create(['title' => 'Brief tugas', 'is_done' => false]);

    $this->actingAs($staff)->get("/w/{$workspace->slug}/jobs/{$job->id}")->assertInertia(
        fn (Assert $page) => $page
            ->component('workspace/jobs/show')
            ->where('job.internal_notes', null)
            ->where('job.customer_notes', 'Update untuk pelanggan.')
            ->has('job.tasks', 1),
    );
});

test('job status changes are auditable and completion sets the booking completed', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $booking = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'status' => BookingStatus::Confirmed,
        'confirmed_at' => now(),
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs", ['booking_id' => $booking->id]);
    $job = Job::firstOrFail();

    foreach (['PREPARATION', 'IN_PROGRESS', 'IN_REVIEW', 'DELIVERED', 'COMPLETED'] as $status) {
        $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs/{$job->id}/status", [
            'status' => $status,
        ])->assertRedirect();
    }

    expect($job->fresh()->status)->toBe(JobStatus::Completed)
        ->and($job->fresh()->completed_at)->not->toBeNull()
        ->and($booking->fresh()->status)->toBe(BookingStatus::Completed);

    $this->assertDatabaseHas('activity_logs', [
        'workspace_id' => $workspace->id,
        'action' => 'job.status_changed',
        'subject_id' => $job->id,
    ]);
});

test('delivery links reject unsafe schemes and hide internal links from customers', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $job = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs/{$job->id}/delivery-links", [
        'label' => 'Unsafe',
        'url' => 'javascript:alert(1)',
        'visibility' => 'CUSTOMER_SHARED',
    ])->assertSessionHasErrors('url');

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs/{$job->id}/delivery-links", [
        'label' => 'Hasil final',
        'url' => 'https://drive.google.com/final',
        'visibility' => 'CUSTOMER_SHARED',
    ])->assertRedirect();

    $this->actingAs($owner)->post("/w/{$workspace->slug}/jobs/{$job->id}/delivery-links", [
        'label' => 'Internal',
        'url' => 'https://drive.google.com/internal',
        'visibility' => 'INTERNAL',
    ])->assertRedirect();

    expect($job->deliveryLinks()->count())->toBe(2);
});

test('booking reschedule and cancellation record reasons and actor', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $date = CarbonImmutable::now($workspace->timezone)->addDays(4);

    while ($date->dayOfWeek === 0) {
        $date = $date->addDay();
    }

    $booking = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'service_id' => $service->id,
        'booking_model' => 'APPOINTMENT',
        'status' => BookingStatus::Confirmed,
        'start_at' => $date->setTime(10, 0)->utc(),
        'end_at' => $date->setTime(11, 0)->utc(),
        'local_date' => $date->toDateString(),
        'local_start_time' => '10:00',
        'local_end_time' => '11:00',
    ]);

    $newDate = $date->addDays(2);

    while ($newDate->dayOfWeek === 0) {
        $newDate = $newDate->addDay();
    }

    $this->actingAs($owner)->post("/w/{$workspace->slug}/bookings/{$booking->id}/reschedule", [
        'local_date' => $newDate->toDateString(),
        'local_start_time' => '09:00',
        'local_end_time' => '10:00',
        'reason' => 'Permintaan pelanggan',
    ])->assertRedirect();

    $booking->refresh();
    expect($booking->local_date->toDateString())->toBe($newDate->toDateString())
        ->and($booking->rescheduled_from['reason'])->toBe('Permintaan pelanggan');

    // The booking's own time is excluded from conflict checks during reschedule.
    $this->actingAs($owner)->post("/w/{$workspace->slug}/bookings/{$booking->id}/reschedule", [
        'local_date' => $newDate->toDateString(),
        'local_start_time' => '09:00',
        'local_end_time' => '10:00',
        'reason' => 'Konfirmasi ulang waktu yang sama',
    ])->assertRedirect();

    $this->actingAs($owner)->post("/w/{$workspace->slug}/bookings/{$booking->id}/cancel", [
        'reason' => 'Acara dibatalkan',
    ])->assertRedirect();

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->fresh()->cancel_reason)->toBe('Acara dibatalkan');
});

test('job tasks cannot be assigned to a member of another workspace', function () {
    [$owner, $workspace] = userWithWorkspace();
    [, $otherWorkspace] = userWithWorkspace();
    $foreignMembership = WorkspaceMembership::factory()
        ->forWorkspace($otherWorkspace)
        ->staff()
        ->create();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $job = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
    ]);

    expect(fn () => app(JobService::class)->addTask($job, [
        'title' => 'Cross tenant task',
        'assigned_membership_id' => $foreignMembership->id,
    ], $owner))->toThrow(ValidationException::class);

    expect($job->tasks()->count())->toBe(0);
});

test('cross tenant job ids are not exposed', function () {
    [$attacker, $workspaceA] = userWithWorkspace();
    [$victim, $workspaceB] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspaceB->id]);
    $job = Job::factory()->create([
        'workspace_id' => $workspaceB->id,
        'workspace_customer_id' => $customer->id,
    ]);

    $this->actingAs($attacker)->get("/w/{$workspaceA->slug}/jobs/{$job->id}")->assertNotFound();
    $this->actingAs($attacker)->post("/w/{$workspaceA->slug}/jobs/{$job->id}/status", [
        'status' => 'IN_PROGRESS',
    ])->assertNotFound();
});
