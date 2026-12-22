<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WatchHistory;

class WatchHistoryPolicy
{
    public function update(User $user, WatchHistory $history): bool
    {
        return $history->user_id === $user->id;
    }

    public function delete(User $user, WatchHistory $history): bool
    {
        return $history->user_id === $user->id;
    }
}
