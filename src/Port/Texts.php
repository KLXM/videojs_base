<?php
// SPDX-License-Identifier: MIT
declare(strict_types=1);

namespace Klxm\VideojsBase\Port;

/** Language of the current page (BCP 47, e.g. 'de', 'en') – player labels and track defaults follow it */
interface Texts
{
    public function language(): string;
}
