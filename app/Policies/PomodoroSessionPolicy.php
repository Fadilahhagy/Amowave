<?php

namespace App\Policies;

use App\Models\PomodoroSession;
use App\Models\User;

class PomodoroSessionPolicy
{
    public function update(User $user, PomodoroSession $session): bool
    {
        return $user->id === $session->user_id;
    }
}