<?php

namespace App\Services;

use App\Models\FocusTask;
use App\Models\PomodoroSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PomodoroService
{
    public function startSession(
        User $user,
        string $sessionType = PomodoroSession::TYPE_FOCUS,
        ?int $focusTaskId = null,
        ?int $youtubePlaylistId = null,
        string $methodType = PomodoroSession::METHOD_POMODORO
    ): PomodoroSession {
        $this->validateSessionType($sessionType);

        return DB::transaction(function () use ($user, $sessionType, $focusTaskId, $youtubePlaylistId, $methodType) {
            // Batalkan sesi lain yang masih berstatus running agar tidak tumpang tindih
            $user->pomodoroSessions()
                ->where('status', PomodoroSession::STATUS_RUNNING)
                ->update([
                    'status'   => PomodoroSession::STATUS_CANCELLED,
                    'ended_at' => now(),
                ]);

            $task = null;
            if ($focusTaskId !== null) {
                $task = $user->focusTasks()->findOrFail($focusTaskId);
            }

            $playlist = null;
            if ($youtubePlaylistId !== null) {
                $playlist = $user->youtubePlaylists()->findOrFail($youtubePlaylistId);
            }

            $plannedSeconds = $user->getPlannedSecondsFor($sessionType);

            $session = PomodoroSession::create([
                'user_id'             => $user->id,
                'focus_task_id'       => $task?->id,
                'youtube_playlist_id' => $playlist?->id,
                'method_type'         => $methodType,
                'session_type'        => $sessionType,
                'status'              => PomodoroSession::STATUS_RUNNING,
                'planned_seconds'     => $plannedSeconds,
                'actual_seconds'      => 0,
                'started_at'          => now(),
            ]);

            $nextMood = match ($sessionType) {
                PomodoroSession::TYPE_FOCUS => 'locked-in',
                default                     => 'rest',
            };

            $user->update(['amo_mood' => $nextMood]);

            return $session->load(['focusTask', 'youtubePlaylist']);
        });
    }

    public function completeSession(PomodoroSession $session, ?int $actualSeconds = null): array
    {
        return DB::transaction(function () use ($session, $actualSeconds) {
            $session->refresh();
            $user = $session->user;

            $elapsed = $actualSeconds !== null
                ? max(0, min($actualSeconds, $session->planned_seconds * 2))
                : ($session->started_at
                    ? min($session->planned_seconds, max(1, (int) $session->started_at->diffInSeconds(now())))
                    : $session->planned_seconds);

            $session->update([
                'status'         => PomodoroSession::STATUS_COMPLETED,
                'actual_seconds' => $elapsed,
                'ended_at'       => now(),
            ]);

            $completedFocusToday = $user->pomodoroSessions()
                ->completedFocusToday()
                ->count();

            if ($session->session_type === PomodoroSession::TYPE_FOCUS) {
                if ($session->focusTask) {
                    $session->focusTask->increment('completed_pomodoros');
                    $this->syncParentCompletedPomodoros($session->focusTask);
                }

                $user->update(['amo_mood' => 'celebrate']);

                $recommendedBreak = ($completedFocusToday % max(1, $user->long_break_interval)) === 0
                    ? PomodoroSession::TYPE_LONG_BREAK
                    : PomodoroSession::TYPE_SHORT_BREAK;

                return [
                    'session'                => $session->fresh(['focusTask', 'youtubePlaylist']),
                    'completed_focus_today'  => $completedFocusToday,
                    'recommended_next_type'  => $recommendedBreak,
                    'amo_mood'               => 'celebrate',
                ];
            }

            $user->update(['amo_mood' => 'calm']);

            return [
                'session'               => $session->fresh(['focusTask', 'youtubePlaylist']),
                'completed_focus_today' => $completedFocusToday,
                'recommended_next_type' => PomodoroSession::TYPE_FOCUS,
                'amo_mood'              => 'calm',
            ];
        });
    }

    public function cancelSession(PomodoroSession $session, int $actualSeconds = 0): PomodoroSession
    {
        return DB::transaction(function () use ($session, $actualSeconds) {
            $session->update([
                'status'         => PomodoroSession::STATUS_CANCELLED,
                'actual_seconds' => max(0, $actualSeconds),
                'ended_at'       => now(),
            ]);

            $session->user->update(['amo_mood' => 'calm']);

            return $session->fresh(['focusTask', 'youtubePlaylist']);
        });
    }

    private function syncParentCompletedPomodoros(FocusTask $task): void
    {
        if ($task->parent_id === null) {
            return;
        }

        $parent = $task->parent;
        if ($parent) {
            $parent->increment('completed_pomodoros');
            $this->syncParentCompletedPomodoros($parent);
        }
    }

    private function validateSessionType(string $sessionType): void
    {
        $allowed = [
            PomodoroSession::TYPE_FOCUS,
            PomodoroSession::TYPE_SHORT_BREAK,
            PomodoroSession::TYPE_LONG_BREAK,
        ];

        if (! in_array($sessionType, $allowed, true)) {
            throw new InvalidArgumentException("Tipe sesi tidak valid: {$sessionType}");
        }
    }
}