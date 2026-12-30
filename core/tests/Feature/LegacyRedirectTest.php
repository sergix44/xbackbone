<?php

use Illuminate\Http\Request;
use XBB\Models\Resource;

it('redirects a legacy two-segment URL to the current preview URL', function () {
    $resource = Resource::factory()->create(['legacy_code' => 'oldcode']);

    $this->get('/someuser/oldcode')
        ->assertRedirect(route('preview', ['resource' => $resource->code]))
        ->assertStatus(301);
});

it('ignores the legacy extension and matches on the bare code', function () {
    $resource = Resource::factory()->create(['legacy_code' => 'oldcode']);

    $this->get('/someuser/oldcode.png')
        ->assertRedirect(route('preview', ['resource' => $resource->code]))
        ->assertStatus(301);
});

it('redirects a legacy link to the file itself', function (string $link, string $target) {
    $resource = Resource::factory()->create(['legacy_code' => 'my file']);

    $this->get($link)
        ->assertRedirect(url(str_replace('{code}', $resource->code, $target)))
        ->assertStatus(301);
})->with([
    ['/someuser/my%20file/raw', '/raw/{code}'],
    ['/someuser/my%20file/raw.png', '/raw/{code}.png'],
    ['/someuser/my%20file/download', '/download/{code}'],
]);

it('returns 404 for links that are not legacy ones', function (string $link) {
    Resource::factory()->create(['legacy_code' => 'oldcode']);

    $this->get($link)->assertNotFound();
})->with([
    'unknown code' => '/someuser/missing',
    'unknown code, direct link' => '/someuser/missing/raw.png',
    'delete link' => '/someuser/oldcode/delete/token',
    'other third segment' => '/someuser/oldcode/rawish',
]);

it('does not shadow the Scramble API docs route', function () {
    $route = app('router')->getRoutes()->match(Request::create('/docs/api', 'GET'));

    expect($route->getName())->toBe('scramble.docs.ui');
});

it('does not capture API routes as legacy links', function () {
    $this->getJson('/api/v1/this-endpoint-does-not-exist')->assertNotFound();
});
