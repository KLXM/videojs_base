<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

/** Stylesheet and module of the player – the host adds them only to pages that contain one (needed()). */
final class Head
{
    /** @param string $design public address of the design file (Design::file()), optional */
    public static function tags(string $design = ''): string
    {
        $assets = Ports::assets();
        return '<link rel="stylesheet" href="' . htmlspecialchars($assets->url('videojs.css'), ENT_QUOTES) . '">'
            . ('' !== $design ? '<link rel="stylesheet" href="' . htmlspecialchars($design, ENT_QUOTES) . '">' : '')
            . '<script type="module" src="' . htmlspecialchars($assets->url('videojs.js'), ENT_QUOTES) . '"></script>';
    }

    /** Page (or fragment) contains a player – also one waiting in a consent placeholder's <template> */
    public static function needed(string $html): bool
    {
        return false !== stripos($html, '<video-player') || false !== stripos($html, '<audio-player');
    }

    /** Adds the tags before </head> when the page needs them and they are not there yet */
    public static function inject(string $html, string $design = ''): string
    {
        if (!self::needed($html) || str_contains($html, 'data-videojs-base') || false === ($pos = stripos($html, '</head>'))) {
            return $html;
        }
        $tags = str_replace(['<link ', '<script '], ['<link data-videojs-base ', '<script data-videojs-base '], self::tags($design));

        return substr($html, 0, $pos) . $tags . substr($html, $pos);
    }
}
