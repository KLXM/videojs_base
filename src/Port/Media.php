<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase\Port;

/**
 * Files of the host's media pool. A host may know more than one file per video (web versions, a chosen still,
 * caption/chapter tracks – e.g. video_editor in REDAXO 6); the player takes them over unless the call sets its own.
 */
interface Media
{
    /**
     * @return array{
     *     sources: list<array{url: string, type: string, media?: string}>,
     *     poster?: string,
     *     tracks?: list<array{src: string, kind: string, srclang: string, label: string, default?: bool}>,
     *     width?: int, height?: int, title?: string, alt?: string
     * }|null null when the name is not a known file
     */
    public function resolve(string $name): ?array;

    /** Public address of any media file (poster, VTT); null when unknown */
    public function url(string $name): ?string;
}
