<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Lapis\Assets\HttpFetcher;
use Lapis\Mail\MailStatus;
use Lapis\Paths;
use Lapis\Routing\FileRouter;
use RuntimeException;

use function array_key_exists;
use function in_array;
use function is_file;
use function is_string;
use function ltrim;
use function parse_url;
use function preg_match;
use function rawurldecode;
use function str_contains;
use function str_starts_with;
use function strtolower;
use function substr;
use function Tempest\Intl\translate;

use const PHP_URL_HOST;
use const PHP_URL_PATH;

/** Whether an address works. */
final readonly class LinkTester
{
    /** The router and folders the site's own addresses are found in, the fetcher for other sites, and the site's address. */
    public function __construct(
        private FileRouter $router,
        private Paths $paths,
        private HttpFetcher $http,
        private MailStatus $site,
    ) {}

    /**
     * Why an address is broken, or null when it works or cannot be judged:
     * the site's own through its router, files on disk and redirects; others with a GET.
     *
     * @param array<string, int> $redirects the redirected paths ("/old")
     */
    public function problem(string $url, array $redirects): ?string
    {
        $lower = strtolower($url);
        $unchecked = preg_match('/^(mailto|tel|sms|javascript|data):/', $lower);

        if (str_starts_with($lower, '#') || 1 === $unchecked) {
            return null;
        }

        $url = str_starts_with($url, '//') ? "https:{$url}" : $url;
        $host = parse_url($url, PHP_URL_HOST);
        $own = parse_url($this->site->baseUri(), PHP_URL_HOST);

        if (is_string($host) && $host !== $own) {
            return $this->external($url);
        }

        $path = '/' . ltrim(rawurldecode((string) parse_url($url, PHP_URL_PATH)), characters: '/');

        $exists = $this->exists($path, $redirects);

        return $exists ? null : translate('link_check.not_found');
    }

    /**
     * Whether a path of the site is there: a file of /uploads or /assets, a page, or a redirect.
     *
     * @param array<string, int> $redirects
     */
    private function exists(string $path, array $redirects): bool
    {
        if (str_contains($path, '..')) {
            return false;
        }

        if (str_starts_with($path, '/uploads/')) {
            return is_file($this->paths->uploads(substr($path, offset: 9)));
        }

        if (str_starts_with($path, '/assets/')) {
            return is_file($this->paths->assets(substr($path, offset: 8)));
        }

        $page = $this->router->resolve($path);

        return null !== $page || array_key_exists($path, $redirects);
    }

    /** Another site's address: broken when it is gone (404, 410) or cannot be reached at all. */
    private function external(string $url): ?string
    {
        try {
            // shortcut: a GET reads the whole answer (a big PDF too, within 30 s); a HEAD would do once HttpFetcher has one.
            $this->http->get($url);
        } catch (RuntimeException $e) {
            $m = [];
            $matched = preg_match('/\((\d+)\)/', $e->getMessage(), $m);
            $status = 1 === $matched ? (int) ($m[1] ?? 0) : 0;

            // 401, 403, 429 and 5xx are often a site turning robots away, or down for a moment: not reported.
            return match (true) {
                in_array($status, [404, 410], strict: true) => translate('link_check.gone', status: $status),
                0 === $status => translate('link_check.unreachable'),
                default => null,
            };
        }

        return null;
    }
}
