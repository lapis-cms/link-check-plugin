<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Lapis\Plugins\Extend;
use Lapis\Plugins\Plugin;
use Override;

/**
 * Checks the links editors put on the site (blocks and link settings) once
 * a day, or with ./lapis links:check, and lists the broken ones under
 * More → Broken links and in ./lapis doctor.
 */
final class LinkCheckPlugin implements Plugin
{
    /** The plugin's name: the key of `plugins:` in lapis.config.php. */
    #[Override]
    public function name(): string
    {
        return 'link-check';
    }

    /** Its name in `./lapis plugins`. */
    #[Override]
    public function title(): string
    {
        return 'Broken links';
    }

    /** The editor's Broken links panel. */
    #[Override]
    public function register(Extend $lapis): void
    {
        $lapis->editorScript(__DIR__ . '/../editor/link-check.js');
    }
}
