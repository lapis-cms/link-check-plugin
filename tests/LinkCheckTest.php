<?php

declare(strict_types=1);

use Lapis\Events\DoctorChecking;
use Lapis\LinkCheck\LinkChecker;

use function Tempest\Container\get;
use function Tempest\EventBus\event;

it('is discovered by Lapis', function () {
    $this->assertPluginLoaded('link-check');
});

it('finds the links of published blocks and link settings, with where they are', function () {
    $this->linkPage();
    $this->page('draft', 'Draft', status: 'draft')->withBlocks(['body' => ['type' => 'richtext', 'value' => '<p><a href="/in-a-draft">x</a></p>']]);
    $this->globals(['footer' => ['type' => 'richtext', 'value' => '<p><a href="/missing">Gone</a></p>']]);
    $this->settings(['menu' => [['label' => 'Shop', 'url' => 'https://shop.example/']]]);

    $links = get(Lapis\LinkCheck\LinkFinder::class)->links();

    expect(array_keys($links))
        ->toEqualCanonicalizing([
            '/',
            '/missing',
            'https://ok.example/',
            'https://gone.example/x',
            'mailto:a@b.hu',
            '#top',
            '/uploads/nope.jpg',
            '/old-path',
            'https://shop.example/',
        ])
        ->and($links['/missing'])
        ->toBe([['label' => 'On every page (a global block)', 'url' => ''], ['label' => 'About us', 'url' => '/about']])
        ->and($links['https://shop.example/'])
        ->toBe([['label' => 'Main menu', 'url' => '']]);
});

it('reports what is broken: missing pages and files, gone sites; not redirects, mail or anchors', function () {
    $this->linkPage();
    $this->container->get(Lapis\Seo\Redirects::class)->add('/old-path', '/about');
    $http = $this->fakeHttp(['ok.example/*' => 'fine']);

    $report = get(LinkChecker::class)->check();

    expect($report['links'])
        ->toBe(8)
        ->and(array_column($report['broken'], 'reason', 'url'))
        ->toBe([
            '/missing' => 'No such page or file on this site.',
            'https://gone.example/x' => 'The page is gone (HTTP 404).',
            '/uploads/nope.jpg' => 'No such page or file on this site.',
        ])
        ->and($http->requested)
        ->toBe(['https://ok.example/', 'https://gone.example/x'])
        ->and(get(LinkChecker::class)->report())
        ->toBe($report);
});

it('runs from the console and tells doctor', function () {
    $doctor = function (): array {
        $event = new DoctorChecking(production: false);
        event($event);

        return array_values(array_filter($event->checks, static fn (array $c): bool => 'Links' === $c[1]))[0];
    };

    expect($doctor()[0])->toBe('info');

    $this->linkPage();
    $this->fakeHttp(['ok.example/*' => 'fine']);
    $this->console
        ->call('links:check')
        ->assertSuccess()
        ->assertContains('/missing: No such page or file on this site.')
        ->assertContains('About us (/about)')
        ->assertContains('broken: 4');

    expect($doctor())->toMatchArray([0 => 'warn'])->and($doctor()[2])->toStartWith('4 of 8 broken');
});

it('hands the report to the editor', function () {
    $this->fakeHttp();
    get(LinkChecker::class)->check();
    $this->actingAsEditor();

    expect($this->editorState('/')['plugins']['link-check']['report'])->toMatchArray(['links' => 1, 'broken' => []]); // the default menu's link home
});
