<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

/**
 * Turns what editors store into players:
 *  - <oembed url="…"> (CKEditor 5, TinyMCE for_oembed), with or without <figure class="media">
 *  - <video controls src="…">/<video controls><source …></video> from editor media dialogs (option 'video'); a
 *    <video> without controls is a background/decoration video (hero, autoplay loop) and stays as it is
 *  - iframes of YouTube/Vimeo (option 'iframes', off by default – consent managers usually handle those)
 * Content inside <template>, <consent-embed>, <noscript>, <textarea> and existing players stays untouched, so the
 * filter can run more than once and before a consent manager's own output filter.
 * Opt-out for single elements: data-videojs="off" (or data-no-videojs) on <video>, <oembed> or <iframe>.
 */
final class Embed
{
    /** @param array{video?: bool, iframes?: bool} $options */
    public static function rewrite(string $html, array $options = []): string
    {
        $options += ['video' => true, 'iframes' => false];
        if (false === stripos($html, '<oembed') && !($options['video'] && 1 === preg_match('~<video[\s>]~i', $html)) && !($options['iframes'] && false !== stripos($html, '<iframe'))) {
            return $html;
        }
        $parts = preg_split('~(<(template|consent-embed|noscript|textarea|video-player|audio-player|media-i18n)\b.*?</\2\s*>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (false === $parts) {
            return $html;
        }
        $out = '';
        for ($i = 0, $n = count($parts); $i < $n; ++$i) {
            if (1 === $i % 3) {
                $out .= $parts[$i];  // protected block
                continue;
            }
            if (2 === $i % 3) {
                continue;            // tag name of the protected block
            }
            $out .= self::rewritePart($parts[$i], $options);
        }

        return $out;
    }

    /** @param array{video: bool, iframes: bool} $options */
    private static function rewritePart(string $html, array $options): string
    {
        $html = (string) preg_replace_callback(
            '~(?:<figure\b[^>]*\bclass=["\'][^"\']*\bmedia\b[^"\']*["\'][^>]*>\s*)?<oembed\b[^>]*\burl=(["\'])(.*?)\1[^>]*>(?:\s*</oembed>)?(?:\s*</figure>)?~is',
            static function (array $m): string {
                if (self::optedOut($m[0])) {
                    return $m[0];
                }
                $player = Player::for(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'))->html();
                return '' !== $player ? $player : $m[0];
            },
            $html,
        );
        if ($options['video']) {
            // <video(?=[\s>]) – not <video-skin>/<video-player> of players created above (\b would match at the hyphen)
            $html = (string) preg_replace_callback('~<video(?=[\s>])([^>]*)>(.*?)</video>~is', static fn (array $m): string => self::video($m[1], $m[2]) ?? $m[0], $html);
        }
        if ($options['iframes']) {
            $html = (string) preg_replace_callback('~<iframe\b([^>]*)>\s*</iframe>~is', static function (array $m): string {
                if (self::optedOut($m[1])) {
                    return $m[0];
                }
                $src = self::attr($m[1], 'src');
                $detected = '' !== $src ? Source::detect($src) : null;
                if (null === $detected || !in_array($detected['kind'], [Source::YOUTUBE, Source::VIMEO], true)) {
                    return $m[0];
                }
                return Player::for($src)->title(self::attr($m[1], 'title'))->html();
            }, $html);
        }

        return $html;
    }

    private static function video(string $attributes, string $inner): ?string
    {
        // only videos meant to be operated: without controls it is a background/decoration video
        if (self::optedOut($attributes) || 1 !== preg_match('~\scontrols(?=[\s=/>]|$)~i', ' ' . $attributes)) {
            return null;
        }
        $src = self::attr($attributes, 'src');
        $sources = [];
        preg_match_all('~<source\b([^>]*)>~i', $inner, $sm);
        foreach ($sm[1] as $s) {
            $url = self::attr($s, 'src');
            if ('' !== $url) {
                $sources[] = [$url, self::attr($s, 'type'), self::attr($s, 'media')];
            }
        }
        $first = '' !== $src ? $src : ($sources[0][0] ?? '');
        if ('' === $first) {
            return null;
        }
        $player = Player::for($first)->title(self::attr($attributes, 'title'))->poster(self::attr($attributes, 'poster'));
        foreach ($sources as [$url, $type, $media]) {
            $player->source($url, $type, $media);
        }
        preg_match_all('~<track\b([^>]*)>~i', $inner, $tm);
        foreach ($tm[1] as $t) {
            $kind = self::attr($t, 'kind');
            $player->track('' !== $kind ? $kind : 'subtitles', self::attr($t, 'src'), self::attr($t, 'srclang'), self::attr($t, 'label'), 1 === preg_match('~\sdefault\b~i', $t));
        }
        if (1 === preg_match('~\sloop\b~i', $attributes)) {
            $player->loop();
        }
        if (1 === preg_match('~\smuted\b~i', $attributes)) {
            $player->muted();
        }
        $html = $player->html();

        return '' !== $html ? $html : null;
    }

    /** data-videojs="off" or data-no-videojs in the given tag/attributes */
    private static function optedOut(string $attributes): bool
    {
        return 1 === preg_match('~\sdata-no-videojs(?=[\s=/>]|$)|\sdata-videojs\s*=\s*(["\']?)off\1~i', ' ' . $attributes);
    }

    private static function attr(string $attributes, string $name): string
    {
        return 1 === preg_match('~\s' . preg_quote($name, '~') . '\s*=\s*(["\'])(.*?)\1~is', ' ' . $attributes, $m)
            ? html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : '';
    }
}
