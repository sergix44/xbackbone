<?php

use Illuminate\Support\Facades\Storage;
use XBB\Models\Resource;

beforeEach(function () {
    Storage::fake();
    $this->resource = Resource::factory()->create(['extension' => 'mp4', 'mime' => 'video/mp4']);
    Storage::put($this->resource->storage_path, '0123456789');
});

test('the raw file is sent whole and says that parts can be requested', function () {
    $this->get($this->resource->raw_url)
        ->assertOk()
        ->assertHeader('Accept-Ranges', 'bytes')
        ->assertHeader('Content-Length', '10')
        ->assertStreamedContent('0123456789');
});

test('a range request gets only that part of the raw file', function (string $range, string $content, string $contentRange) {
    $this->get($this->resource->raw_url, ['Range' => $range])
        ->assertStatus(206)
        ->assertHeader('Content-Range', $contentRange)
        ->assertHeader('Content-Length', (string) strlen($content))
        ->assertStreamedContent($content);
})->with([
    'the first two bytes, as Safari asks first' => ['bytes=0-1', '01', 'bytes 0-1/10'],
    'everything, as Chrome asks first' => ['bytes=0-', '0123456789', 'bytes 0-9/10'],
    'the middle' => ['bytes=3-5', '345', 'bytes 3-5/10'],
    'the rest' => ['bytes=7-', '789', 'bytes 7-9/10'],
    'an end after the end of the file' => ['bytes=7-100', '789', 'bytes 7-9/10'],
    'the last bytes' => ['bytes=-4', '6789', 'bytes 6-9/10'],
    'more last bytes than the file has' => ['bytes=-100', '0123456789', 'bytes 0-9/10'],
]);

test('a range outside of the raw file is refused', function (string $range) {
    $this->get($this->resource->raw_url, ['Range' => $range])
        ->assertStatus(416)
        ->assertHeader('Content-Range', 'bytes */10');
})->with(['bytes=10-', 'bytes=50-60', 'bytes=-0']);

test('the raw file is sent whole when the range cannot be used', function (array $headers) {
    $this->get($this->resource->raw_url, $headers)
        ->assertOk()
        ->assertHeaderMissing('Content-Range')
        ->assertStreamedContent('0123456789');
})->with([
    'no numbers' => [['Range' => 'bytes=-']],
    'the end before the start' => [['Range' => 'bytes=5-3']],
    'another unit' => [['Range' => 'items=0-1']],
    'several ranges' => [['Range' => 'bytes=0-1,4-5']],
    'only if the file is still the same' => [['Range' => 'bytes=0-1', 'If-Range' => '"etag"']],
]);

test('an empty raw file has no parts and is always sent whole', function () {
    Storage::put($this->resource->storage_path, '');

    $this->get($this->resource->raw_url, ['Range' => 'bytes=0-'])
        ->assertOk()
        ->assertStreamedContent('');
});
