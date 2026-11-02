<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\User;
use App\Services\WorkspaceContext;
use App\Services\WorkspacePermission;

class JobPolicy
{
    public function __construct(
        protected WorkspacePermission $permissions,
        protected WorkspaceContext $context,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->can($user, 'job.view.all')
            || $this->permissions->can($user, 'job.view.assigned');
    }

    public function view(User $user, Job $job): bool
    {
        if (! $this->belongsToContext($job)) {
            return false;
        }

        return $this->canViewJob($user, $job);
    }

    public function create(User $user): bool
    {
        return $this->permissions->can($user, 'job.manage');
    }

    public function update(User $user, Job $job): bool
    {
        if (! $this->belongsToContext($job)) {
            return false;
        }

        if ($this->permissions->can($user, 'job.view.all')) {
            return $this->permissions->can($user, 'job.update');
        }

        return $this->permissions->can($user, 'job.update')
            && $this->isAssigned($job);
    }

    public function assign(User $user, Job $job): bool
    {
        return $this->belongsToContext($job)
            && $this->permissions->can($user, 'job.assign');
    }

    public function updateTask(User $user, Job $job): bool
    {
        if (! $this->belongsToContext($job)) {
            return false;
        }

        if ($this->permissions->can($user, 'job.view.all')) {
            return $this->permissions->can($user, 'job.task.update');
        }

        return $this->permissions->can($user, 'job.task.update')
            && $this->isAssigned($job);
    }

    public function delete(User $user, Job $job): bool
    {
        return $this->belongsToContext($job)
            && $this->permissions->can($user, 'job.manage');
    }

    protected function canViewJob(User $user, Job $job): bool
    {
        if ($this->permissions->can($user, 'job.view.all')) {
            return true;
        }

        return $this->permissions->can($user, 'job.view.assigned') && $this->isAssigned($job);
    }

    protected function isAssigned(Job $job): bool
    {
        $membership = $this->context->membership();

        return $membership !== null && $job->isAssignedTo($membership);
    }

    protected function belongsToContext(Job $job): bool
    {
        return $this->context->workspace()?->id === $job->workspace_id;
    }
}
