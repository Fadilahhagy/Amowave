<?php

namespace App\Http\Controllers;

use App\Models\PomodoroSession;
use App\Services\YoutubeParserService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PomodoroPageController extends Controller
{
    public function __construct(private readonly YoutubeParserService $youtubeParser)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user) {
            return view('pomodoro.index', [
                'user'                   => null,
                'tasks'                  => collect(),
                'playlists'              => collect(),
                'coachMessages'          => collect(),
                'activeSession'          => null,
                'completedFocusToday'    => 0,
                'totalFocusSecondsToday' => 0,
            ]);
        }

        $tasks = $user->rootTasks()
            ->with(['subtasks'])
            ->get();

        $playlists = $user->youtubePlaylists()
            ->orderByDesc('is_favorite')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($item) {
                $item->embed_url = $this->youtubeParser->buildEmbedUrl($item->youtube_id, $item->embed_type);
                return $item;
            });

        $coachMessages = $user->aiCoachMessages()
            ->with('focusTask')
            ->latest('id')
            ->limit(30)
            ->get()
            ->reverse()
            ->values();

        $activeSession = $user->pomodoroSessions()
            ->with(['focusTask', 'youtubePlaylist'])
            ->where('status', PomodoroSession::STATUS_RUNNING)
            ->latest('id')
            ->first();

        $completedFocusToday = $user->pomodoroSessions()
            ->completedFocusToday()
            ->count();

        $totalFocusSecondsToday = (int) $user->pomodoroSessions()
            ->where('session_type', PomodoroSession::TYPE_FOCUS)
            ->where('status', PomodoroSession::STATUS_COMPLETED)
            ->whereDate('ended_at', today())
            ->sum('actual_seconds');

        return view('pomodoro.index', [
            'user'                   => $user,
            'tasks'                  => $tasks,
            'playlists'              => $playlists,
            'coachMessages'          => $coachMessages,
            'activeSession'          => $activeSession,
            'completedFocusToday'    => $completedFocusToday,
            'totalFocusSecondsToday' => $totalFocusSecondsToday,
        ]);
    }
}