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
        'radius' => ['length', '1rem'],
        'border' => ['color', ''],
        'focus' => ['color', ''],
        'font' => ['font', ''],
        'scale' => ['length', '16px'],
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
            if ('' !== $value && self::valid($type, $value)) {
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

    public static function skin(string $skin): string
    {
        return in_array($skin, self::SKINS, true) ? $skin : 'default';
    }
}
