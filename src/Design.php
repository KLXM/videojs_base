<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

/**
 * Design of the players: a few CSS custom properties (--videojs-*) and the skin. Hosts build their design page from
 * VARIABLES/SKINS, store clean() values and print css() – no style attributes needed on the players (CSP).
 * Empty values keep Video.js' own defaults.
 */
final class Design
{
    /** name => [type, Video.js default for display] */
    public const VARIABLES = [
        'accent' => ['color', '#ffffff'],
        'accent-text' => ['color', ''],
        'radius' => ['length', '0px'],
        'border' => ['color', ''],
        'focus' => ['color', ''],
        'font' => ['font', ''],
        'scale' => ['length', '16px'],
        'fit' => ['keyword', 'cover'],
    ];

    /** Allowed words of the 'keyword' variables (fit: cover = fill the player without bars, contain = show all) */
    public const KEYWORDS = [
        'fit' => ['cover', 'contain'],
    ];

    /** Packaged skins of Video.js: default = frosted glass, neutral = plain */
    public const SKINS = ['default', 'neutral'];

    /**
     * @param array<string, mixed> $values
     * @return array<string, string> only known, valid, non-empty values
     */
    public static function clean(array $values): array
    {
        $out = [];
        foreach (self::VARIABLES as $name => [$type]) {
            $value = trim((string) ($values[$name] ?? ''));
            if ('' !== $value && ('keyword' === $type ? in_array($value, self::KEYWORDS[$name] ?? [], true) : self::valid($type, $value))) {
                $out[$name] = $value;
            }
        }

        return $out;
    }

    public static function valid(string $type, string $value): bool
    {
        return match ($type) {
            'color' => 1 === preg_match('~^(#[0-9a-f]{3}|#[0-9a-f]{6}|#[0-9a-f]{8}|(rgb|rgba|hsl|hsla|oklch)\([\d\s.,%/+-]{1,60}\))$~i', $value),
            'length' => 1 === preg_match('~^\d{1,3}(\.\d{1,3})?(px|rem|em|%)$~', $value),
            'font' => 1 === preg_match('~^[\w\s,"\'.-]{1,200}$~u', $value) && !str_contains($value, '\\'),
            'keyword' => in_array($value, array_merge(...array_values(self::KEYWORDS)), true),
            default => false,
        };
    }

    /** CSS for the stored values, e.g. ':root{--videojs-accent:#0071a5}' – '' when nothing is set */
    public static function css(array $values, string $selector = ':root'): string
    {
        $rules = '';
        foreach (self::clean($values) as $name => $value) {
            $rules .= '--videojs-' . $name . ':' . $value . ';';
        }

        return '' === $rules ? '' : $selector . '{' . rtrim($rules, ';') . '}';
    }

    /**
     * Writes css() to "{dir}/videojs-design-{hash}.css" (strict CSP: no inline styles), removes older design files there
     * and returns the file name – null when nothing is set (then there is no file at all). The hash in the name keeps
     * caches correct without query strings.
     */
    public static function file(string $dir, array $values): ?string
    {
        $css = self::css($values);
        $dir = rtrim($dir, '/\\');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('videojs_base: cannot create ' . $dir);
        }
        $name = '' === $css ? null : 'videojs-design-' . substr(hash('sha256', $css), 0, 12) . '.css';
        foreach (glob($dir . '/videojs-design-*.css') ?: [] as $old) {
            if (null === $name || basename($old) !== $name) {
                @unlink($old);
            }
        }
        if (null === $name) {
            return null;
        }
        $path = $dir . '/' . $name;
        if (!is_file($path)) {
            $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
            file_put_contents($tmp, $css . "\n");
            rename($tmp, $path);
        }

        return $name;
    }

    public static function skin(string $skin): string
    {
        return in_array($skin, self::SKINS, true) ? $skin : 'default';
    }
}
