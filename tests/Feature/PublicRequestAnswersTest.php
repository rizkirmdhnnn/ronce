<?php

use App\Enums\BookingModel;
use App\Enums\ServiceStatus;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\Workspace;
use App\Services\PublicRequestService;
use Carbon\CarbonImmutable;

test('empty form answers are not persisted as null entries', function () {
    $workspace = Workspace::factory()->create(['timezone' => 'Asia/Jakarta']);
    $service = Service::factory()->forWorkspace($workspace)->create([
        'booking_model' => BookingModel::Appointment,
        'status' => ServiceStatus::Published,
        'duration_minutes' => 60,
        'slot_interval_minutes' => 60,
        'min_lead_time_hours' => 0,
        'max_booking_days_ahead' => 60,
        'is_public' => true,
    ]);

    $date = CarbonImmutable::now($workspace->timezone)->addDays(5);

    while ($date->dayOfWeek === 0) {
        $date = $date->addDay();
    }

    $service->availabilityRules()->create([
        'day_of_week' => $date->dayOfWeek,
        'start_time' => '09:00',
        'end_time' => '17:00',
    ]);

    $result = app(PublicRequestService::class)->submit($service, [
        'booker_name' => 'Tamu Uji',
        'booker_email' => 'tamu@example.test',
        'requested_date' => $date->toDateString(),
        'requested_start_time' => '10:00',
        'consent' => true,
        'answers' => [
            'brief' => '',
            'event_name' => null,
            'project_title' => '   ',
        ],
    ]);

    $inquiry = $result['inquiry'];

    expect($inquiry)->toBeInstanceOf(Inquiry::class)
        ->and($inquiry->answers)->toBe([]);
});
