<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Lapis\Paths;
use Lapis\Seo\Redirects;

use function array_column;
use function array_flip;
use function count;
use function file_get_contents;
use function file_put_contents;
use function gmdate;
use function is_array;
use function is_file;
use function json_decode;
use function json_encode;

use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Checks every link of the site once and keeps the last report in
 * storage/link-check.json.
 *
 * @phpstan-import-type Place from LinkFinder
 * @phpstan-type Broken array{url: string, reason: string, places: list<Place>}
 * @phpstan-type Report array{checked_at: string, links: int, broken: list<Broken>}
 */
final readonly class LinkChecker
{
    /** Where the links are, how one is checked, the redirects, and the storage folder. */
    public function __construct(
        private LinkFinder $finder,
        private LinkTester $tester,
        private Redirects $redirects,
        private Paths $paths,
    ) {}

    /**
     * Checks every link and saves the report.
     *
     * @param ?callable(string): void $checking told each address before it is checked
     *
     * @return Report
     */
    public function check(?callable $checking = null): array
    {
        $links = $this->finder->links();
        $from = array_flip(array_column($this->redirects->all(), 'from'));
        $broken = [];

        foreach ($links as $url => $places) {
            $url = (string) $url; // PHP makes a numeric key an int

            if (null !== $checking) {
                $checking($url);
            }

            $reason = $this->tester->problem($url, $from);

            if (null !== $reason) {
                $broken[] = ['url' => $url, 'reason' => $reason, 'places' => $places];
            }
        }

        $report = ['checked_at' => gmdate('c'), 'links' => count($links), 'broken' => $broken];
        file_put_contents($this->file(), json_encode($report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $report;
    }

    /**
     * The last check's report.
     *
     * @return ?Report null before the first
     */
    public function report(): ?array
    {
        $file = $this->file();
        $checked = is_file($file);

        if (! $checked) {
            return null;
        }

        /** @var mixed $report */
        $report = json_decode((string) file_get_contents($file), associative: true);

        /** @var ?Report written by check() */
        return is_array($report) ? $report : null;
    }

    /** Where the report is kept. */
    private function file(): string
    {
        return $this->paths->storage('link-check.json');
    }
}
