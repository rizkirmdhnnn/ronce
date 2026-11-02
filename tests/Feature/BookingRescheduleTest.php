<?php

use App\Enums\BookingModel;
use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Models\Booking;
use App\Models\Service;
use App\Models\WorkspaceCustomer;

test('rescheduling an event booking keeps the date range coherent', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = Service::factory()->forWorkspace($workspace)->create([
        'booking_model' => BookingModel::EventDate,
        'status' => ServiceStatus::Published,
    ]);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $booking = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'service_id' => $service->id,
        'booking_model' => 'EVENT_DATE',
        'status' => BookingStatus::Confirmed,
        'start_at' => null,
        'end_at' => null,
        'local_date' => '2026-12-05',
        'local_end_date' => '2026-12-06',
        'local_start_time' => '08:00',
        'local_end_time' => '17:00',
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/bookings/{$booking->id}/reschedule", [
        'local_date' => '2026-12-12',
        'local_end_date' => '2026-12-13',
        'local_start_time' => '09:00',
        'local_end_time' => '18:00',
        'reason' => 'Venue berpindah tanggal',
    ])->assertRedirect();

    $booking->refresh();

    expect($booking->local_date->toDateString())->toBe('2026-12-12')
        ->and($booking->local_end_date?->toDateString())->toBe('2026-12-13')
        ->and($booking->rescheduled_from['local_end_date'])->toBe('2026-12-06');
});

test('rescheduling without an end date collapses the range to a single day', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = Service::factory()->forWorkspace($workspace)->create([
        'booking_model' => BookingModel::EventDate,
        'status' => ServiceStatus::Published,
    ]);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $booking = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'service_id' => $service->id,
        'booking_model' => 'EVENT_DATE',
        'status' => BookingStatus::Confirmed,
        'start_at' => null,
        'end_at' => null,
        'local_date' => '2026-12-05',
        'local_end_date' => '2026-12-06',
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/bookings/{$booking->id}/reschedule", [
        'local_date' => '2026-12-20',
        'reason' => 'Acara dipadatkan menjadi satu hari',
    ])->assertRedirect();

    $booking->refresh();

    expect($booking->local_date->toDateString())->toBe('2026-12-20')
        ->and($booking->local_end_date?->toDateString())->toBe('2026-12-20');
});

test('an end date before the start date is rejected', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = Service::factory()->forWorkspace($workspace)->create([
        'booking_model' => BookingModel::EventDate,
        'status' => ServiceStatus::Published,
    ]);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $booking = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'service_id' => $service->id,
        'booking_model' => 'EVENT_DATE',
        'status' => BookingStatus::Confirmed,
        'local_date' => '2026-12-05',
        'local_end_date' => '2026-12-06',
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/bookings/{$booking->id}/reschedule", [
        'local_date' => '2026-12-20',
        'local_end_date' => '2026-12-19',
        'reason' => 'Tanggal tidak valid',
    ])->assertSessionHasErrors('local_end_date');

    $booking->refresh();

    expect($booking->local_date->toDateString())->toBe('2026-12-05');
});
