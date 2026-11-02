<?php

namespace App\Http\Middleware;

use App\Enums\WorkspaceStatus;
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveWorkspace
{
    public function __construct(protected WorkspaceContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->route('workspace');

        if (! $workspace instanceof Workspace) {
            $workspace = is_string($workspace)
                ? Workspace::query()->where('slug', $workspace)->first()
                : null;
        }

        if (! $workspace instanceof Workspace) {
            abort(404);
        }

        if ($workspace->status === WorkspaceStatus::Closed) {
            abort(404);
        }

        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $membership = $workspace->memberships()
            ->where('user_id', $user->id)
            ->where('status', 'ACTIVE')
            ->first();

        if ($membership === null) {
            abort(404);
        }

        $this->context->set($workspace, $membership);

        // The workspace is resolved and authorized here. Removing the route
        // parameter prevents it from being injected positionally into
        // controller arguments (resource ids come from the nested routes).
        $request->route()?->forgetParameter('workspace');

        return $next($request);
    }
}
