<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FocusTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'parent_id',
        'title',
        'description',
        'estimated_pomodoros',
        'completed_pomodoros',
        'is_completed',
        'is_ai_generated',
        'sort_order',
        'target_date',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_pomodoros' => 'integer',
            'completed_pomodoros' => 'integer',
            'is_completed'        => 'boolean',
            'is_ai_generated'     => 'boolean',
            'sort_order'          => 'integer',
            'target_date'         => 'date',
            'completed_at'        => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(FocusTask::class, 'parent_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(FocusTask::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function pomodoroSessions(): HasMany
    {
        return $this->hasMany(PomodoroSession::class);
    }

    public function aiCoachMessages(): HasMany
    {
        return $this->hasMany(AiCoachMessage::class);
    }

    public function scopeRootOnly(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_completed', false);
    }
}