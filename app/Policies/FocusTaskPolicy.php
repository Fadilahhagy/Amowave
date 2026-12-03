<?php

namespace App\Policies;

use App\Models\FocusTask;
use App\Models\User;

class FocusTaskPolicy
{
    public function update(User $user, FocusTask $task): bool
    {
        return $user->id === $task->user_id;
    }

    public function delete(User $user, FocusTask $task): bool
    {
        return $user->id === $task->user_id;
    }
}