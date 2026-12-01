<?php

declare(strict_types=1);

namespace Lapis\LinkCheck;

use Lapis\Content\PageRepository;
use Lapis\Database\Db;

use function array_map;
use function array_values;
use function json_decode;
use function preg_match;
use function Tempest\Intl\translate;

/**
 * Where the links editors put on the site are: the published blocks of
 * published pages, global blocks, and the link settings.
 *
 * @phpstan-type Place array{label: string, url: string}
 */
final readonly class LinkFinder
{
    /** The blocks, the pages they are on, and the link settings. */
    public function __construct(
        private Db $db,
        private PageRepository $pages,
        private SettingLinks $settings,
    ) {}

    /**
     * Each address with the places it is in, each place once.
     *
     * @return array<array-key, list<Place>> address => places (PHP makes a numeric address an int key)
     */
    public function links(): array
    {
        /** @var array<string, array<string, Place>> $links address => place key => place */
        $links = [];

        /** @var list<array{scope: string, value: string}> $rows */
        $rows = $this->db->all('SELECT scope, value FROM blocks WHERE value IS NOT NULL ORDER BY scope, name');

        foreach ($rows as $row) {
            $place = $this->place($row['scope']);

            if (null === $place) {
                continue;
            }

            foreach (Addresses::of(json_decode($row['value'], associative: true)) as $url) {
                $links[$url]["{$place['label']}\n{$place['url']}"] = $place;
            }
        }

        foreach ($this->settings->all() as [$url, $place]) {
            $links[$url]["{$place['label']}\n{$place['url']}"] = $place;
        }

        return array_map(array_values(...), $links);
    }

    /**
     * Where a block's scope is: a published page, or every page; null for anything else.
     *
     * @return ?Place
     */
    private function place(string $scope): ?array
    {
        if ('global' === $scope) {
            return ['label' => translate('link_check.every_page'), 'url' => ''];
        }

        $m = [];
        $matched = preg_match('/^page:(\d+)$/', $scope, $m);
        $page = 1 === $matched ? $this->pages->find((int) ($m[1] ?? 0)) : null;

        $published = null !== $page && $page->isPublished();

        return $published ? ['label' => $page->title, 'url' => $page->url()] : null;
    }
}
