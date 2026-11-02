<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use App\Services\BookingService;
use App\Services\SecureAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function nextBookableDate(Workspace $workspace): string
{
    $date = CarbonImmutable::now($workspace->timezone)->addDay();

    while ($date->dayOfWeek === 0) {
        $date = $date->addDay();
    }

    return $date->toDateString();
}

function appointmentPayload(string $date, string $key = 'public-key-1'): array
{
    return [
        'booker_name' => 'Pelanggan Tamu',
        'booker_email' => 'tamu@example.test',
        'booker_phone' => '+6281234567000',
        'requested_date' => $date,
        'requested_start_time' => '09:00',
        'consent' => true,
        'idempotency_key' => $key,
    ];
}

test('a guest can submit an appointment request without creating an account', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $date = nextBookableDate($workspace);

    $response = $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", appointmentPayload($date));

    $response->assertRedirect();
    $location = $response->headers->get('Location');
    expect($location)->toContain('/access/');

    $inquiry = Inquiry::where('workspace_id', $workspace->id)->firstOrFail();
    expect($inquiry->status->value)->toBe('NEW')
        ->and($inquiry->booker_email)->toBe('tamu@example.test')
        ->and($inquiry->booking)->not->toBeNull()
        ->and($inquiry->booking->status)->toBe(BookingStatus::PendingReview);

    $this->assertDatabaseCount('users', 1); // only the workspace owner
    $this->assertDatabaseCount('customer_accounts', 0);

    $token = str($location)->after('/access/')->toString();
    $this->get("/access/{$token}")->assertInertia(
        fn (Assert $page) => $page
            ->component('access/show')
            ->where('payload.reference', $inquiry->reference)
            ->where('payload.status', 'NEW'),
    );
});

test('an unavailable or past appointment slot is rejected server side', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $date = nextBookableDate($workspace);

    $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", [
        ...appointmentPayload($date),
        'requested_start_time' => '03:00',
    ])->assertSessionHasErrors('requested_start_time');

    $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", [
        ...appointmentPayload($date),
        'requested_date' => now($workspace->timezone)->subDay()->toDateString(),
    ])->assertSessionHasErrors('requested_date');

    $this->assertDatabaseCount('inquiries', 0);
});

test('two confirmed appointments cannot overlap', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $date = nextBookableDate($workspace);
    $start = CarbonImmutable::parse($date.' 09:00', $workspace->timezone);

    $first = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'service_id' => $service->id,
        'booking_model' => 'APPOINTMENT',
        'start_at' => $start->utc(),
        'end_at' => $start->addHour()->utc(),
        'local_date' => $date,
        'local_start_time' => '09:00',
        'local_end_time' => '10:00',
        'status' => BookingStatus::PendingReview,
    ]);

    $second = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'service_id' => $service->id,
        'booking_model' => 'APPOINTMENT',
        'start_at' => $start->addMinutes(30)->utc(),
        'end_at' => $start->addMinutes(90)->utc(),
        'local_date' => $date,
        'local_start_time' => '09:30',
        'local_end_time' => '10:30',
        'status' => BookingStatus::PendingReview,
    ]);

    app(BookingService::class)->confirm($first, $owner);

    try {
        app(BookingService::class)->confirm($second, $owner);
        $this->fail('Expected a validation exception for the overlapping booking.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('booking');
    } catch (Throwable $exception) {
        throw $exception;
    }

    expect($first->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($second->fresh()->status)->toBe(BookingStatus::PendingReview);
});

test('the database constraint prevents overlapping confirmed bookings even outside the service layer', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $date = nextBookableDate($workspace);
    $start = CarbonImmutable::parse($date.' 09:00', $workspace->timezone);

    Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'service_id' => $service->id,
        'booking_model' => 'APPOINTMENT',
        'start_at' => $start->utc(),
        'end_at' => $start->addHour()->utc(),
        'local_date' => $date,
        'local_start_time' => '09:00',
        'local_end_time' => '10:00',
        'status' => BookingStatus::Confirmed,
        'confirmed_at' => now(),
    ]);

    expect(function () use ($workspace, $customer, $service, $start, $date) {
        Booking::factory()->create([
            'workspace_id' => $workspace->id,
            'workspace_customer_id' => $customer->id,
            'service_id' => $service->id,
            'booking_model' => 'APPOINTMENT',
            'start_at' => $start->addMinutes(15)->utc(),
            'end_at' => $start->addMinutes(75)->utc(),
            'local_date' => $date,
            'local_start_time' => '09:15',
            'local_end_time' => '10:15',
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    })->toThrow(QueryException::class);
});

test('an event date request remains pending until the business confirms it', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = Service::factory()->forWorkspace($workspace)->event()->create();
    $date = now($workspace->timezone)->addDays(20)->toDateString();

    $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", [
        'booker_name' => 'Rani Tamu',
        'booker_email' => 'rani@example.test',
        'booker_phone' => '+6281200000000',
        'requested_date' => $date,
        'requested_start_time' => '09:00',
        'requested_end_time' => '13:00',
        'location' => 'Hotel Contoh, Jakarta',
        'consent' => true,
        'idempotency_key' => 'event-key-1',
    ])->assertRedirect();

    $booking = Booking::firstOrFail();
    expect($booking->status)->toBe(BookingStatus::PendingReview)
        ->and($booking->local_date->toDateString())->toBe($date);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/bookings/{$booking->id}/confirm")
        ->assertRedirect();

    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
});

