<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'password',
        'focus_duration',
        'short_break_duration',
        'long_break_duration',
        'long_break_interval',
        'auto_start_breaks',
        'auto_start_pomodoros',
        'amo_mood',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'focus_duration'       => 'integer',
            'short_break_duration' => 'integer',
            'long_break_duration'  => 'integer',
            'long_break_interval'  => 'integer',
            'auto_start_breaks'    => 'boolean',
            'auto_start_pomodoros' => 'boolean',
        ];
    }

    public function youtubePlaylists(): HasMany
    {
        return $this->hasMany(YoutubePlaylist::class);
    }

    public function focusTasks(): HasMany
    {
        return $this->hasMany(FocusTask::class);
    }

    public function rootTasks(): HasMany
    {
        return $this->hasMany(FocusTask::class)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderByDesc('created_at');
    }

    public function pomodoroSessions(): HasMany
    {
        return $this->hasMany(PomodoroSession::class);
    }

    public function aiCoachMessages(): HasMany
    {
        return $this->hasMany(AiCoachMessage::class);
    }

    public function getPlannedSecondsFor(string $sessionType): int
    {
        $minutes = match ($sessionType) {
            'short_break' => $this->short_break_duration,
            'long_break'  => $this->long_break_duration,
            default       => $this->focus_duration,
        };

        return $minutes * 60;
    }
}