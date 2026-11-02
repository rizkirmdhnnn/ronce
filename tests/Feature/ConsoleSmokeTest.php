<?php

use App\Models\Booking;
use App\Models\CustomerAccount;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\User;
use App\Models\Workspace;
use App\Services\SecureAccessService;
use App\Services\SubscriptionService;

test('every business console page renders for the seeded demo workspace', function () {
    $this->seed();

    $owner = User::where('email', 'owner@ronce.test')->firstOrFail();
    $workspace = Workspace::where('slug', 'ronce-studio')->firstOrFail();
    $booking = Booking::where('workspace_id', $workspace->id)->firstOrFail();
    $job = Job::where('workspace_id', $workspace->id)->firstOrFail();
    $invoice = Invoice::where('workspace_id', $workspace->id)->firstOrFail();
    $inquiry = $workspace->inquiries()->where('reference', 'REQ-2026-000001')->firstOrFail();
    $quotation = Quotation::where('workspace_id', $workspace->id)->firstOrFail();
    $projectService = Service::where('workspace_id', $workspace->id)->where('slug', 'produksi-video-brand')->firstOrFail();
    $appointmentService = Service::where('workspace_id', $workspace->id)->where('slug', 'sesi-foto-studio')->firstOrFail();

    $base = "/w/{$workspace->slug}";

    $this->actingAs($owner)->get('/workspaces')->assertOk();
    $this->actingAs($owner)->get('/workspaces/create')->assertOk();

    foreach ([
        "{$base}/dashboard",
        "{$base}/services",
        "{$base}/services/create",
        "{$base}/services/{$appointmentService->id}/edit",
        "{$base}/inquiries",
        "{$base}/inquiries/{$inquiry->id}",
        "{$base}/quotations/{$quotation->id}",
        "{$base}/bookings",
        "{$base}/bookings/{$booking->id}",
        "{$base}/jobs",
        "{$base}/jobs/{$job->id}",
        "{$base}/customers",
        "{$base}/calendar",
        "{$base}/invoices",
        "{$base}/invoices/create?booking={$booking->id}",
        "{$base}/invoices/{$invoice->id}",
        "{$base}/payments",
        "{$base}/reports",
        "{$base}/team",
        "{$base}/settings",
        "{$base}/settings/subscription",
    ] as $uri) {
        $this->actingAs($owner)->get($uri)->assertOk();
    }

    $this->get("/b/{$workspace->slug}")->assertOk();
    $this->get("/b/{$workspace->slug}/s/{$projectService->slug}")->assertOk();

    $issued = app(SecureAccessService::class)->issue($workspace, $inquiry);
    $this->get("/access/{$issued['token']}")->assertOk();
});

test('the demo customer can open the customer hub', function () {
    $this->seed();

    $account = CustomerAccount::where('email', 'customer@example.test')->firstOrFail();

    $this->actingAs($account, 'customer')->get('/customer/hub')->assertOk();

    $booking = Booking::whereHas('customer', fn ($query) => $query->where('customer_account_id', $account->id))->firstOrFail();

    $this->actingAs($account, 'customer')
        ->get("/customer/hub/bookings/{$booking->id}")
        ->assertOk();
});

test('the demo workspace respects the plan limits and has a coherent financial state', function () {
    $this->seed();

    $workspace = Workspace::where('slug', 'ronce-studio')->firstOrFail();
    $invoice = Invoice::where('workspace_id', $workspace->id)->firstOrFail();

    expect($invoice->total_minor)->toBe(750000)
        ->and($invoice->paidTotalMinor())->toBe(375000)
        ->and($invoice->outstandingTotalMinor())->toBe(375000)
        ->and($invoice->derivedPaymentState()->value)->toBe('PARTIALLY_PAID');

    expect(app(SubscriptionService::class)->usage($workspace)['services'])->toBe(3);
});
