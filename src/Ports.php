<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

use Klxm\VideojsBase\Port\Assets;
use Klxm\VideojsBase\Port\Consent;
use Klxm\VideojsBase\Port\Media;
use Klxm\VideojsBase\Port\Stills;
use Klxm\VideojsBase\Port\Texts;
use LogicException;

/**
 * The host (REDAXO 5, REDAXO 6, KLXM Studio …) registers its implementations once while booting:
 *
 *     Ports::register(new MyAssets(), new MyMedia(), new MyTexts());
 *     Ports::registerConsent(new MyConsent());   // optional: YouTube/Vimeo behind a consent placeholder
 *     Ports::registerStills(new MyStills());     // optional: stills for YouTube/Vimeo without a consent port
 */
final class Ports
{
    /** Version of the core (hosts can check the major version) */
    public const VERSION = '1.0.0-beta.12';

    private static ?Assets $assets = null;
    private static ?Media $media = null;
    private static ?Texts $texts = null;
    private static ?Consent $consent = null;
    private static ?Stills $stills = null;

    public static function register(Assets $assets, Media $media, Texts $texts): void
    {
        self::$assets = $assets;
        self::$media = $media;
        self::$texts = $texts;
    }

    public static function registerConsent(?Consent $consent): void
    {
        self::$consent = $consent;
    }

    /** Stills for YouTube/Vimeo – only used when no consent port is registered (that one brings its own) */
    public static function registerStills(?Stills $stills): void
    {
        self::$stills = $stills;
    }

    public static function registered(): bool
    {
        return null !== self::$assets;
    }

    public static function hasConsent(): bool
    {
        return null !== self::$consent;
    }

    public static function hasStills(): bool
    {
        return null !== self::$stills;
    }

    public static function assets(): Assets
    {
        return self::$assets ?? throw new LogicException('videojs_base: no ports registered (Ports::register).');
    }

    public static function media(): Media
    {
        return self::$media ?? throw new LogicException('videojs_base: no ports registered (Ports::register).');
    }

    public static function texts(): Texts
    {
        return self::$texts ?? throw new LogicException('videojs_base: no ports registered (Ports::register).');
    }

    public static function consent(): Consent
    {
        return self::$consent ?? throw new LogicException('videojs_base: no consent port registered (Ports::registerConsent).');
    }

    public static function stills(): Stills
    {
        return self::$stills ?? throw new LogicException('videojs_base: no stills port registered (Ports::registerStills).');
    }
}
