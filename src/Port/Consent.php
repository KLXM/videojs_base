<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase\Port;

/**
 * Optional (Ports::registerConsent): external players (YouTube, Vimeo) behind a 2-click placeholder, e.g. consent_kit.
 * Without it they are rendered with preload="none" – nothing is fetched from the provider before "play".
 */
interface Consent
{
    /**
     * Wraps the player markup so it reaches the page only after consent (consent_kit: <consent-embed><template>).
     *
     * @param array{title?: string, ratio?: string, poster?: string} $options without 'poster' the consent manager may add
     *                                                                       a still of the video itself (consent_kit)
     */
    public function wrap(string $service, string $html, array $options = []): string;

    /** Still of a YouTube/Vimeo video served by the own server (no request to the provider), or null */
    public function poster(string $service, string $videoId): ?string;
}
