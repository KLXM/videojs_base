<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

/**
 * What a source is: an own file (video/audio), a stream (HLS, DASH) or an external service (YouTube, Vimeo).
 * Accepts addresses and media pool names; never contacts anyone.
 */
final class Source
{
    public const FILE = 'file';
    public const AUDIO = 'audio';
    public const HLS = 'hls';
    public const DASH = 'dash';
    public const YOUTUBE = 'youtube';
    public const VIMEO = 'vimeo';

    private const VIDEO_TYPES = ['mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'mov' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg'];
    private const AUDIO_TYPES = ['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'opus' => 'audio/ogg', 'wav' => 'audio/wav', 'flac' => 'audio/flac'];

    /**
     * @return array{kind: string, url: string, type: string, id?: string, start?: int}|null null for anything that is
     *                                                                                      no playable source
     */
    public static function detect(string $source): ?array
    {
        $source = trim(html_entity_decode($source, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ('' === $source) {
            return null;
        }
        if (1 === preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([\w-]{11})(?![\w-])~i', $source, $m)) {
            $start = self::start($source);
            return ['kind' => self::YOUTUBE, 'id' => $m[1], 'url' => 'https://www.youtube-nocookie.com/watch?v=' . $m[1] . ($start > 0 ? '&t=' . $start : ''), 'type' => 'video/youtube'] + ($start > 0 ? ['start' => $start] : []);
        }
        if (1 === preg_match('~vimeo\.com/(?:video/|channels/[\w-]+/|groups/[\w-]+/videos/)?(\d{5,12})(?:/([\da-f]{6,}))?(?![\d])~i', $source, $m)) {
            // unlisted videos carry a hash (vimeo.com/123/abc or ?h=abc) – keep it, Vimeo refuses them otherwise
            $hash = $m[2] ?? (1 === preg_match('~[?&]h=([\da-f]{6,})~i', $source, $h) ? $h[1] : '');
            return ['kind' => self::VIMEO, 'id' => $m[1], 'url' => 'https://vimeo.com/' . $m[1] . ('' !== $hash ? '/' . $hash : ''), 'type' => 'video/vimeo'];
        }
        $path = strtolower((string) parse_url($source, PHP_URL_PATH));
        $extension = pathinfo('' !== $path ? $path : strtolower($source), PATHINFO_EXTENSION);
        if ('m3u8' === $extension) {
            return ['kind' => self::HLS, 'url' => $source, 'type' => 'application/x-mpegurl'];
        }
        if ('mpd' === $extension) {
            return ['kind' => self::DASH, 'url' => $source, 'type' => 'application/dash+xml'];
        }
        if (isset(self::VIDEO_TYPES[$extension])) {
            return ['kind' => self::FILE, 'url' => $source, 'type' => self::VIDEO_TYPES[$extension]];
        }
        if (isset(self::AUDIO_TYPES[$extension])) {
            return ['kind' => self::AUDIO, 'url' => $source, 'type' => self::AUDIO_TYPES[$extension]];
        }

        return null;
    }

    /** Address that looks like a file name of the media pool (no scheme, no slash) */
    public static function isMediaName(string $source): bool
    {
        return 1 === preg_match('~^[\w.-]+\.\w{2,5}$~', trim($source));
    }

    /** Start time from t=90, t=1m30s, start=90 */
    private static function start(string $url): int
    {
        if (1 !== preg_match('~[?&#](?:t|start)=((?:\d+h)?(?:\d+m)?\d+s?)~i', $url, $m)) {
            return 0;
        }
        if (ctype_digit($m[1])) {
            return (int) $m[1];
        }
        preg_match('~(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?~', $m[1], $p);

        return 3600 * (int) ($p[1] ?? 0) + 60 * (int) ($p[2] ?? 0) + (int) ($p[3] ?? 0);
    }
}
