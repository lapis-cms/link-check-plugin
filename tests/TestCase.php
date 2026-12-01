<?php

declare(strict_types=1);

namespace Lapis\LinkCheck\Tests;

use Lapis\Testing\LapisTestCase;

/** The tests run on a small site (tests/site, the starter site) with this plugin installed. */
abstract class TestCase extends LapisTestCase
{
    /** The small site the tests run on. */
    protected ?string $siteRoot = __DIR__ . '/site';

    /** A published page, /about, with every kind of link: working, missing, external, mail, anchor, an image, a redirected one. */
    protected function linkPage(): void
    {
        $this->page('about', 'About us')->withBlocks([
            'body' => [
                'type' => 'richtext',
                'value' =>
                    '<p><a href="/">Home</a> <a href="/missing">Gone</a> <a href="https://ok.example/">Fine</a> '
                        . '<a href="https://gone.example/x">Gone too</a> <a href="mailto:a@b.hu">Mail</a> <a href="#top">Top</a> <img src="/uploads/nope.jpg" alt=""></p>',
            ],
            'cta' => ['type' => 'link', 'value' => ['href' => '/old-path', 'label' => 'Old', 'newTab' => false]],
        ]);
    }
}
