<?php

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\ServiceStatus;
use App\Models\Inquiry;
use App\Models\Job;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMembership;
use App\Services\SubscriptionService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

test('a person can register and log in', function () {
    $response = $this->post('/register', [
        'name' => 'Owner Baru',
        'email' => 'owner.baru@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect();
    $this->assertAuthenticated();

    $user = User::where('email', 'owner.baru@example.test')->firstOrFail();
    $this->post('/logout');
    $this->assertGuest();

    $login = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $login->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

test('a verified user can create a workspace and becomes its owner', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/workspaces', [
        'name' => 'Studio Baru',
        'timezone' => 'Asia/Jakarta',
        'currency' => 'IDR',
    ]);

    $workspace = Workspace::where('name', 'Studio Baru')->firstOrFail();

    $response->assertRedirect(route('workspace.dashboard', ['workspace' => $workspace->slug]));

    $this->assertDatabaseHas('workspace_memberships', [
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'role' => MembershipRole::Owner->value,
        'status' => MembershipStatus::Active->value,
    ]);

    $subscription = Subscription::where('workspace_id', $workspace->id)->firstOrFail();
    expect($subscription->status->value)->toBe('TRIAL');
});

test('a user can own one workspace and join another', function () {
    $user = User::factory()->create();

    [$owner, $workspaceA] = userWithWorkspace(MembershipRole::Owner);
    $workspaceB = workspaceFor($owner, MembershipRole::Owner);
    addMember($workspaceB, $user, MembershipRole::Staff);

    $this->actingAs($owner)->get("/w/{$workspaceA->slug}/dashboard")->assertOk();
    $this->actingAs($owner)->get("/w/{$workspaceB->slug}/dashboard")->assertOk();

    $this->actingAs($user)->get('/workspaces')->assertInertia(
        fn (Assert $page) => $page
            ->component('workspaces/index')
            ->has('workspaces', 1)
            ->where('workspaces.0.slug', $workspaceB->slug),
    );
});

test('workspace switcher excludes removed memberships', function () {
    $owner = User::factory()->create();
    $workspace = workspaceFor($owner);

    $removed = User::factory()->create();
    WorkspaceMembership::factory()
        ->forWorkspace($workspace)
        ->state([
            'user_id' => $removed->id,
            'role' => MembershipRole::Staff,
            'status' => MembershipStatus::Removed,
        ])
        ->create();

    $this->actingAs($removed)->get('/workspaces')->assertInertia(
        fn (Assert $page) => $page->component('workspaces/index')->has('workspaces', 0),
    );

    $this->actingAs($removed)->get("/w/{$workspace->slug}/dashboard")->assertNotFound();
});

test('cross tenant workspace and nested resource access is denied with 404', function () {
    [$attacker, $workspaceA] = userWithWorkspace(MembershipRole::Owner);
    [$victim, $workspaceB] = userWithWorkspace(MembershipRole::Owner);

    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspaceB->id]);
    $service = Service::factory()->forWorkspace($workspaceB)->published()->create();
    $inquiry = Inquiry::factory()->forCustomer($customer)->forService($service)->create([
        'workspace_id' => $workspaceB->id,
    ]);

    $this->actingAs($attacker)->get("/w/{$workspaceB->slug}/dashboard")->assertNotFound();
    $this->actingAs($attacker)->get("/w/{$workspaceA->slug}/inquiries/{$inquiry->id}")->assertNotFound();
    $this->actingAs($attacker)->patch("/w/{$workspaceA->slug}/inquiries/{$inquiry->id}", [
        'status' => 'UNDER_REVIEW',
    ])->assertNotFound();
    $this->actingAs($attacker)->get("/w/{$workspaceA->slug}/services/{$service->id}/edit")->assertNotFound();

    $this->actingAs($victim)->get("/w/{$workspaceB->slug}/inquiries/{$inquiry->id}")->assertOk();
});

