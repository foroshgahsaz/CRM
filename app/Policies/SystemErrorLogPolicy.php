<?php

namespace App\Policies;

use App\Models\SystemErrorLog;
use App\Models\User;

class SystemErrorLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('system_errors.view');
    }

    public function view(User $user, SystemErrorLog $systemErrorLog): bool
    {
        return $user->can('system_errors.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SystemErrorLog $systemErrorLog): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('system.delete_any');
    }

    public function delete(User $user, SystemErrorLog $systemErrorLog): bool
    {
        return $user->can('system.delete_any');
    }
}
