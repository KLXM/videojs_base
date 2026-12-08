<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase\Testing;

use Klxm\VideojsBase\Port\Assets;
use Klxm\VideojsBase\Port\Consent;
use Klxm\VideojsBase\Port\Media;
use Klxm\VideojsBase\Port\Stills;
use Klxm\VideojsBase\Port\Texts;
use Klxm\VideojsBase\Ports;

/** Ports without a host – for the self-test and for experiments */
final class MemoryPorts implements Assets, Media, Texts, Consent, Stills
{
    /** @var array<string, array<string, mixed>> media pool: name => resolve() result */
    public array $files = [];
    public string $language = 'de';
    /** @var list<array{service: string, options: array<string, string>}> */
    public array $wrapped = [];

    public static function register(bool $consent = false, bool $stills = false): self
    {
        $ports = new self();
        Ports::register($ports, $ports, $ports);
        Ports::registerConsent($consent ? $ports : null);
        Ports::registerStills($stills ? $ports : null);
        return $ports;
    }

    public function url(string $file): string
    {
        return isset($this->files[$file]) ? '/media/' . $file : '/assets/videojs/' . $file;
    }

    public function resolve(string $name): ?array
    {
        return $this->files[$name] ?? null;
    }

    public function language(): string
    {
        return $this->language;
    }

    public function wrap(string $service, string $html, array $options = []): string
    {
        $this->wrapped[] = ['service' => $service, 'options' => $options];
        return '<consent-embed service="' . $service . '"><template>' . $html . '</template></consent-embed>';
    }

    public function poster(string $service, string $videoId): ?string
    {
        return '/thumbs/' . $service . '-' . $videoId . '.jpg';
    }

    public function still(string $service, string $videoId): ?string
    {
        return '/stills/' . $service . '-' . $videoId . '.jpg';
    }
}
