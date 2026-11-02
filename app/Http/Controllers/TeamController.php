<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Models\WorkspaceMembership;
use App\Services\ActivityLogger;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request, WorkspaceContext $context, WorkspacePermission $permissions): Response
    {
        abort_unless($permissions->can($request->user('web'), 'workspace.member.manage'), 403);

        $workspace = $context->workspace();

        $members = $workspace->memberships()
            ->with('user')
            ->orderByRaw("CASE role WHEN 'OWNER' THEN 0 WHEN 'ADMIN' THEN 1 WHEN 'MANAGER' THEN 2 WHEN 'FINANCE' THEN 3 WHEN 'STAFF' THEN 4 ELSE 5 END")
            ->get()
            ->map(fn (WorkspaceMembership $membership) => [
                'id' => $membership->id,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role->value,
                'role_label' => $membership->role->label(),
                'status' => $membership->status->value,
                'joined_at' => $membership->joined_at?->toIso8601String(),
            ]);

        $invitations = $workspace->invitations()
            ->where('status', 'PENDING')
            ->where('expires_at', '>', now())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($invitation) => [
                'id' => $invitation->id,
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'role_label' => $invitation->role->label(),
                'expires_at' => $invitation->expires_at->toIso8601String(),
            ]);

        return Inertia::render('workspace/team', [
            'members' => $members,
            'invitations' => $invitations,
            'roles' => collect(MembershipRole::cases())
                ->reject(fn (MembershipRole $role) => $role === MembershipRole::Owner)
                ->map(fn (MembershipRole $role) => ['value' => $role->value, 'label' => $role->label()])
                ->values(),
        ]);
    }

    public function updateRole(
        Request $request,
        WorkspaceMembership $membership,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        ActivityLogger $activity,
    ): RedirectResponse {
        abort_unless($permissions->can($request->user('web'), 'workspace.member.manage'), 403);

        $activeWorkspace = $context->workspace();
        abort_unless($membership->workspace_id === $activeWorkspace->id, 404);

        $data = $request->validate([
            'role' => ['required', 'in:ADMIN,MANAGER,FINANCE,STAFF,FREELANCER'],
        ]);

        if ($membership->role === MembershipRole::Owner) {
            return back()->withErrors(['role' => 'Peran pemilik tidak dapat diubah dari halaman ini.']);
        }

        $oldRole = $membership->role->value;
        $membership->update(['role' => MembershipRole::from($data['role'])]);

        $activity->log($activeWorkspace, 'member.role_changed', $membership, [
            'from' => $oldRole,
            'to' => $data['role'],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Peran anggota diperbarui.']);

        return back();
    }

    public function destroy(
        Request $request,
        WorkspaceMembership $membership,
        WorkspaceContext $context,
        WorkspacePermission $permissions,
        ActivityLogger $activity,
    ): RedirectResponse {
        abort_unless($permissions->can($request->user('web'), 'workspace.member.manage'), 403);

        $activeWorkspace = $context->workspace();
        abort_unless($membership->workspace_id === $activeWorkspace->id, 404);

        if ($membership->role === MembershipRole::Owner) {
            return back()->withErrors(['member' => 'Pemilik workspace tidak dapat dihapus.']);
        }

        $membership->update(['status' => MembershipStatus::Removed]);

        $activity->log($activeWorkspace, 'member.removed', $membership, [
            'user_id' => $membership->user_id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Anggota dihapus dari workspace.']);

        return back();
    }
}
