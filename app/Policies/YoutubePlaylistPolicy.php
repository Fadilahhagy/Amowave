<?php

namespace App\Policies;

use App\Models\User;
use App\Models\YoutubePlaylist;

class YoutubePlaylistPolicy
{
    public function update(User $user, YoutubePlaylist $playlist): bool
    {
        return $user->id === $playlist->user_id;
    }

    public function delete(User $user, YoutubePlaylist $playlist): bool
    {
        return $user->id === $playlist->user_id;
    }
}