test('a project request creates an inquiry without a booking and supports quotation acceptance', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = Service::factory()->forWorkspace($workspace)->project()->create();

    $response = $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", [
        'booker_name' => 'Rani Wijaya',
        'booker_email' => 'rani@example.test',
        'booker_phone' => '+6281277778888',
        'answers' => [
            'project_title' => 'Video peluncuran',
            'brief' => 'Kami membutuhkan video peluncuran produk berdurasi 60 detik untuk kampanye digital.',
        ],
        'budget_minor' => 40000000,
        'target_deadline' => now()->addDays(40)->toDateString(),
        'consent' => true,
        'idempotency_key' => 'project-key-1',
    ]);

    $response->assertRedirect();
    $token = str($response->headers->get('Location'))->after('/access/')->toString();
    $inquiry = Inquiry::firstOrFail();

    expect($inquiry->booking)->toBeNull()
        ->and($inquiry->booking_model->value)->toBe('PROJECT_QUOTE');

    $quotationResponse = $this->actingAs($owner)->post(
        "/w/{$workspace->slug}/inquiries/{$inquiry->id}/quotations",
        [
            'items' => [
                ['description' => 'Produksi video 60 detik', 'quantity' => 1, 'unit_price_minor' => 35000000],
                ['description' => 'Behind the scenes', 'quantity' => 1, 'unit_price_minor' => 5000000],
            ],
            'deposit_percent' => 30,
            'valid_until' => now()->addDays(14)->toDateString(),
            'terms' => 'Dua revisi termasuk.',
        ],
    );

    $quotation = Quotation::firstOrFail();
    $quotationResponse->assertRedirect(route('workspace.quotations.show', [
        'workspace' => $workspace->slug,
        'quotation' => $quotation->id,
    ]));

    $this->actingAs($owner)->post("/w/{$workspace->slug}/quotations/{$quotation->id}/send")
        ->assertRedirect();

    $this->post("/access/{$token}/quotations/{$quotation->id}/accept", [
        'note' => 'Setuju, lanjutkan.',
    ])->assertRedirect();

    $quotation->refresh();
    $inquiry->refresh();

    expect($quotation->status->value)->toBe('ACCEPTED')
        ->and($quotation->accepted_snapshot)->not->toBeNull()
        ->and($quotation->accepted_snapshot['total_minor'])->toBe(40000000)
        ->and($inquiry->status->value)->toBe('CONVERTED')
        ->and($inquiry->booking)->not->toBeNull()
        ->and($inquiry->booking->status)->toBe(BookingStatus::PendingReview);

    // Editing the catalog after acceptance must not rewrite agreed terms.
    $service->update(['base_price_minor' => 99900000, 'name' => 'Nama Baru']);

    expect($quotation->fresh()->total_minor)->toBe(40000000)
        ->and($quotation->fresh()->accepted_snapshot['total_minor'])->toBe(40000000);
});

test('duplicate public submissions with the same idempotency key create one inquiry', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $date = nextBookableDate($workspace);

    $payload = appointmentPayload($date, 'retry-key-1');

    $first = $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", $payload);
    $second = $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", $payload);

    $first->assertRedirect();
    $second->assertRedirect();

    $this->assertDatabaseCount('inquiries', 1);
    $this->assertDatabaseCount('bookings', 1);
    expect(Inquiry::firstOrFail()->reference)->not->toBeEmpty();
});

test('public booking endpoints are rate limited', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $date = nextBookableDate($workspace);

    for ($i = 0; $i < 10; $i++) {
        $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", appointmentPayload($date, 'rate-key-'.$i))
            ->assertRedirect();
    }

    $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", appointmentPayload($date, 'rate-key-final'))
        ->assertStatus(429);
});

test('the public JSON API shares availability and idempotent submission behavior', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $date = nextBookableDate($workspace);

    $availability = $this->getJson("/api/v1/public/{$workspace->slug}/services/{$service->slug}/availability?date={$date}");
    $availability->assertOk()->assertJsonStructure(['data' => ['date', 'timezone', 'slots']]);

    $payload = [
        ...appointmentPayload($date, 'api-key-1'),
        'consent' => true,
    ];

    $first = $this->postJson("/api/v1/public/{$workspace->slug}/services/{$service->slug}/requests", $payload, [
        'Idempotency-Key' => 'api-key-1',
    ]);

    $first->assertCreated()->assertJsonPath('data.replayed', false);
    $reference = $first->json('data.reference');

    $second = $this->postJson("/api/v1/public/{$workspace->slug}/services/{$service->slug}/requests", $payload, [
        'Idempotency-Key' => 'api-key-1',
    ]);

    $second->assertOk()
        ->assertJsonPath('data.reference', $reference)
        ->assertJsonPath('data.replayed', true);

    $this->assertDatabaseCount('inquiries', 1);
});

test('a guest access token can be revoked and expired tokens are rejected', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $date = nextBookableDate($workspace);

    $response = $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", appointmentPayload($date));
    $token = str($response->headers->get('Location'))->after('/access/')->toString();

    $this->get("/access/{$token}")
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $inquiry = Inquiry::firstOrFail();
    app(SecureAccessService::class)->revokeFor($inquiry);

    $this->get("/access/{$token}")->assertStatus(410);
});
