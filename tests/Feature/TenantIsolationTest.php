<?php

use App\Enums\BookingStatus;
use App\Enums\InvoiceDocumentStatus;
use App\Enums\MembershipRole;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use App\Models\WorkspaceMembership;
use App\Services\SubscriptionService;
use Inertia\Testing\AssertableInertia as Assert;

function tenantBPayload(Workspace $workspace): array
{
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $service = Service::factory()->forWorkspace($workspace)->appointment()->create();
    $inquiry = Inquiry::factory()->forCustomer($customer)->forService($service)->create([
        'workspace_id' => $workspace->id,
    ]);
    $quotation = Quotation::factory()->create([
        'workspace_id' => $workspace->id,
        'inquiry_id' => $inquiry->id,
        'status' => 'SENT',
        'sent_at' => now(),
    ]);
    $booking = Booking::factory()->forInquiry($inquiry)->create([
        'workspace_id' => $workspace->id,
        'status' => BookingStatus::Confirmed,
        'confirmed_at' => now(),
    ]);
    $invoice = Invoice::factory()->issued()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'booking_id' => $booking->id,
    ]);
    $payment = Payment::factory()->create([
        'workspace_id' => $workspace->id,
        'invoice_id' => $invoice->id,
        'status' => PaymentStatus::PendingVerification,
    ]);
    $payment->allocations()->create([
        'invoice_id' => $invoice->id,
        'amount_minor' => $payment->amount_minor,
    ]);

    return compact('customer', 'service', 'inquiry', 'quotation', 'booking', 'invoice', 'payment');
}

