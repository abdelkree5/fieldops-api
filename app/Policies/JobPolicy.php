<?php

namespace App\Policies;

use App\Models\Job;
use App\Models\User;

class JobPolicy
{
    /** Everyone signed in may list jobs; the controller narrows the list per role. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Job $job): bool
    {
        if ($user->canManageWork()) {
            return true;
        }

        return $job->assigned_to === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canManageWork();
    }

    public function update(User $user, Job $job): bool
    {
        return $user->canManageWork();
    }

    public function delete(User $user, Job $job): bool
    {
        return $user->isAdmin();
    }

    public function assign(User $user, Job $job): bool
    {
        return $user->canManageWork() && ! $job->status->isClosed();
    }

    /** A manager may always move a job; a technician only on jobs assigned to them. */
    public function changeStatus(User $user, Job $job): bool
    {
        if ($user->canManageWork()) {
            return ! $job->status->isClosed();
        }

        return $job->assigned_to === $user->id && ! $job->status->isClosed();
    }
}
