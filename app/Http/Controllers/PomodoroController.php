<?php

namespace App\Http\Controllers;

use App\Models\PomodoroSession;
use App\Services\PomodoroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class PomodoroController extends Controller
{
    public function __construct(private readonly PomodoroService $pomodoroService)
    {
    }

    public function start(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'session_type'        => ['required', Rule::in([
                PomodoroSession::TYPE_FOCUS,
                PomodoroSession::TYPE_SHORT_BREAK,
                PomodoroSession::TYPE_LONG_BREAK,
            ])],
            'focus_task_id'       => ['nullable', 'integer', 'exists:focus_tasks,id'],
            'youtube_playlist_id' => ['nullable', 'integer', 'exists:youtube_playlists,id'],
        ]);

        try {
            $session = $this->pomodoroService->startSession(
                user: $request->user(),
                sessionType: $validated['session_type'],
                focusTaskId: $validated['focus_task_id'] ?? null,
                youtubePlaylistId: $validated['youtube_playlist_id'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['session_type' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'session'  => $session,
                'amo_mood' => $request->user()->fresh()->amo_mood,
            ]);
        }

        return back()->with('status', 'Timer session started.');
    }

    public function complete(Request $request, PomodoroSession $session): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $session);

        $validated = $request->validate([
            'actual_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $result = $this->pomodoroService->completeSession(
            session: $session,
            actualSeconds: $validated['actual_seconds'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return back()->with('status', 'Session completed! Great job.');
    }

    public function cancel(Request $request, PomodoroSession $session): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $session);

        $validated = $request->validate([
            'actual_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $updated = $this->pomodoroService->cancelSession(
            session: $session,
            actualSeconds: $validated['actual_seconds'] ?? 0,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'session'  => $updated,
                'amo_mood' => $request->user()->fresh()->amo_mood,
            ]);
        }

        return back()->with('status', 'Session stopped.');
    }

    public function updateSettings(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'focus_duration'       => ['required', 'integer', 'min:1', 'max:180'],
            'short_break_duration' => ['required', 'integer', 'min:1', 'max:60'],
            'long_break_duration'  => ['required', 'integer', 'min:1', 'max:120'],
            'long_break_interval'  => ['required', 'integer', 'min:1', 'max:12'],
            'auto_start_breaks'    => ['nullable', 'boolean'],
            'auto_start_pomodoros' => ['nullable', 'boolean'],
            'amo_mood'             => ['nullable', Rule::in(['calm', 'locked-in', 'rest', 'celebrate'])],
        ]);

        $user = $request->user();
        $user->update([
            'focus_duration'       => $validated['focus_duration'],
            'short_break_duration' => $validated['short_break_duration'],
            'long_break_duration'  => $validated['long_break_duration'],
            'long_break_interval'  => $validated['long_break_interval'],
            'auto_start_breaks'    => $request->boolean('auto_start_breaks'),
            'auto_start_pomodoros' => $request->boolean('auto_start_pomodoros'),
            'amo_mood'             => $validated['amo_mood'] ?? $user->amo_mood,
        ]);

        if ($request->expectsJson()) {
            $freshUser = $user->fresh();

            return response()->json([
                'message'     => 'Preferences updated.',
                'preferences' => [
                    'focus_duration'       => $freshUser->focus_duration,
                    'short_break_duration' => $freshUser->short_break_duration,
                    'long_break_duration'  => $freshUser->long_break_duration,
                    'long_break_interval'  => $freshUser->long_break_interval,
                    'auto_start_breaks'    => (bool) $freshUser->auto_start_breaks,
                    'auto_start_pomodoros' => (bool) $freshUser->auto_start_pomodoros,
                    'amo_mood'             => $freshUser->amo_mood,
                ],
            ]);
        }

        return back()->with('status', 'Preferences updated.');
    }

    private function authorizeOwner(Request $request, int $ownerId): void
    {
        abort_unless($request->user()->id === $ownerId, 403);
    }

    public function clearToday(Request $request): JsonResponse
        {
            PomodoroSession::where('user_id', $request->user()->id)
                ->where('session_type', 'focus')
                ->where('status', 'completed')
                ->whereDate('created_at', today())
                ->delete();

            return response()->json([
                'completed_focus_today' => 0,
            ]);
        }

    public function japanWallpapers(Request $request): JsonResponse
    {
        $page = max(1, min(10, (int) $request->query('page', random_int(1, 5))));
        $cacheKey = "amowave_japan_wallpapers_v2_p{$page}";

        $photos = Cache::get($cacheKey);

        if (empty($photos)) {
            try {
                $response = Http::timeout(8)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    ])
                    ->get('https://wallhaven.cc/api/v1/search', [
                        'q' => 'japan scenery',
                        'categories' => '100', // General only
                        'purity' => '100',     // SFW only
                        'ratios' => '16x9,16x10',
                        'sorting' => 'favorites',
                        'page' => $page,
                    ]);

                if ($response->successful()) {
                    $photos = collect($response->json('data', []))
                        ->filter(fn ($item) => !empty($item['path']) && !empty($item['thumbs']['large']))
                        ->take(12)
                        ->map(fn ($item) => [
                            'id' => $item['id'],
                            'title' => 'Japan Scenery #' . strtoupper($item['id']),
                            'thumb' => $item['thumbs']['large'],
                            'url' => $item['path'],
                            'author' => 'Wallhaven',
                            'link' => $item['url'] ?? 'https://wallhaven.cc',
                        ])
                        ->values()
                        ->all();

                    if (!empty($photos)) {
                        Cache::put($cacheKey, $photos, now()->addHours(6));
                    }
                }
            } catch (\Throwable $e) {
                $photos = [];
            }
        }

        // Curated free-license Japan photos from Unsplash as instant fallback
        if (empty($photos)) {
            $photos = [
                [
                    'id' => 'jp-fuji-mist',
                    'title' => 'Mount Fuji Dawn',
                    'thumb' => 'https://images.unsplash.com/photo-1490806843957-31f4c9a91c65?auto=format&fit=crop&w=400&q=75',
                    'url' => 'https://images.unsplash.com/photo-1490806843957-31f4c9a91c65?auto=format&fit=crop&w=1920&q=85',
                    'author' => 'JJ Ying',
                    'link' => 'https://unsplash.com/s/photos/japan?license=free',
                ],
                [
                    'id' => 'jp-kyoto-street',
                    'title' => 'Kyoto Quiet Alley',
                    'thumb' => 'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?auto=format&fit=crop&w=400&q=75',
                    'url' => 'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?auto=format&fit=crop&w=1920&q=85',
                    'author' => 'Su San Lee',
                    'link' => 'https://unsplash.com/s/photos/japan?license=free',
                ],
                [
                    'id' => 'jp-arashiyama',
                    'title' => 'Arashiyama Bamboo',
                    'thumb' => 'https://images.unsplash.com/photo-1503899036084-c55cdd92da26?auto=format&fit=crop&w=400&q=75',
                    'url' => 'https://images.unsplash.com/photo-1503899036084-c55cdd92da26?auto=format&fit=crop&w=1920&q=85',
                    'author' => 'Jezael Melgoza',
                    'link' => 'https://unsplash.com/s/photos/japan?license=free',
                ],
                [
                    'id' => 'jp-torii-lake',
                    'title' => 'Hakone Lakeside Torii',
                    'thumb' => 'https://images.unsplash.com/photo-1528360983277-13d401cdc186?auto=format&fit=crop&w=400&q=75',
                    'url' => 'https://images.unsplash.com/photo-1528360983277-13d401cdc186?auto=format&fit=crop&w=1920&q=85',
                    'author' => 'Tianshu Liu',
                    'link' => 'https://unsplash.com/s/photos/japan?license=free',
                ],
            ];
        }

        return response()->json([
            'photos' => $photos,
        ]);
    }
}