<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PomodoroSession extends Model
{
    use HasFactory;

    public const METHOD_POMODORO = 'pomodoro';

    public const TYPE_FOCUS       = 'focus';
    public const TYPE_SHORT_BREAK = 'short_break';
    public const TYPE_LONG_BREAK  = 'long_break';

    public const STATUS_RUNNING   = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'focus_task_id',
        'youtube_playlist_id',
        'method_type',
        'session_type',
        'status',
        'planned_seconds',
        'actual_seconds',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'planned_seconds' => 'integer',
            'actual_seconds'  => 'integer',
            'started_at'      => 'datetime',
            'ended_at'        => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function focusTask(): BelongsTo
    {
        return $this->belongsTo(FocusTask::class);
    }

    public function youtubePlaylist(): BelongsTo
    {
        return $this->belongsTo(YoutubePlaylist::class);
    }

    public function scopeCompletedFocusToday(Builder $query): Builder
    {
        return $query->where('session_type', self::TYPE_FOCUS)
            ->where('status', self::STATUS_COMPLETED)
            ->whereDate('ended_at', today());
    }
}