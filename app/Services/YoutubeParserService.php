<?php

namespace App\Services;

use InvalidArgumentException;

class YoutubeParserService
{
    /**
     * Mengembalikan ['youtube_id' => string, 'embed_type' => 'video'|'playlist'].
     */
    public function parse(string $url): array
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);

        if ($parts === false || empty($parts['host'])) {
            throw new InvalidArgumentException('URL YouTube tidak valid.');
        }

        $host = strtolower($parts['host']);
        $query = [];
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        $path = trim($parts['path'] ?? '', '/');
        $segments = $path !== '' ? explode('/', $path) : [];

        // 1. Jika URL adalah halaman playlist murni (/playlist?list=PL...)
        if (! empty($query['list']) && ($path === 'playlist' || empty($this->extractVideoId($host, $query, $segments)))) {
            return [
                'youtube_id' => $this->sanitizeId((string) $query['list']),
                'embed_type' => 'playlist',
            ];
        }

        // 2. Ekstrak video ID dari berbagai format URL
        $videoId = $this->extractVideoId($host, $query, $segments);

        if ($videoId !== null && $videoId !== '') {
            return [
                'youtube_id' => $this->sanitizeId($videoId),
                'embed_type' => 'video',
            ];
        }

        // 3. Fallback jika hanya parameter list yang ada
        if (! empty($query['list'])) {
            return [
                'youtube_id' => $this->sanitizeId((string) $query['list']),
                'embed_type' => 'playlist',
            ];
        }

        throw new InvalidArgumentException('Tidak dapat menemukan ID video atau playlist dari URL YouTube tersebut.');
    }

    public function buildEmbedUrl(string $youtubeId, string $embedType = 'video'): string
    {
        $cleanId = urlencode($youtubeId);

        if ($embedType === 'playlist') {
            return "https://www.youtube.com/embed/videoseries?list={$cleanId}&rel=0";
        }

        return "https://www.youtube.com/embed/{$cleanId}?rel=0";
    }

    private function extractVideoId(string $host, array $query, array $segments): ?string
    {
        // youtu.be/<id>
        if (str_contains($host, 'youtu.be') && ! empty($segments[0])) {
            return $segments[0];
        }

        // youtube.com/watch?v=<id>
        if (! empty($query['v'])) {
            return (string) $query['v'];
        }

        // youtube.com/embed/<id>, /shorts/<id>, /live/<id>, /v/<id>
        if (count($segments) >= 2 && in_array($segments[0], ['embed', 'shorts', 'live', 'v'], true)) {
            return $segments[1];
        }

        return null;
    }

    private function sanitizeId(string $id): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_-]/', '', $id);
        if (empty($clean)) {
            throw new InvalidArgumentException('Format ID YouTube tidak valid.');
        }

        return $clean;
    }
}