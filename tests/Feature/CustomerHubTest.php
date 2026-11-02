<?php

use App\Enums\BookingStatus;
use App\Enums\InquiryStatus;
use App\Enums\JobStatus;
use App\Models\Booking;
use App\Models\CustomerAccount;
use App\Models\Inquiry;
use App\Models\Job;
use App\Models\Quotation;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use App\Services\SecureAccessService;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

function linkedCustomerBooking(Workspace $workspace, CustomerAccount $account, array $overrides = []): array
{
    $customer = WorkspaceCustomer::factory()
        ->create([
            'workspace_id' => $workspace->id,
            'email' => $account->email,
            'name' => $account->name,
            'customer_account_id' => $account->id,
            'linked_at' => now(),
        ]);

    $inquiry = Inquiry::factory()->forCustomer($customer)->create([
        'workspace_id' => $workspace->id,
        'status' => InquiryStatus::Converted,
    ]);

    $booking = Booking::factory()->forInquiry($inquiry)->create(array_merge([
        'status' => BookingStatus::Confirmed,
        'confirmed_at' => now(),
        'agreed_total_minor' => 750000,
        'local_date' => now()->addDays(5)->toDateString(),
    ], $overrides));

    return [$customer, $inquiry, $booking];
}

test('customer hub only lists bookings owned by the authenticated customer', function () {
    [$ownerA, $workspaceA] = userWithWorkspace();
    [$ownerB, $workspaceB] = userWithWorkspace();

    $accountA = CustomerAccount::factory()->create();
    $accountB = CustomerAccount::factory()->create();

    [$customerA, $inquiryA, $bookingA] = linkedCustomerBooking($workspaceA, $accountA);
    [$customerB, $inquiryB, $bookingB] = linkedCustomerBooking($workspaceB, $accountB);

    $this->actingAs($accountA, 'customer')->get('/customer/hub')->assertInertia(
        fn (Assert $page) => $page
            ->component('customer/hub/index')
            ->has('bookings', 1)
            ->where('bookings.0.reference', $bookingA->reference),
    );

    $this->actingAs($accountA, 'customer')
        ->get("/customer/hub/bookings/{$bookingA->id}")
        ->assertOk();

    $this->actingAs($accountA, 'customer')
        ->get("/customer/hub/bookings/{$bookingB->id}")
        ->assertNotFound();
});

test('customer hub never exposes internal notes or costs', function () {
    [$owner, $workspace] = userWithWorkspace();
    $account = CustomerAccount::factory()->create();
    [$customer, $inquiry, $booking] = linkedCustomerBooking($workspace, $account);

    $job = Job::factory()->forBooking($booking)->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
        'status' => JobStatus::InProgress,
        'internal_notes' => 'INTERNAL_SECRET_COST_900000',
        'customer_notes' => 'Progres aman untuk pelanggan.',
    ]);
    $job->deliveryLinks()->create([
        'label' => 'Hasil final',
        'url' => 'https://drive.google.com/result',
        'visibility' => 'CUSTOMER_SHARED',
    ]);
    $job->deliveryLinks()->create([
        'label' => 'Folder internal',
        'url' => 'https://drive.google.com/internal',
        'visibility' => 'INTERNAL',
    ]);

    $response = $this->actingAs($account, 'customer')
        ->get("/customer/hub/bookings/{$booking->id}");

    $response->assertOk();
    $response->assertDontSee('INTERNAL_SECRET_COST_900000');
    $response->assertDontSee('Folder internal');
    $response->assertSee('Progres aman untuk pelanggan.');
    $response->assertSee('Hasil final');
});