test('cross tenant reads and mutations return 404 for every major resource', function () {
    [$attacker, $workspaceA] = userWithWorkspace(MembershipRole::Owner);
    [$victim, $workspaceB] = userWithWorkspace(MembershipRole::Owner);
    $resources = tenantBPayload($workspaceB);

    $baseA = "/w/{$workspaceA->slug}";

    $requests = [
        ['get', "{$baseA}/bookings/{$resources['booking']->id}"],
        ['post', "{$baseA}/bookings/{$resources['booking']->id}/confirm"],
        ['post', "{$baseA}/bookings/{$resources['booking']->id}/cancel", ['reason' => 'x']],
        ['get', "{$baseA}/quotations/{$resources['quotation']->id}"],
        ['post', "{$baseA}/quotations/{$resources['quotation']->id}/send"],
        ['get', "{$baseA}/invoices/{$resources['invoice']->id}"],
        ['post', "{$baseA}/invoices/{$resources['invoice']->id}/issue"],
        ['post', "{$baseA}/invoices/{$resources['invoice']->id}/payments", [
            'amount_minor' => 100000,
            'method' => 'CASH',
            'received_at' => now()->toDateString(),
        ]],
        ['post', "{$baseA}/payments/{$resources['payment']->id}/verify"],
        ['get', "{$baseA}/customers/{$resources['customer']->id}"],
        ['patch', "{$baseA}/customers/{$resources['customer']->id}", ['name' => 'Hacked']],
        ['get', "{$baseA}/services/{$resources['service']->id}/edit"],
        ['patch', "{$baseA}/services/{$resources['service']->id}", [
            'name' => 'Hacked',
            'booking_model' => 'APPOINTMENT',
            'price_display_mode' => 'FIXED',
        ]],
        ['get', "{$baseA}/inquiries/{$resources['inquiry']->id}"],
        ['patch', "{$baseA}/inquiries/{$resources['inquiry']->id}", ['status' => 'CANCELLED']],
    ];

    foreach ($requests as $request) {
        $method = array_shift($request);
        $uri = array_shift($request);
        $payload = $request[0] ?? [];

        $this->actingAs($attacker)->{$method}($uri, $payload)->assertNotFound();
    }

    // The victim's data is unchanged.
    expect($resources['customer']->fresh()->name)->not->toBe('Hacked')
        ->and($resources['service']->fresh()->name)->not->toBe('Hacked')
        ->and($resources['booking']->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($resources['invoice']->fresh()->document_status)->toBe(InvoiceDocumentStatus::Issued)
        ->and($resources['payment']->fresh()->status)->toBe(PaymentStatus::PendingVerification);
});

test('tenant team membership routes cannot be driven from another workspace', function () {
    [$attacker, $workspaceA] = userWithWorkspace(MembershipRole::Owner);
    [$victim, $workspaceB] = userWithWorkspace(MembershipRole::Owner);
    $memberB = WorkspaceMembership::factory()
        ->forWorkspace($workspaceB)
        ->state(['role' => MembershipRole::Staff])
        ->create();

    $this->actingAs($attacker)
        ->patch("/w/{$workspaceA->slug}/team/members/{$memberB->id}", ['role' => 'ADMIN'])
        ->assertNotFound();

    $this->actingAs($attacker)
        ->delete("/w/{$workspaceA->slug}/team/members/{$memberB->id}")
        ->assertNotFound();

    expect($memberB->fresh()->status->value)->toBe('ACTIVE')
        ->and($memberB->fresh()->role->value)->toBe('STAFF');
});

test('dashboard metrics are scoped to the active workspace', function () {
    [$owner, $workspaceA] = userWithWorkspace(MembershipRole::Owner);
    [$otherOwner, $workspaceB] = userWithWorkspace(MembershipRole::Owner);

    Inquiry::factory()->count(2)->create([
        'workspace_id' => $workspaceA->id,
        'workspace_customer_id' => WorkspaceCustomer::factory()->create(['workspace_id' => $workspaceA->id])->id,
        'status' => 'NEW',
    ]);
    Inquiry::factory()->count(5)->create([
        'workspace_id' => $workspaceB->id,
        'workspace_customer_id' => WorkspaceCustomer::factory()->create(['workspace_id' => $workspaceB->id])->id,
        'status' => 'NEW',
    ]);

    $this->actingAs($owner)->get("/w/{$workspaceA->slug}/dashboard")->assertInertia(
        fn (Assert $page) => $page
            ->component('workspace/overview')
            ->where('metrics.new_inquiries', 2),
    );
});

test('a suspended or cross tenant workspace never exposes public booking data', function () {
    [$owner, $workspace] = userWithWorkspace();
    $service = appointmentService($workspace);

    $workspace->update(['status' => 'SUSPENDED']);

    $this->get("/b/{$workspace->slug}")->assertNotFound();
    $this->get("/b/{$workspace->slug}/s/{$service->slug}")->assertNotFound();
});

test('staff cannot open billing settings or subscription management', function () {
    [$owner, $workspace] = userWithWorkspace();
    $staff = User::factory()->create();
    addMember($workspace, $staff, MembershipRole::Staff);

    $this->actingAs($staff)->get("/w/{$workspace->slug}/settings")->assertForbidden();
    $this->actingAs($staff)->get("/w/{$workspace->slug}/settings/subscription")->assertForbidden();
    $this->actingAs($owner)->get("/w/{$workspace->slug}/settings")->assertOk();
    $this->actingAs($owner)->get("/w/{$workspace->slug}/settings/subscription")->assertOk();
});

test('staff cannot verify payments even inside their own workspace', function () {
    [$owner, $workspace] = userWithWorkspace();
    $staff = User::factory()->create();
    addMember($workspace, $staff, MembershipRole::Staff);
    $resources = tenantBPayload($workspace);

    $this->actingAs($staff)->post("/w/{$workspace->slug}/payments/{$resources['payment']->id}/verify")
        ->assertForbidden();
});

test('subscription service limit blocks creation through the console', function () {
    [$owner, $workspace] = userWithWorkspace();
    app(SubscriptionService::class)->subscriptionFor($workspace);

    Service::factory()->count(3)->forWorkspace($workspace)->create();

    $this->actingAs($owner)->post("/w/{$workspace->slug}/services", [
        'name' => 'Layanan Keempat',
        'booking_model' => 'PROJECT_QUOTE',
        'price_display_mode' => 'QUOTE_REQUIRED',
        'base_price_minor' => 0,
        'min_lead_time_hours' => 0,
        'max_booking_days_ahead' => 30,
    ])->assertSessionHasErrors('service');

    expect($workspace->services()->count())->toBe(3);
});
