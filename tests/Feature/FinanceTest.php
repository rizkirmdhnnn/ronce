<?php

use App\Enums\BookingStatus;
use App\Enums\InvoiceDocumentStatus;
use App\Enums\JobStatus;
use App\Enums\MembershipRole;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Job;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use App\Services\InvoiceService;
use App\Services\InvoiceStatusService;
use App\Services\JobService;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;

function invoiceFor(Workspace $workspace, WorkspaceCustomer $customer, array $schedules = []): Invoice
{
    $invoice = app(InvoiceService::class)->create($workspace, [
        ['description' => 'Layanan utama', 'quantity' => 1, 'unit_price_minor' => 700000],
        ['description' => 'Add-on', 'quantity' => 1, 'unit_price_minor' => 300000],
    ], [
        'workspace_customer_id' => $customer->id,
        'due_date' => now()->addDays(7)->toDateString(),
        'schedules' => $schedules,
    ], auth()->user() ?? User::factory()->create());

    return $invoice;
}

test('invoice schedules must reconcile before issue and cannot exceed the invoice total', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $this->actingAs($owner);

    $invoice = invoiceFor($workspace, $customer, [
        ['label' => 'Deposit', 'amount_minor' => 300000, 'due_date' => now()->toDateString()],
        ['label' => 'Pelunasan', 'amount_minor' => 700000, 'due_date' => now()->addDays(7)->toDateString()],
    ]);

    expect($invoice->total_minor)->toBe(1000000)
        ->and($invoice->schedules)->toHaveCount(2)
        ->and((int) $invoice->schedules->sum('amount_minor'))->toBe(1000000);

    app(InvoiceService::class)->issue($invoice, $owner);
    expect($invoice->fresh()->document_status)->toBe(InvoiceDocumentStatus::Issued);

    $second = invoiceFor($workspace, $customer);
    expect(fn () => app(InvoiceService::class)->addSchedule($second, [
        'label' => 'Terlalu besar',
        'amount_minor' => 1000001,
        'due_date' => now()->toDateString(),
    ], $owner))->toThrow(ValidationException::class);
});

test('manual payment status is derived from verification, allocations and refunds', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $finance = User::factory()->create();
    addMember($workspace, $finance, MembershipRole::Finance);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $invoice = invoiceFor($workspace, $customer);
    app(InvoiceService::class)->issue($invoice, $owner);
    $invoice = $invoice->fresh();
    $status = app(InvoiceStatusService::class);

    expect($status->stateFor($invoice)->value)->toBe('ISSUED');

    $partial = app(PaymentService::class)->record($invoice, [
        'amount_minor' => 300000,
        'method' => 'BANK_TRANSFER',
        'received_at' => now()->toDateString(),
    ], $finance);

    expect($partial->status)->toBe(PaymentStatus::PendingVerification)
        ->and($status->stateFor($invoice->fresh())->value)->toBe('ISSUED')
        ->and($invoice->fresh()->outstandingTotalMinor())->toBe(1000000);

    app(PaymentService::class)->verify($partial, $finance);

    expect($status->stateFor($invoice->fresh())->value)->toBe('PARTIALLY_PAID')
        ->and($invoice->fresh()->paidTotalMinor())->toBe(300000)
        ->and($invoice->fresh()->outstandingTotalMinor())->toBe(700000);

    $final = app(PaymentService::class)->record($invoice->fresh(), [
        'amount_minor' => 700000,
        'method' => 'CASH',
        'received_at' => now()->toDateString(),
    ], $finance);

    app(PaymentService::class)->verify($final, $finance);

    expect($status->stateFor($invoice->fresh())->value)->toBe('PAID')
        ->and($invoice->fresh()->outstandingTotalMinor())->toBe(0);

    $refund = app(PaymentService::class)->refund($final, 100000, 'Kelebihan bayar', $finance);

    expect($refund->amount_minor)->toBe(100000)
        ->and($status->stateFor($invoice->fresh())->value)->toBe('PARTIALLY_REFUNDED')
        ->and($invoice->fresh()->paidTotalMinor())->toBe(900000)
        ->and($invoice->fresh()->outstandingTotalMinor())->toBe(100000);
});

test('a rejected payment does not reduce the outstanding balance', function () {
    [$owner, $workspace] = userWithWorkspace();
    $finance = User::factory()->create();
    addMember($workspace, $finance, MembershipRole::Finance);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $invoice = invoiceFor($workspace, $customer);
    app(InvoiceService::class)->issue($invoice, $owner);

    $payment = app(PaymentService::class)->record($invoice->fresh(), [
        'amount_minor' => 200000,
        'method' => 'QRIS',
        'received_at' => now()->toDateString(),
    ], $finance);

    app(PaymentService::class)->reject($payment, 'Bukti tidak sesuai', $finance);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected)
        ->and($invoice->fresh()->paidTotalMinor())->toBe(0)
        ->and($invoice->fresh()->outstandingTotalMinor())->toBe(1000000)
        ->and(app(InvoiceStatusService::class)->stateFor($invoice->fresh())->value)->toBe('ISSUED');
});

