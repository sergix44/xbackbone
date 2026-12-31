<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use XBB\Models\Properties\ResourceType;
use XBB\Models\Resource;
use XBB\Models\User;

beforeEach(function () {
    Storage::fake();
});

test('upload a file', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('api.v1.upload'), [
            'file' => UploadedFile::fake()->image('screen.jpg'),
        ])
        ->assertCreated()
        ->assertJsonStructure([
            'data' => [
                'id',
                'user_id',
                'type',
                'filename',
                'mime',
                'size',
                'is_private',
                'extension',
                'view_count',
                'download_count',
                'preview_url',
                'preview_ext_url',
                'deletion_url',
                'published_at',
                'expires_at',
            ],
        ]);
});

test('upload a file string', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('api.v1.upload'), [
            'data' => 'ij j ewojfeiojwio eoje jwefjiwe jf ',
        ])
        ->assertCreated()
        ->assertJsonStructure([
            'data' => [
                'id',
                'user_id',
                'type',
                'filename',
                'mime',
                'size',
                'is_private',
                'extension',
                'view_count',
                'download_count',
                'preview_url',
                'preview_ext_url',
                'deletion_url',
                'published_at',
                'expires_at',
            ],
        ]);
});

test('stores text as a paste that visitors can read', function (string $text) {
    $response = $this->actingAs(User::factory()->create())
        ->postJson(route('api.v1.upload'), ['data' => $text, 'name' => 'patch.diff'])
        ->assertCreated()
        ->assertJsonPath('data.type', 'TEXT')
        ->assertJsonPath('data.mime', 'text/plain');

    $this->get($response->json('data.preview_ext_url'))->assertOk()->assertSee($text);
})->with([
    'plain text' => 'some notes',
    'text that starts like a url' => 'http is a protocol',
    'text that starts with a url' => "https://example.com is down\nplease check",
]);

test('the migration corrects the pastes that were stored as files', function () {
    $paste = Resource::factory()->create(['type' => ResourceType::FILE, 'mime' => 'text/markdown']);
    $archive = Resource::factory()->create(['type' => ResourceType::FILE, 'mime' => 'application/zip']);

    (require database_path('migrations/2026_12_31_120000_set_text_type_on_pastes_in_resources_table.php'))->up();

    expect($paste->fresh()->type)->toBe(ResourceType::TEXT)
        ->and($archive->fresh()->type)->toBe(ResourceType::FILE);
});

test('shortens a url into a link resource', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->postJson(route('api.v1.upload'), [
            'data' => 'https://example.com/some/very/long/path',
        ])
        ->assertCreated();

    expect($response->json('data.type'))->toBe('LINK');
    expect($response->json('data.deletion_url'))->toContain('signature=');
});

test('fails when the token cannot upload', function () {
    $token = User::factory()->create()->createToken('test', ['resource:delete'])->plainTextToken;

    $this->withToken($token)
        ->postJson(route('api.v1.upload'), ['data' => 'some notes'])
        ->assertForbidden();

    expect(Resource::query()->count())->toBe(0);
});

test('fails when not authenticated', function () {
    $this->postJson(route('api.v1.upload'), [
        'file' => UploadedFile::fake()->image('screen.jpg'),
    ])
        ->assertUnauthorized();
});

test('fails file is not specified', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('api.v1.upload'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file']);
});
