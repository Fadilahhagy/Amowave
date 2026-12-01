<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiCoachMessage extends Model
{
    use HasFactory;

    public const INTENT_DAILY_COACH    = 'daily_coach';
    public const INTENT_TASK_BREAKDOWN = 'task_breakdown';

    protected $fillable = [
        'user_id',
        'focus_task_id',
        'role',
        'intent',
        'content',
        'structured_payload',
        'amo_expression',
    ];

    protected function casts(): array
    {
        return [
            'structured_payload' => 'array',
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
}