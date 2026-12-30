<?php

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\RequestInterface;
use XBB\Actions\Resource\DeleteResource;
use XBB\Actions\Resource\StoreResource;
use XBB\Installer\Support\StorageConfig;
use XBB\Installer\Support\StorageDriver;
use XBB\Models\User;

/**
 * Answers the AWS client like S3 does, keeping the objects in memory. Without a type
 * S3 stores an object as "binary/octet-stream".
 *
 * @param  ArrayObject<string, array{body: string, type: string}>  $objects
 */
function fakeS3(ArrayObject $objects): Closure
{
    return function (RequestInterface $request) use ($objects): PromiseInterface {
        $key = $request->getUri()->getPath();

        if ($request->getMethod() === 'PUT') {
            $objects[$key] = [
                'body' => (string) $request->getBody(),
                'type' => $request->getHeaderLine('Content-Type') ?: 'binary/octet-stream',
            ];

            return Create::promiseFor(new Response);
        }

        if ($request->getMethod() === 'DELETE') {
            unset($objects[$key]);

            return Create::promiseFor(new Response(204));
        }

        // Listing the objects of a directory: there are none, as every object is in the root.
        if ($key === '/') {
            return Create::promiseFor(new Response(200, [], '<ListBucketResult/>'));
        }

        if (! isset($objects[$key])) {
            return Create::rejectionFor([
                'exception' => new RuntimeException('Not Found'),
                'response' => new Response(404),
            ]);
        }

        ['body' => $body, 'type' => $type] = $objects[$key];

        return Create::promiseFor(new Response(200, [
            'Content-Type' => $type,
            'Content-Length' => (string) strlen($body),
        ], $request->getMethod() === 'HEAD' ? '' : $body));
    };
}

beforeEach(function () {
    $this->objects = new ArrayObject;

    // The values that the installer leaves in the env file, where an unused endpoint is empty.
    config([
        'filesystems.default' => 's3',
        'filesystems.disks.s3' => [
            ...config('filesystems.disks.s3'),
            'key' => 'key',
            'secret' => 'secret',
            'region' => 'eu-north-1',
            'bucket' => 'uploads',
            'endpoint' => '',
            'throw' => true,
            'http_handler' => fakeS3($this->objects),
        ],
    ]);
    Storage::forgetDisk('s3');
});

test('an upload stored on S3 is served with its own type', function () {
    $file = UploadedFile::fake()->image('screen.png', 40, 30);
    $content = $file->getContent();

    $resource = app(StoreResource::class)(User::factory()->create(), $file)->refresh();

    $this->get($resource->raw_url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertStreamedContent($content);
    $this->get($resource->raw_url, ['Range' => 'bytes=0-3'])
        ->assertStatus(206)
        ->assertStreamedContent(substr($content, 0, 4));
    $this->get($resource->download_url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
    $this->get(route('thumbnail', $resource))->assertOk();
});

test('deleting an upload removes it from S3', function () {
    $user = User::factory()->create();
    $resource = app(StoreResource::class)($user, UploadedFile::fake()->image('screen.png', 40, 30));
    expect($this->objects)->not->toBeEmpty();

    app(DeleteResource::class)($resource->refresh(), $user);

    expect($this->objects)->toBeEmpty();
});

test('every storage offered by the installer has its driver installed', function (StorageDriver $driver) {
    $disk = Storage::build(StorageConfig::disk([
        'driver' => $driver->value,
        'host' => 'storage.test',
        'username' => 'user',
        'region' => 'eu-north-1',
        'bucket' => 'uploads',
        'root' => sys_get_temp_dir(),
    ]));

    expect($disk->getAdapter())->not->toBeNull();
})->with(StorageDriver::cases());
