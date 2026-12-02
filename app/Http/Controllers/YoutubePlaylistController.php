<?php

namespace App\Http\Controllers;

use App\Models\YoutubePlaylist;
use App\Services\YoutubeParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class YoutubePlaylistController extends Controller
{
    public function __construct(private readonly YoutubeParserService $youtubeParser)
    {
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:150'],
            'youtube_url' => ['required', 'string', 'max:500', 'url'],
            'category'    => ['nullable', 'string', 'max:50'],
            'is_favorite' => ['nullable', 'boolean'],
        ]);

        try {
            $parsed = $this->youtubeParser->parse($validated['youtube_url']);
        } catch (InvalidArgumentException $e) {
            return $this->validationFailed($request, $e->getMessage());
        }

        if (! $this->isYoutubeEmbeddable($validated['youtube_url'], $parsed['youtube_id'], $parsed['embed_type'])) {
            return $this->validationFailed(
                $request,
                'Video yang kamu masukkan tidak tersedia atau tidak mengizinkan pemutaran di luar YouTube. Coba ganti link-nya.'
            );
        }

        $playlist = YoutubePlaylist::create([
            'user_id'     => $request->user()->id,
            'title'       => trim($validated['title']),
            'youtube_url' => trim($validated['youtube_url']),
            'youtube_id'  => $parsed['youtube_id'],
            'embed_type'  => $parsed['embed_type'],
            'category'    => $validated['category'] ?? 'Lo-Fi / Ambient',
            'is_favorite' => $request->boolean('is_favorite'),
        ]);

        $playlist->embed_url = $this->youtubeParser->buildEmbedUrl($playlist->youtube_id, $playlist->embed_type);

        if ($request->expectsJson()) {
            return response()->json(['playlist' => $playlist], 201);
        }

        return back()->with('status', 'Playlist YouTube tersimpan.');
    }

    public function update(Request $request, YoutubePlaylist $playlist): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->id === $playlist->user_id, 403);

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:150'],
            'youtube_url' => ['required', 'string', 'max:500', 'url'],
        ]);

        try {
            $parsed = $this->youtubeParser->parse($validated['youtube_url']);
        } catch (InvalidArgumentException $e) {
            return $this->validationFailed($request, $e->getMessage());
        }

        if (! $this->isYoutubeEmbeddable($validated['youtube_url'], $parsed['youtube_id'], $parsed['embed_type'])) {
            return $this->validationFailed(
                $request,
                'Video yang kamu masukkan tidak tersedia atau tidak mengizinkan pemutaran di luar YouTube. Coba ganti link-nya.'
            );
        }

        $playlist->update([
            'title'       => trim($validated['title']),
            'youtube_url' => trim($validated['youtube_url']),
            'youtube_id'  => $parsed['youtube_id'],
            'embed_type'  => $parsed['embed_type'],
        ]);

        $playlist->embed_url = $this->youtubeParser->buildEmbedUrl($playlist->youtube_id, $playlist->embed_type);

        if ($request->expectsJson()) {
            return response()->json(['playlist' => $playlist]);
        }

        return back()->with('status', 'Playlist YouTube diperbarui.');
    }

    public function toggleFavorite(Request $request, YoutubePlaylist $playlist): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->id === $playlist->user_id, 403);

        $playlist->update(['is_favorite' => ! $playlist->is_favorite]);

        if ($request->expectsJson()) {
            return response()->json(['playlist' => $playlist->fresh()]);
        }

        return back();
    }

    public function destroy(Request $request, YoutubePlaylist $playlist): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->id === $playlist->user_id, 403);

        $playlist->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('status', 'Playlist dihapus.');
    }

    private function isYoutubeEmbeddable(string $rawUrl, string $youtubeId, string $embedType): bool
    {
        $checkUrl = $embedType === 'playlist'
            ? "https://www.youtube.com/playlist?list={$youtubeId}"
            : "https://www.youtube.com/watch?v={$youtubeId}";

        $response = Http::timeout(5)->get('https://www.youtube.com/oembed', [
            'url'    => $checkUrl,
            'format' => 'json',
        ]);

        return $response->successful();
    }

    private function validationFailed(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back()->withErrors(['youtube_url' => $message])->withInput();
    }
}