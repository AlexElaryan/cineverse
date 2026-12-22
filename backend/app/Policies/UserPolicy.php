<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AdminAccess;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return AdminAccess::isAdmin($user);
    }

    public function view(User $user, User $record): bool
    {
        return AdminAccess::isAdmin($user);
    }

    public function create(User $user): bool
    {
        return AdminAccess::isAdmin($user);
    }

    public function update(User $user, User $record): bool
    {
        if (! AdminAccess::isAdmin($user)) {
            return false;
        }

        if ($record->is($user)) {
            return false;
        }

        if (! AdminAccess::isSuperAdmin($user) && $record->roles()->whereIn('slug', ['super-admin', 'admin'])->exists()) {
            return false;
        }

        if (AdminAccess::isSuperAdmin($record) && $record->roles()->where('slug', 'super-admin')->count() === 1) {
            return false;
        }

        return true;
    }

    public function delete(User $user, User $record): bool
    {
        if (! AdminAccess::isAdmin($user) || $record->is($user)) {
            return false;
        }

        return ! (
            AdminAccess::isSuperAdmin($record)
            && User::query()->whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))->count() <= 1
        );
    }

    public function restore(User $user, User $record): bool
    {
        return AdminAccess::isAdmin($user)
            && (
                AdminAccess::isSuperAdmin($user)
                || ! $record->roles()->whereIn('slug', ['super-admin', 'admin'])->exists()
            );
    }

    public function forceDelete(User $user, User $record): bool
    {
        return AdminAccess::isSuperAdmin($user) && ! AdminAccess::isSuperAdmin($record);
    }
}
