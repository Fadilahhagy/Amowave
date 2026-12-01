<?php

namespace App\Http\Controllers;

use App\Models\YoutubePlaylist;
use App\Services\YoutubeParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['youtube_url' => $e->getMessage()])->withInput();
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
}