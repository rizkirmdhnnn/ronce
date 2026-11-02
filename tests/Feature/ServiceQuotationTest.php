<?php

use App\Enums\MembershipRole;
use App\Enums\QuotationStatus;
use App\Mail\OutboxMessage;
use App\Models\Inquiry;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkspaceCustomer;
use App\Models\WorkspaceInvitation;
use App\Services\SecureAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

test('an owner can create a service with packages, add-ons, fields and availability through the console', function () {
    [$owner, $workspace] = userWithWorkspace();

    $response = $this->actingAs($owner)->post("/w/{$workspace->slug}/services", [
        'name' => 'Sesi Foto Keluarga',
        'description' => 'Sesi foto keluarga di studio.',
        'category' => 'Fotografi',
        'booking_model' => 'APPOINTMENT',
        'price_display_mode' => 'FIXED',
        'base_price_minor' => 500000,
        'duration_minutes' => 60,
        'slot_interval_minutes' => 30,
        'min_lead_time_hours' => 2,
        'max_booking_days_ahead' => 30,
        'instant_confirmation' => false,
        'deposit_percent' => 50,
        'packages' => [
            ['name' => 'Basic', 'price_minor' => 500000, 'is_default' => true],
            ['name' => 'Plus', 'price_minor' => 850000, 'duration_minutes' => 90],
        ],
        'addons' => [
            ['name' => 'Cetak', 'price_minor' => 150000],
        ],
        'form_fields' => [
            ['key' => 'jumlah_orang', 'label' => 'Jumlah orang', 'type' => 'NUMBER', 'is_required' => true],
            ['key' => 'gaya', 'label' => 'Gaya foto', 'type' => 'SELECT', 'options_text' => "Formal\nKasual"],
        ],
        'availability' => [
            ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '17:00'],
            ['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '17:00'],
        ],
    ]);

    $service = Service::firstOrFail();
    $response->assertRedirect(route('workspace.services.edit', [
        'workspace' => $workspace->slug,
        'service' => $service->id,
    ]));

    expect($service->status->value)->toBe('DRAFT')
        ->and($service->packages)->toHaveCount(2)
        ->and($service->addons)->toHaveCount(1)
        ->and($service->formFields)->toHaveCount(2)
        ->and($service->availabilityRules)->toHaveCount(2)
        ->and($service->formFields->firstWhere('key', 'gaya')->options)->toBe(['Formal', 'Kasual']);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/services/{$service->id}/publish")->assertRedirect();

    expect($service->fresh()->status->value)->toBe('PUBLISHED');
    $this->get("/b/{$workspace->slug}/s/{$service->slug}")->assertOk();
});

test('editing a service never rewrites historical inquiry snapshots', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace, ['name' => 'Nama Lama', 'base_price_minor' => 500000]);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $inquiry = Inquiry::factory()->forCustomer($customer)->forService($service)->create([
        'workspace_id' => $workspace->id,
        'service_snapshot' => [
            'name' => 'Nama Lama',
            'booking_model' => 'APPOINTMENT',
            'currency' => 'IDR',
            'base_price_minor' => 500000,
        ],
    ]);

    $this->actingAs($owner)->patch("/w/{$workspace->slug}/services/{$service->id}", [
        'name' => 'Nama Baru',
        'booking_model' => 'APPOINTMENT',
        'price_display_mode' => 'FIXED',
        'base_price_minor' => 900000,
        'duration_minutes' => 60,
        'slot_interval_minutes' => 60,
        'min_lead_time_hours' => 0,
        'max_booking_days_ahead' => 30,
    ])->assertRedirect();

    expect($service->fresh()->name)->toBe('Nama Baru')
        ->and($inquiry->fresh()->service_snapshot['name'])->toBe('Nama Lama')
        ->and($inquiry->fresh()->service_snapshot['base_price_minor'])->toBe(500000);
});

test('quotation versions supersede older sent versions and preserve accepted terms', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $inquiry = Inquiry::factory()->forCustomer($customer)->create([
        'workspace_id' => $workspace->id,
        'status' => 'UNDER_REVIEW',
    ]);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/inquiries/{$inquiry->id}/quotations", [
        'items' => [['description' => 'Versi 1', 'quantity' => 1, 'unit_price_minor' => 1000000]],
        'valid_until' => now()->addDays(7)->toDateString(),
        'terms' => 'Syarat versi 1',
    ])->assertRedirect();

    $v1 = Quotation::where('version', 1)->firstOrFail();
    $this->actingAs($owner)->post("/w/{$workspace->slug}/quotations/{$v1->id}/send")->assertRedirect();
    expect($v1->fresh()->status)->toBe(QuotationStatus::Sent);

    $this->actingAs($owner)->post("/w/{$workspace->slug}/inquiries/{$inquiry->id}/quotations", [
        'items' => [['description' => 'Versi 2', 'quantity' => 1, 'unit_price_minor' => 1200000]],
        'valid_until' => now()->addDays(10)->toDateString(),
        'terms' => 'Syarat versi 2',
    ])->assertRedirect();

    $v2 = Quotation::where('version', 2)->firstOrFail();
    $this->actingAs($owner)->post("/w/{$workspace->slug}/quotations/{$v2->id}/send")->assertRedirect();

    expect($v1->fresh()->status)->toBe(QuotationStatus::Superseded)
        ->and($v2->fresh()->status)->toBe(QuotationStatus::Sent)
        ->and($v2->fresh()->total_minor)->toBe(1200000);

    $issued = app(SecureAccessService::class)->issue($workspace, $inquiry);
    $this->post("/access/{$issued['token']}/quotations/{$v1->id}/accept")->assertSessionHasErrors('quotation');
});

