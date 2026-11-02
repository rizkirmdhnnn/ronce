<?php

use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia as Assert;

test('console pages share the resolved workspace context with the frontend', function () {
    $this->seed();

    $owner = User::where('email', 'owner@ronce.test')->firstOrFail();
    $workspace = Workspace::where('slug', 'ronce-studio')->firstOrFail();

    $this->actingAs($owner)
        ->get("/w/{$workspace->slug}/dashboard")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentWorkspace.slug', $workspace->slug)
            ->where('currentWorkspace.role', 'OWNER')
            ->where('permissions', fn ($permissions) => collect($permissions)->contains('booking.view'))
        );
});

test('workspace context is absent outside a workspace route', function () {
    $this->seed();

    $owner = User::where('email', 'owner@ronce.test')->firstOrFail();

    $this->actingAs($owner)
        ->get('/workspaces')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentWorkspace', null)
            ->where('permissions', [])
        );
});
