<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Lapis\Events\McpRegistering;
use Lapis\Mcp\McpTool;
use Tempest\EventBus\EventHandler;

/**
 * Registers MCP tools for reading the latest broken-link report and running a
 * fresh link check via Lapis CMS's Model Context Protocol server.
 *
 * @phpstan-import-type Report from LinkChecker
 * @phpstan-type EmptyReport array{checked_at: null, links: int, broken: list<never>, note: string}
 */
final readonly class AddLinkCheckMcp
{
    /** The link checker service. */
    public function __construct(
        private LinkChecker $checker,
    ) {}

    /** Registers `link_check_report` and `link_check_run` on MCP startup. */
    #[EventHandler]
    public function __invoke(McpRegistering $event): void
    {
        $event->tool(new McpTool(
            name: 'link_check_report',
            description: 'Returns the latest broken-link report (checked_at, total links checked, and any broken URLs with the pages/settings where they appear).',
            properties: [],
            required: [],
            handler: $this->report(...),
            readOnly: true,
            idempotent: true,
        ));

        $event->tool(new McpTool(
            name: 'link_check_run',
            description: 'Runs a fresh link check across all published blocks and link settings, saves storage/link-check.json, and returns the report.',
            properties: [],
            required: [],
            handler: $this->run(...),
            readOnly: false,
            destructive: false,
            idempotent: true,
            ability: 'settings',
        ));
    }

    /**
     * Returns the saved link check report, or an empty placeholder when none exists yet.
     *
     * @return Report|EmptyReport
     */
    private function report(): array
    {
        $report = $this->checker->report();

        if (null === $report) {
            return [
                'checked_at' => null,
                'links' => 0,
                'broken' => [],
                'note' => 'No link check has been run yet.',
            ];
        }

        return $report;
    }

    /**
     * Runs a fresh link check and returns the saved report.
     *
     * @return Report
     */
    private function run(): array
    {
        return $this->checker->check();
    }
}
