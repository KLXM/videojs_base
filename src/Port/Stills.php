<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase\Port;

/**
 * Optional (Ports::registerStills): stills for YouTube/Vimeo when no consent port is registered – without one the
 * player shows a black box until "play". The host fetches the still once on its server and serves it from its own
 * domain (no request from the visitor to the provider). A registered consent port (consent_kit) takes precedence:
 * then its poster() is used and this port is not asked.
 */
interface Stills
{
    /**
     * Address of the still on the own server, or null (unknown id, provider not reachable, switched off).
     *
     * @param string $service 'youtube' or 'vimeo'
     * @param string $videoId the id from the address (hosts must validate it before using it in a file name)
     */
    public function still(string $service, string $videoId): ?string;
}
