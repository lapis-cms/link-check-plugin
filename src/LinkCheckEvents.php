<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Lapis\Events\DoctorChecking;
use Lapis\Events\EditorStateBuilding;
use Tempest\EventBus\EventHandler;

use function count;
use function substr;

/** The last report, for ./lapis doctor and the editor's Broken links panel. */
final readonly class LinkCheckEvents
{
    /** The checker, whose last report is read. */
    public function __construct(
        private LinkChecker $checker,
    ) {}

    /** A line in ./lapis doctor: not checked yet, none broken, or how many. */
    #[EventHandler]
    public function doctor(DoctorChecking $event): void
    {
        $report = $this->checker->report();

        if (null === $report) {
            $event->check('info', 'Links', 'not checked yet – ./lapis links:check (schedule:run does it daily)');

            return;
        }

        $broken = count($report['broken']);
        $day = substr($report['checked_at'], offset: 0, length: 10);

        $event->check(
            0 === $broken ? 'ok' : 'warn',
            'Links',
            0 === $broken
                ? "{$report['links']} links, none broken ({$day})"
                : "{$broken} of {$report['links']} broken ({$day}) – More → Broken links, or ./lapis links:check",
        );
    }

    /** The last report, for the Broken links panel. */
    #[EventHandler]
    public function editor(EditorStateBuilding $event): void
    {
        $event->plugin('link-check', ['report' => $this->checker->report()]);
    }
}
