<?php

namespace App\Services;

use App\Models\Workspace;
use App\Models\WorkspaceMembership;

class WorkspaceContext
{
    protected ?Workspace $workspace = null;

    protected ?WorkspaceMembership $membership = null;

    public function set(Workspace $workspace, WorkspaceMembership $membership): void
    {
        $this->workspace = $workspace;
        $this->membership = $membership;
        $this->membership->setRelation('workspace', $workspace);
    }

    public function workspace(): ?Workspace
    {
        return $this->workspace;
    }

    public function membership(): ?WorkspaceMembership
    {
        return $this->membership;
    }

    public function hasWorkspace(): bool
    {
        return $this->workspace !== null && $this->membership !== null;
    }

    public function clear(): void
    {
        $this->workspace = null;
        $this->membership = null;
    }
}
