<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use function array_filter;
use function array_map;
use function array_merge;
use function array_values;
use function html_entity_decode;
use function in_array;
use function is_array;
use function is_string;
use function preg_match_all;
use function str_contains;
use function trim;

use const ENT_QUOTES;

/** The addresses in a block's value. */
final class Addresses
{
    /** Keys of a block value that hold an address. */
    private const array KEYS = ['href', 'url', 'src'];

    /**
     * Its href, url and src (a link or image block, a plugin's rows), and the links and images of its HTML.
     *
     * @return list<string>
     */
    public static function of(mixed $value, int|string|null $key = null): array
    {
        if (is_array($value)) {
            $lists = [];

            /** @var mixed $item */
            foreach ($value as $k => $item) {
                $lists[] = self::of($item, $k);
            }

            return array_merge(...$lists);
        }

        if (! is_string($value) || '' === trim($value)) {
            return [];
        }

        if (in_array($key, self::KEYS, strict: true)) {
            return [trim($value)];
        }

        return str_contains($value, '<') ? self::inHtml($value) : [];
    }

    /**
     * The href and src of the links and images of a piece of HTML.
     *
     * @return list<string>
     */
    private static function inHtml(string $html): array
    {
        $m = [];
        preg_match_all('/<(?:a|img)\s[^>]*?\b(?:href|src)\s*=\s*"([^"]*)"/i', $html, $m);
        $urls = array_map(static fn (string $u): string => trim(html_entity_decode($u, ENT_QUOTES, encoding: 'UTF-8')), $m[1] ?? []);

        return array_values(array_filter($urls, static fn (string $u): bool => '' !== $u));
    }
}
