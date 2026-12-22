<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VideoAsset;
use App\Support\AdminAccess;

class VideoAssetPolicy
{
    public function viewAny(User $user): bool
    {
        return AdminAccess::isContentManager($user);
    }

    public function view(User $user, VideoAsset $videoAsset): bool
    {
        return AdminAccess::isContentManager($user);
    }

    public function create(User $user): bool
    {
        return AdminAccess::isContentManager($user);
    }

    public function update(User $user, VideoAsset $videoAsset): bool
    {
        return AdminAccess::isContentManager($user);
    }

    public function delete(User $user, VideoAsset $videoAsset): bool
    {
        return AdminAccess::isSuperAdmin($user);
    }
}
