<?php

namespace App\Http\Middleware;

use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Always resolve identities by their explicit guard. Customer routes
        // set the customer guard as the default for the request; relying on
        // Request::user() here would mix global customer identity with staff.
        $user = $request->user('web');
        $context = app(WorkspaceContext::class);
        $permissions = app(WorkspacePermission::class);

        $workspaces = [];

        if ($user !== null) {
            $workspaces = $user->workspaceMemberships()
                ->with('workspace')
                ->where('status', 'ACTIVE')
                ->get()
                ->filter(fn ($item) => $item->workspace !== null)
                ->map(fn ($item) => [
                    'id' => $item->workspace->id,
                    'name' => $item->workspace->name,
                    'slug' => $item->workspace->slug,
                    'role' => $item->role->value,
                    'role_label' => $item->role->label(),
                ])
                ->values()
                ->all();
        }

        $customer = $request->user('customer');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'customer' => $customer,
            ],
            // Resolved lazily: this middleware runs before the route-level
            // ResolveWorkspace middleware, so the workspace context is only
            // available once the response props are actually evaluated.
            'currentWorkspace' => fn (): ?array => ($workspace = $context->workspace()) !== null ? [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'slug' => $workspace->slug,
                'timezone' => $workspace->timezone,
                'currency' => $workspace->currency,
                'brand_color' => $workspace->brand_color,
                'role' => $context->membership()?->role->value,
                'role_label' => $context->membership()?->role->label(),
            ] : null,
            'permissions' => fn (): array => $context->hasWorkspace()
                ? $permissions->capabilitiesFor($context->membership())
                : [],
            'workspaces' => $workspaces,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