test('an expired quotation cannot be accepted', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $inquiry = Inquiry::factory()->forCustomer($customer)->create(['workspace_id' => $workspace->id]);
    $quotation = Quotation::factory()->sent()->create([
        'workspace_id' => $workspace->id,
        'inquiry_id' => $inquiry->id,
        'valid_until' => now()->subDay()->toDateString(),
    ]);

    $issued = app(SecureAccessService::class)->issue($workspace, $inquiry);

    $this->post("/access/{$issued['token']}/quotations/{$quotation->id}/accept")
        ->assertSessionHasErrors('quotation');

    expect($quotation->fresh()->status)->toBe(QuotationStatus::Sent);
});

test('workspace settings are updated server side and the slug stays stable', function () {
    [$owner, $workspace] = userWithWorkspace();
    $oldSlug = $workspace->slug;

    $this->actingAs($owner)->patch("/w/{$workspace->slug}/settings", [
        'name' => 'Nama Workspace Baru',
        'timezone' => 'Asia/Makassar',
        'currency' => 'IDR',
        'brand_color' => '#EAA35F',
    ])->assertRedirect();

    expect($workspace->fresh()->name)->toBe('Nama Workspace Baru')
        ->and($workspace->fresh()->timezone)->toBe('Asia/Makassar')
        ->and($workspace->fresh()->slug)->toBe($oldSlug);
});

test('public submission writes a transactional outbox event that can be processed', function () {
    Mail::fake();

    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);
    $date = CarbonImmutable::now($workspace->timezone)->addDay();

    while ($date->dayOfWeek === 0) {
        $date = $date->addDay();
    }

    $this->post("/b/{$workspace->slug}/s/{$service->slug}/requests", [
        'booker_name' => 'Tamu Outbox',
        'booker_email' => 'outbox@example.test',
        'booker_phone' => '+6281200000000',
        'requested_date' => $date->toDateString(),
        'requested_start_time' => '09:00',
        'consent' => true,
        'idempotency_key' => 'outbox-key-1',
    ])->assertRedirect();

    $this->assertDatabaseHas('notification_outbox', [
        'workspace_id' => $workspace->id,
        'event' => 'inquiry.created',
        'status' => 'PENDING',
    ]);

    $this->artisan('outbox:process')->assertSuccessful();

    $this->assertDatabaseHas('notification_outbox', [
        'event' => 'inquiry.created',
        'status' => 'SENT',
    ]);
    Mail::assertSent(OutboxMessage::class);
});

test('workspace invitations require member management permission and create an outbox event', function () {
    [$owner, $workspace] = userWithWorkspace();
    $manager = User::factory()->create();
    addMember($workspace, $manager, MembershipRole::Manager);

    $this->actingAs($manager)->post("/w/{$workspace->slug}/team/invitations", [
        'email' => 'baru@example.test',
        'role' => 'STAFF',
    ])->assertForbidden();

    $inviteResponse = $this->actingAs($owner)->post("/w/{$workspace->slug}/team/invitations", [
        'email' => 'baru@example.test',
        'role' => 'STAFF',
    ])->assertRedirect();

    $inviteResponse->assertInertiaFlash('invitation_url');

    $invitation = WorkspaceInvitation::firstOrFail();
    expect($invitation->email)->toBe('baru@example.test')
        ->and($invitation->role->value)->toBe('STAFF')
        ->and($invitation->status)->toBe('PENDING');

    $this->assertDatabaseHas('notification_outbox', [
        'event' => 'member.invited',
        'recipient_email' => 'baru@example.test',
    ]);
});

test('unauthenticated users cannot access workspace console pages', function () {
    [$owner, $workspace] = userWithWorkspace();
    $this->get("/w/{$workspace->slug}/dashboard")->assertRedirect(route('login'));
    $this->get("/w/{$workspace->slug}/invoices")->assertRedirect(route('login'));
});
