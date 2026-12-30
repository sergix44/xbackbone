<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use XBB\Actions\Resource\StoreResource;
use XBB\Models\Resource;
use XBB\Models\User;

beforeEach(function () {
    Storage::fake();
});

dataset('files with scripts', [
    'HTML' => ['<!DOCTYPE html><html><body><script>alert(1)</script></body></html>'],
    'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'XHTML' => ['<?xml version="1.0"?><html xmlns="http://www.w3.org/1999/xhtml"><script>alert(1)</script></html>'],
]);

test('an uploaded file with scripts is sandboxed', function (string $content) {
    Queue::fake();
    $file = UploadedFile::fake()->createWithContent('upload', $content);
    $resource = app(StoreResource::class)(User::factory()->create(), $file);

    foreach ([$resource->raw_url, $resource->download_url] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Security-Policy', 'sandbox')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
})->with('files with scripts');

test('a pasted text is sandboxed whatever its type', function () {
    $resource = Resource::factory()->create(['data' => '<script>alert(1)</script>', 'mime' => 'text/html']);

    $this->get($resource->raw_url)
        ->assertOk()
        ->assertHeader('Content-Security-Policy', 'sandbox');
});

test('an SVG sent as its own thumbnail is sandboxed', function () {
    $resource = Resource::factory()->svg()->create();
    Storage::put($resource->storage_path, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    $this->get(route('thumbnail', $resource))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')
        ->assertHeader('Content-Security-Policy', 'sandbox');
});

test('media and PDFs are not sandboxed, so that the browser can play and show them', function (string $type) {
    $resource = Resource::factory()->create(['mime' => $type]);
    Storage::put($resource->storage_path, 'content');

    $this->get($resource->raw_url)
        ->assertOk()
        ->assertHeader('Content-Type', $type)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Content-Security-Policy');
})->with(['image/png', 'video/mp4', 'audio/mpeg', 'application/pdf']);
