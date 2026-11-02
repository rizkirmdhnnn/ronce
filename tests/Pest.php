<?php

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\Service;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Create a workspace and attach the given user with a role.
 */
function workspaceFor(User $user, MembershipRole $role = MembershipRole::Owner): Workspace
{
    $workspace = Workspace::factory()->create();

    WorkspaceMembership::factory()
        ->forWorkspace($workspace)
        ->state([
            'user_id' => $user->id,
            'role' => $role,
            'status' => MembershipStatus::Active,
        ])
        ->create();

    return $workspace;
}

/**
 * Create a new user and workspace membership.
 *
 * @return array{0: User, 1: Workspace}
 */
function userWithWorkspace(MembershipRole $role = MembershipRole::Owner): array
{
    $user = User::factory()->create();
    $workspace = workspaceFor($user, $role);

    return [$user, $workspace];
}

/**
 * Add an existing user to a workspace with a role.
 */
function addMember(Workspace $workspace, User $user, MembershipRole $role): WorkspaceMembership
{
    return WorkspaceMembership::factory()
        ->forWorkspace($workspace)
        ->state([
            'user_id' => $user->id,
            'role' => $role,
            'status' => MembershipStatus::Active,
        ])
        ->create();
}

/**
 * A published appointment service with weekday availability and a package.
 */
function appointmentService(Workspace $workspace, array $attributes = []): Service
{
    $service = Service::factory()
        ->forWorkspace($workspace)
        ->appointment()
        ->create(array_merge([
            'duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'min_lead_time_hours' => 0,
            'max_booking_days_ahead' => 60,
        ], $attributes));

    $service->packages()->create([
        'name' => 'Standard',
        'price_minor' => $service->base_price_minor,
        'is_default' => true,
        'is_active' => true,
    ]);

    return $service->fresh();
}