test('staff and freelancers only see assigned jobs and cannot list inquiries', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $staff = User::factory()->create();
    $staffMembership = addMember($workspace, $staff, MembershipRole::Staff);
    $freelancer = User::factory()->create();
    $freelancerMembership = addMember($workspace, $freelancer, MembershipRole::Freelancer);

    $customer = WorkspaceCustomer::factory()->create(['workspace_id' => $workspace->id]);

    $assignedJob = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
    ]);
    $assignedJob->activeAssignments()->create([
        'workspace_membership_id' => $staffMembership->id,
        'assigned_at' => now(),
    ]);

    $unassignedJob = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
    ]);

    $this->actingAs($staff)->get("/w/{$workspace->slug}/inquiries")->assertForbidden();
    $this->actingAs($staff)->get("/w/{$workspace->slug}/jobs/{$assignedJob->id}")->assertOk();
    $this->actingAs($staff)->get("/w/{$workspace->slug}/jobs/{$unassignedJob->id}")->assertForbidden();
    $this->actingAs($staff)->get("/w/{$workspace->slug}/invoices")->assertForbidden();

    $this->actingAs($freelancer)->get("/w/{$workspace->slug}/inquiries")->assertForbidden();
    $this->actingAs($freelancer)->get("/w/{$workspace->slug}/invoices")->assertForbidden();
    $this->actingAs($freelancer)->get("/w/{$workspace->slug}/jobs/{$unassignedJob->id}")->assertForbidden();

    $freelancerJob = Job::factory()->create([
        'workspace_id' => $workspace->id,
        'workspace_customer_id' => $customer->id,
    ]);
    $freelancerJob->activeAssignments()->create([
        'workspace_membership_id' => $freelancerMembership->id,
        'assigned_at' => now(),
    ]);

    $this->actingAs($freelancer)->get("/w/{$workspace->slug}/jobs/{$freelancerJob->id}")->assertOk();
});

test('finance cannot manage services and managers cannot access team administration', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $finance = User::factory()->create();
    addMember($workspace, $finance, MembershipRole::Finance);
    $manager = User::factory()->create();
    addMember($workspace, $manager, MembershipRole::Manager);

    $this->actingAs($finance)->get("/w/{$workspace->slug}/services")->assertForbidden();
    $this->actingAs($manager)->get("/w/{$workspace->slug}/team")->assertForbidden();
    $this->actingAs($owner)->get("/w/{$workspace->slug}/team")->assertOk();
});

test('an invitation creates membership only after acceptance by the matching email', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $invitee = User::factory()->create(['email' => 'invitee@example.test']);
    $wrongUser = User::factory()->create(['email' => 'other@example.test']);

    $token = Str::random(64);
    $invitation = WorkspaceInvitation::create([
        'workspace_id' => $workspace->id,
        'email' => 'invitee@example.test',
        'role' => MembershipRole::Manager,
        'token_hash' => hash('sha256', $token),
        'invited_by' => $owner->id,
        'status' => 'PENDING',
        'expires_at' => now()->addDays(7),
    ]);

    $this->actingAs($wrongUser)->post("/invitations/{$token}/accept")->assertSessionHasErrors('invitation');
    $this->assertDatabaseMissing('workspace_memberships', [
        'workspace_id' => $workspace->id,
        'user_id' => $wrongUser->id,
    ]);

    $this->actingAs($invitee)->post("/invitations/{$token}/accept")
        ->assertRedirect(route('workspace.dashboard', ['workspace' => $workspace->slug]));

    $this->assertDatabaseHas('workspace_memberships', [
        'workspace_id' => $workspace->id,
        'user_id' => $invitee->id,
        'role' => MembershipRole::Manager->value,
    ]);

    expect($invitation->fresh()->status)->toBe('ACCEPTED');
});

test('subscription limits are enforced server side', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $subscriptions = app(SubscriptionService::class);

    $subscriptions->subscriptionFor($workspace);

    for ($i = 0; $i < 3; $i++) {
        Service::factory()->forWorkspace($workspace)->create();
    }

    expect(fn () => $subscriptions->assertCanCreateService($workspace))
        ->toThrow(ValidationException::class);

    $workspaceTwo = Workspace::factory()->create();
    WorkspaceMembership::factory()->forWorkspace($workspaceTwo)->owner()->create();
    $subscriptions->subscriptionFor($workspaceTwo);
    expect($subscriptions->limitsFor($workspaceTwo)['members'])->toBe(3);
});

test('published services are public and drafts are not', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);

    $published = Service::factory()->forWorkspace($workspace)->published()->create([
        'name' => 'Layanan Publik',
        'status' => ServiceStatus::Published,
    ]);
    $draft = Service::factory()->forWorkspace($workspace)->draft()->create([
        'name' => 'Layanan Draf',
    ]);

    $this->get("/b/{$workspace->slug}")->assertInertia(
        fn (Assert $page) => $page
            ->component('public/business')
            ->has('services', 1)
            ->where('services.0.slug', $published->slug),
    );

    $this->get("/b/{$workspace->slug}/s/{$published->slug}")->assertOk();
    $this->get("/b/{$workspace->slug}/s/{$draft->slug}")->assertNotFound();
});

test('guest public pages are accessible without authentication', function () {
    [$owner, $workspace] = userWithWorkspace(MembershipRole::Owner);
    $service = appointmentService($workspace);

    $this->get("/b/{$workspace->slug}")->assertOk();
    $this->get("/b/{$workspace->slug}/s/{$service->slug}")->assertOk();
});
