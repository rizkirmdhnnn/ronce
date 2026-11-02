<?php

namespace App\Http\Controllers;

use App\Enums\SubscriptionPlan;
use App\Services\ActivityLogger;
use App\Services\SubscriptionService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use App\Services\WorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): Response
    {
        $memberships = $request->user('web')
            ->workspaceMemberships()
            ->with('workspace')
            ->where('status', 'ACTIVE')
            ->get()
            ->filter(fn ($membership) => $membership->workspace !== null)
            ->map(fn ($membership) => [
                'id' => $membership->workspace->id,
                'name' => $membership->workspace->name,
                'slug' => $membership->workspace->slug,
                'role' => $membership->role->value,
                'role_label' => $membership->role->label(),
                'timezone' => $membership->workspace->timezone,
                'currency' => $membership->workspace->currency,
            ])
            ->values();

        return Inertia::render('workspaces/index', [
            'workspaces' => $memberships,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('workspaces/create', [
            'timezones' => timezone_identifiers_list(),
            'defaultTimezone' => config('workspace.default_timezone'),
        ]);
    }

    public function store(Request $request, WorkspaceProvisioner $provisioner): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'timezone'],
            'currency' => ['required', 'in:IDR'],
        ]);

        $workspace = $provisioner->create($request->user('web'), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Workspace berhasil dibuat.']);

        return to_route('workspace.dashboard', ['workspace' => $workspace->slug]);
    }

    public function settings(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        SubscriptionService $subscriptions,
    ): Response {
        abort_unless(
            $permissions->can($request->user('web'), 'workspace.update')
            || $permissions->can($request->user('web'), 'workspace.member.manage'),
            403,
        );

        $workspace = $context->workspace();
        $usage = $subscriptions->usage($workspace);

        return Inertia::render('workspace/settings', [
            'workspace' => $workspace,
            'subscription' => $workspace->subscription,
            'usage' => $usage,
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function update(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        ActivityLogger $activity,
    ): RedirectResponse {
        abort_unless($permissions->can($request->user('web'), 'workspace.update'), 403);

        $workspace = $context->workspace();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'timezone'],
            'currency' => ['required', 'in:IDR'],
            'brand_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        // The public slug is an operational link; renaming a business does not
        // silently break links already shared with customers.
        $workspace->update($data);

        $activity->log($workspace, 'workspace.updated', $workspace, [
            'name' => $workspace->name,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan workspace disimpan.']);

        return back();
    }

    public function subscription(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        SubscriptionService $subscriptions,
    ): Response {
        abort_unless($permissions->can($request->user('web'), 'workspace.subscription.manage'), 403);

        $workspace = $context->workspace();
        $subscription = $subscriptions->subscriptionFor($workspace);

        return Inertia::render('workspace/subscription', [
            'subscription' => $subscription,
            'plans' => config('workspace.plans'),
            'usage' => $subscriptions->usage($workspace),
        ]);
    }

    public function changeSubscription(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        SubscriptionService $subscriptions,
        ActivityLogger $activity,
    ): RedirectResponse {
        abort_unless($permissions->can($request->user('web'), 'workspace.subscription.manage'), 403);

        $data = $request->validate([
            'plan' => ['required', 'in:STARTER,STUDIO,BUSINESS'],
        ]);

        $workspace = $context->workspace();
        $plan = SubscriptionPlan::from($data['plan']);
        $subscriptions->changePlan($workspace, $plan);

        $activity->log($workspace, 'subscription.plan_changed', $workspace, [
            'plan' => $plan->value,
            'billing' => 'manual',
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Paket diperbarui. Penagihan dilakukan manual pada MVP.',
        ]);

        return back();
    }
}