test('payments cannot exceed the outstanding amount or use a different currency', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $invoice = invoiceFor($workspace, $customer);
    app(InvoiceService::class)->issue($invoice, $owner);

    expect(fn () => app(PaymentService::class)->record($invoice->fresh(), [
        'amount_minor' => 1000001,
        'method' => 'CASH',
        'received_at' => now()->toDateString(),
    ], $owner))->toThrow(ValidationException::class);

    expect(fn () => app(PaymentService::class)->record($invoice->fresh(), [
        'amount_minor' => 100000,
        'currency' => 'USD',
        'method' => 'CASH',
        'received_at' => now()->toDateString(),
    ], $owner))->toThrow(ValidationException::class);
});

test('a job can be completed while its invoice remains outstanding', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $booking = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'status' => BookingStatus::Confirmed,
        'confirmed_at' => now(),
        'agreed_total_minor' => 1000000,
    ]);

    $job = app(JobService::class)->createFromBooking($booking, $owner);
    $invoice = invoiceFor($workspace, $customer);
    app(InvoiceService::class)->issue($invoice, $owner);

    $partial = app(PaymentService::class)->record($invoice->fresh(), [
        'amount_minor' => 400000,
        'method' => 'BANK_TRANSFER',
        'received_at' => now()->toDateString(),
    ], $owner);
    app(PaymentService::class)->verify($partial, $owner);

    foreach ([JobStatus::Preparation, JobStatus::InProgress, JobStatus::InReview, JobStatus::Delivered, JobStatus::Completed] as $status) {
        app(JobService::class)->updateStatus($job->fresh(), $status, $owner);
    }

    expect($job->fresh()->status)->toBe(JobStatus::Completed)
        ->and($invoice->fresh()->outstandingTotalMinor())->toBe(600000)
        ->and($invoice->fresh()->derivedPaymentState()->value)->toBe('PARTIALLY_PAID');
});

test('invalid job status transitions are rejected', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $job = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'status' => JobStatus::NotStarted,
    ]);

    expect(fn () => app(JobService::class)->updateStatus($job, JobStatus::Completed, $owner))
        ->toThrow(ValidationException::class);
});

test('invoice and payment nested resources must belong to the selected customer and invoice', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customerA = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $customerB = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $bookingB = Booking::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customerB->id,
        'status' => BookingStatus::Confirmed,
    ]);

    $this->actingAs($owner);

    expect(fn () => app(InvoiceService::class)->create($workspace, [
        ['description' => 'Layanan', 'quantity' => 1, 'unit_price_minor' => 100000],
    ], [
        'workspace_customer_id' => $customerA->id,
        'booking_id' => $bookingB->id,
        'due_date' => now()->addDays(7)->toDateString(),
    ], $owner))->toThrow(ValidationException::class);

    $invoice = invoiceFor($workspace, $customerA);
    app(InvoiceService::class)->issue($invoice, $owner);
    $otherInvoice = invoiceFor($workspace, $customerA);
    app(InvoiceService::class)->issue($otherInvoice, $owner);
    $otherSchedule = $otherInvoice->fresh()->schedules()->firstOrFail();

    expect(fn () => app(PaymentService::class)->record($invoice->fresh(), [
        'amount_minor' => 100000,
        'method' => 'CASH',
        'received_at' => now()->toDateString(),
        'payment_schedule_id' => $otherSchedule->id,
    ], $owner))->toThrow(ValidationException::class);
});

test('finance permissions are enforced on invoice and payment actions', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $manager = User::factory()->create();
    addMember($workspace, $manager, MembershipRole::Manager);
    $staff = User::factory()->create();
    addMember($workspace, $staff, MembershipRole::Staff);

    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $invoice = invoiceFor($workspace, $customer);
    app(InvoiceService::class)->issue($invoice, $owner);

    $this->actingAs($staff)->get("/w/{$workspace->slug}/invoices")->assertForbidden();
    $this->actingAs($manager)->post("/w/{$workspace->slug}/invoices/{$invoice->id}/payments", [
        'amount_minor' => 100000,
        'method' => 'CASH',
        'received_at' => now()->toDateString(),
    ])->assertForbidden();
    $this->actingAs($manager)->post("/w/{$workspace->slug}/invoices/{$invoice->id}/issue")->assertForbidden();
    $this->actingAs($owner)->get("/w/{$workspace->slug}/invoices/{$invoice->id}")->assertOk();
});
