<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase;

use Klxm\VideojsBase\Port\Assets;
use Klxm\VideojsBase\Port\Consent;
use Klxm\VideojsBase\Port\Media;
use Klxm\VideojsBase\Port\Texts;
use LogicException;

/**
 * The host (REDAXO 5, REDAXO 6, KLXM Studio …) registers its implementations once while booting:
 *
 *     Ports::register(new MyAssets(), new MyMedia(), new MyTexts());
 *     Ports::registerConsent(new MyConsent());   // optional: YouTube/Vimeo behind a consent placeholder
 */
final class Ports
{
    /** Version of the core (hosts can check the major version) */
    public const VERSION = '1.0.0-beta.10';

    private static ?Assets $assets = null;
    private static ?Media $media = null;
    private static ?Texts $texts = null;
    private static ?Consent $consent = null;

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

    public static function registered(): bool
    {
        return null !== self::$assets;
    }

    public static function hasConsent(): bool
    {
        return null !== self::$consent;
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
}