test('a guest booking is linked only after a verified customer presents its secure token', function () {
    [$owner, $workspace] = userWithWorkspace();
    $account = CustomerAccount::factory()->create(['email' => 'sama@example.test']);

    $customer = WorkspaceCustomer::factory()->create([
        'workspace_id' => $workspace->id,
        'email' => 'sama@example.test',
        'name' => 'Nama Sama',
    ]);

    $inquiry = Inquiry::factory()->forCustomer($customer)->create([
        'workspace_id' => $workspace->id,
        'status' => InquiryStatus::UnderReview,
    ]);

    $issued = app(SecureAccessService::class)->issue($workspace, $inquiry);

    $this->actingAs($account, 'customer')->get('/customer/hub')->assertInertia(
        fn (Assert $page) => $page->has('bookings', 0)->has('requests', 0),
    );

    $this->actingAs($account, 'customer')->post('/customer/hub/claim', [
        'access_token' => $issued['token'],
    ])->assertRedirect(route('customer.hub.index'));

    expect($customer->fresh()->customer_account_id)->toBe($account->id);

    $this->assertDatabaseHas('booking_claims', [
        'workspace_customer_id' => $customer->id,
        'customer_account_id' => $account->id,
        'method' => 'SECURE_TOKEN',
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'customer.account_linked',
        'actor_type' => CustomerAccount::class,
        'actor_id' => $account->id,
    ]);

    $this->actingAs($account, 'customer')->get('/customer/hub')->assertInertia(
        fn (Assert $page) => $page
            ->has('requests', 1)
            ->where('requests.0.reference', $inquiry->reference),
    );
});

test('unverified customers cannot enter the hub or claim a booking', function () {
    [$owner, $workspace] = userWithWorkspace();
    $account = CustomerAccount::factory()->unverified()->create();
    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $inquiry = Inquiry::factory()->forCustomer($customer)->create(['workspace_id' => $workspace->id]);
    $issued = app(SecureAccessService::class)->issue($workspace, $inquiry);

    $this->actingAs($account, 'customer')->get('/customer/hub')
        ->assertRedirect(route('customer.verification.notice'));

    $this->actingAs($account, 'customer')->post('/customer/hub/claim', [
        'access_token' => $issued['token'],
    ])->assertRedirect(route('customer.verification.notice'));

    expect($customer->fresh()->customer_account_id)->toBeNull();
});

test('a booking already linked to another customer cannot be claimed', function () {
    [$owner, $workspace] = userWithWorkspace();
    $accountA = CustomerAccount::factory()->create();
    $accountB = CustomerAccount::factory()->create();

    $customer = WorkspaceCustomer::factory()->create([
        'workspace_id' => $workspace->id,
        'customer_account_id' => $accountB->id,
        'linked_at' => now(),
    ]);
    $inquiry = Inquiry::factory()->forCustomer($customer)->create(['workspace_id' => $workspace->id]);
    $issued = app(SecureAccessService::class)->issue($workspace, $inquiry);

    $this->actingAs($accountA, 'customer')->post('/customer/hub/claim', [
        'access_token' => $issued['token'],
    ])->assertForbidden();

    expect($customer->fresh()->customer_account_id)->toBe($accountB->id);
});

test('a guest token cannot accept a quotation from another inquiry', function () {
    [$owner, $workspace] = userWithWorkspace();
    $customerA = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);
    $customerB = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $inquiryA = Inquiry::factory()->forCustomer($customerA)->create(['workspace_id' => $workspace->id]);
    $inquiryB = Inquiry::factory()->forCustomer($customerB)->create(['workspace_id' => $workspace->id]);
    $quotationB = Quotation::factory()->create([
        'workspace_id' => $workspace->id,
        'inquiry_id' => $inquiryB->id,
        'status' => 'SENT',
        'sent_at' => now(),
    ]);

    $issued = app(SecureAccessService::class)->issue($workspace, $inquiryA);

    $this->post("/access/{$issued['token']}/quotations/{$quotationB->id}/accept")
        ->assertNotFound();
});

test('customer registration creates a separate optional account and requires verification', function () {
    $response = $this->post('/customer/register', [
        'name' => 'Pelanggan Baru',
        'email' => 'pelanggan.baru@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('customer.verification.notice'));

    $account = CustomerAccount::where('email', 'pelanggan.baru@example.test')->firstOrFail();
    expect($account->email_verified_at)->toBeNull();
    $this->assertAuthenticatedAs($account, 'customer');
    $this->assertGuest('web');
});

test('customer email verification activates the hub', function () {
    $account = CustomerAccount::factory()->unverified()->create();
    $hash = sha1(strtolower($account->email));

    $url = URL::temporarySignedRoute(
        'customer.verification.verify',
        now()->addHour(),
        ['id' => $account->id, 'hash' => $hash],
    );

    $this->get($url)->assertRedirect(route('customer.hub.index'));

    expect($account->fresh()->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($account, 'customer');
});
