<?php

namespace App\Policies;

use App\Models\User;

abstract class ModulePolicy
{
    protected string $module;

    public function viewAny(User $user): bool
    {
        return $user->can("{$this->module}.view");
    }

    public function view(User $user): bool
    {
        return $user->can("{$this->module}.view");
    }

    public function create(User $user): bool
    {
        return $user->can("{$this->module}.create");
    }

    public function update(User $user): bool
    {
        return $user->can("{$this->module}.update");
    }

    public function delete(User $user): bool
    {
        return $user->can("{$this->module}.delete");
    }

    public function approve(User $user): bool
    {
        return $user->can("{$this->module}.approve");
    }

    public function manage(User $user): bool
    {
        return $user->can("{$this->module}.manage");
    }

    public function export(User $user): bool
    {
        return $user->can("{$this->module}.export");
    }
}
