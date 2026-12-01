<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Tempest\Console\Console;
use Tempest\Console\ConsoleCommand;
use Tempest\Console\ExitCode;
use Tempest\Console\Schedule;
use Tempest\Console\Scheduler\Every;

use function count;

final readonly class LinkCheckCommands
{
    /** The console, and the checker. */
    public function __construct(
        private Console $console,
        private LinkChecker $checker,
    ) {}

    /** Once a day by schedule:run, so the toolbar and doctor show a fresh report. */
    #[Schedule(Every::DAY)]
    #[ConsoleCommand(name: 'links:check', description: 'Checks the links on the site\'s pages and lists the broken ones (More → Broken links)')]
    public function check(): ExitCode
    {
        $report = $this->checker->check();

        foreach ($report['broken'] as $link) {
            $this->console->error("{$link['url']}: {$link['reason']}");

            foreach ($link['places'] as $place) {
                $this->console->writeln('  ' . $place['label'] . ('' === $place['url'] ? '' : " ({$place['url']})"));
            }
        }

        $broken = count($report['broken']);
        $summary = "Links checked: {$report['links']}, broken: {$broken}.";

        if (0 === $broken) {
            $this->console->success($summary);

            return ExitCode::SUCCESS;
        }

        $this->console->warning($summary);

        return ExitCode::SUCCESS;
    }
}
