<?php

declare(strict_types=1);

use Lapis\LinkCheck\LinkChecker;
use Lapis\Mcp\McpContext;

use function Tempest\Container\get;

it('lists link check MCP tools respecting role abilities and read-only mode', function () {
    $adminCtx = new McpContext(transport: 'http', readOnly: false, role: 'admin');
    $adminRoCtx = new McpContext(transport: 'http', readOnly: true, role: 'admin');
    $editorCtx = new McpContext(transport: 'http', readOnly: false, role: 'editor');

    $adminTools = array_column($this->mcpRpc(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], $adminCtx)['result']['tools'], 'name');
    $adminRoTools = array_column($this->mcpRpc(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'], $adminRoCtx)['result']['tools'], 'name');
    $editorTools = array_column($this->mcpRpc(['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/list'], $editorCtx)['result']['tools'], 'name');

    expect($adminTools)
        ->toContain('link_check_report', 'link_check_run')
        ->and($adminRoTools)
        ->toContain('link_check_report')
        ->not->toContain('link_check_run')->and($editorTools)->toContain('link_check_report')
        ->not->toContain('link_check_run');
});

it('returns a placeholder before the first check and the saved report afterwards via link_check_report', function () {
    $editorCtx = new McpContext(transport: 'http', readOnly: true, role: 'editor');

    $before = $this->mcpRpc([
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => 'link_check_report', 'arguments' => []],
    ], $editorCtx);

    expect($before['result']['isError'])
        ->toBeFalse()
        ->and($before['result']['structuredContent'])
        ->toBe([
            'checked_at' => null,
            'links' => 0,
            'broken' => [],
            'note' => 'No link check has been run yet.',
        ]);

    $this->linkPage();
    $this->fakeHttp(['ok.example/*' => 'fine']);
    $saved = get(LinkChecker::class)->check();

    $after = $this->mcpRpc([
        'jsonrpc' => '2.0',
        'id' => 2,
        'method' => 'tools/call',
        'params' => ['name' => 'link_check_report', 'arguments' => []],
    ], $editorCtx);

    expect($after['result']['isError'])
        ->toBeFalse()
        ->and($after['result']['structuredContent'])
        ->toBe($saved);
});

it('runs a link check via link_check_run for admins and denies editors and read-only contexts', function () {
    $this->linkPage();
    $this->fakeHttp(['ok.example/*' => 'fine']);

    $editorCtx = new McpContext(transport: 'http', readOnly: false, role: 'editor');
    $roAdminCtx = new McpContext(transport: 'http', readOnly: true, role: 'admin');
    $adminCtx = new McpContext(transport: 'http', readOnly: false, role: 'admin');

    $editorDenied = $this->mcpRpc([
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/call',
        'params' => ['name' => 'link_check_run', 'arguments' => []],
    ], $editorCtx);

    expect($editorDenied['result']['isError'])
        ->toBeTrue()
        ->and($editorDenied['result']['content'][0]['text'])
        ->toContain('administrator');

    $roDenied = $this->mcpRpc([
        'jsonrpc' => '2.0',
        'id' => 2,
        'method' => 'tools/call',
        'params' => ['name' => 'link_check_run', 'arguments' => []],
    ], $roAdminCtx);

    expect($roDenied['result']['isError'])
        ->toBeTrue()
        ->and($roDenied['result']['content'][0]['text'])
        ->toContain('read-only');

    expect(get(LinkChecker::class)->report())->toBeNull();

    $ran = $this->mcpRpc([
        'jsonrpc' => '2.0',
        'id' => 3,
        'method' => 'tools/call',
        'params' => ['name' => 'link_check_run', 'arguments' => []],
    ], $adminCtx);

    $report = $ran['result']['structuredContent'];

    expect($ran['result']['isError'])
        ->toBeFalse()
        ->and($report['links'])
        ->toBe(8)
        ->and(array_column($report['broken'], 'reason', 'url'))
        ->toHaveKeys(['/missing', 'https://gone.example/x', '/uploads/nope.jpg', '/old-path'])
        ->and(get(LinkChecker::class)->report())
        ->toBe($report);
});
