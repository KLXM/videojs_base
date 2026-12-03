<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase\Port;

/** Where the host publishes the built files of the core (dist/videojs.js, dist/videojs.css, dist/chunks/…). */
interface Assets
{
    /** Public address of a file below dist/, e.g. url('videojs.js') → /assets/addons/videojs/dist/videojs.js?v=… */
    public function url(string $file): string;
}
