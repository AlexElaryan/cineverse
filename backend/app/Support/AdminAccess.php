<?php

namespace App\Support;

use App\Models\User;

class AdminAccess
{
    public static function isSuperAdmin(?User $user): bool
    {
        return $user?->roles()->where('slug', 'super-admin')->exists() ?? false;
    }

    public static function isAdmin(?User $user): bool
    {
        return self::isSuperAdmin($user)
            || ($user?->roles()->where('slug', 'admin')->exists() ?? false);
    }

    public static function isContentManager(?User $user): bool
    {
        return self::isAdmin($user)
            || ($user?->roles()->where('slug', 'content-manager')->exists() ?? false);
    }

    public static function canAccessPanel(?User $user): bool
    {
        return self::isContentManager($user);
    }
}
