<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMembership;
use App\Services\ActivityLogger;
use App\Services\OutboxService;
use App\Services\SubscriptionService;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function store(
        Request $request,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        SubscriptionService $subscriptions,
        ActivityLogger $activity,
        OutboxService $outbox,
    ): RedirectResponse {
        abort_unless($permissions->can($request->user('web'), 'workspace.member.manage'), 403);

        $workspace = $context->workspace();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'in:ADMIN,MANAGER,FINANCE,STAFF,FREELANCER'],
        ]);

        $subscriptions->assertCanInviteMember($workspace);

        $email = Str::lower($data['email']);

        $existingMember = $workspace->memberships()
            ->whereHas('user', fn ($query) => $query->whereRaw('lower(email) = ?', [$email]))
            ->where('status', 'ACTIVE')
            ->exists();

        if ($existingMember) {
            return back()->withErrors(['email' => 'Pengguna ini sudah menjadi anggota workspace.']);
        }

        $plainToken = Str::random(64);
        $expiresAt = now()->addDays(7);

        $invitation = DB::transaction(function () use (
            $workspace, $email, $data, $plainToken, $expiresAt, $request, $activity, $outbox
        ) {
            $workspace->invitations()
                ->where('email', $email)
                ->where('status', 'PENDING')
                ->update(['status' => 'REVOKED']);

            $invitation = $workspace->invitations()->create([
                'email' => $email,
                'role' => MembershipRole::from($data['role']),
                'token_hash' => hash('sha256', $plainToken),
                'invited_by' => $request->user('web')->id,
                'status' => 'PENDING',
                'expires_at' => $expiresAt,
            ]);

            $url = route('invitations.show', ['token' => $plainToken]);

            $outbox->queue($workspace, 'member.invited', $email, [
                'workspace' => $workspace->name,
                'role' => $data['role'],
                'url' => $url,
            ]);

            $activity->log($workspace, 'member.invited', $invitation, [
                'email' => $email,
                'role' => $data['role'],
            ]);

            return $invitation;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Undangan dibuat. Bagikan tautan undangan kepada anggota.',
        ]);
        Inertia::flash('invitation_url', route('invitations.show', ['token' => $plainToken]));

        return back();
    }

    public function show(string $token): Response
    {
        $invitation = $this->resolveInvitation($token);

        return Inertia::render('invitations/accept', [
            'invitation' => [
                'workspace' => $invitation->workspace->name,
                'workspace_slug' => $invitation->workspace->slug,
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'role_label' => $invitation->role->label(),
                'expires_at' => $invitation->expires_at->toIso8601String(),
            ],
            'token' => $token,
        ]);
    }

    public function accept(
        Request $request,
        string $token,
        ActivityLogger $activity,
    ): RedirectResponse {
        $invitation = $this->resolveInvitation($token);
        $user = $request->user('web');

        if (Str::lower($user->email) !== Str::lower($invitation->email)) {
            return back()->withErrors([
                'invitation' => 'Undangan ini ditujukan untuk alamat email lain. Masuk dengan email yang diundang.',
            ]);
        }

        DB::transaction(function () use ($invitation, $user, $activity) {
            $membership = WorkspaceMembership::query()->firstOrNew([
                'workspace_id' => $invitation->workspace_id,
                'user_id' => $user->id,
            ]);

            $membership->fill([
                'role' => $invitation->role,
                'status' => MembershipStatus::Active,
                'joined_at' => now(),
                'invited_at' => $invitation->created_at,
            ])->save();

            $invitation->update([
                'status' => 'ACCEPTED',
                'accepted_at' => now(),
                'accepted_by' => $user->id,
            ]);

            $activity->log($invitation->workspace, 'member.joined', $membership, [
                'role' => $invitation->role->value,
            ], $user);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Anda bergabung dengan '.$invitation->workspace->name.'.',
        ]);

        return to_route('workspace.dashboard', ['workspace' => $invitation->workspace->slug]);
    }

    public function revoke(
        Request $request,
        WorkspaceInvitation $invitation,
        WorkspacePermission $permissions,
        ActivityLogger $activity,
    ): RedirectResponse {
        abort_unless($permissions->can($request->user('web'), 'workspace.member.manage'), 403);

        $context = app(WorkspaceContext::class);
        abort_unless($context->workspace()->id === $invitation->workspace_id, 404);

        $invitation->update(['status' => 'REVOKED']);

        $activity->log($context->workspace(), 'member.invitation_revoked', $invitation, [
            'email' => $invitation->email,
        ]);

        return back();
    }

    protected function resolveInvitation(string $token): WorkspaceInvitation
    {
        $invitation = WorkspaceInvitation::query()
            ->with('workspace')
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        abort_unless($invitation->isPending(), 410, 'Undangan sudah kedaluwarsa atau telah digunakan.');

        return $invitation;
    }
}
