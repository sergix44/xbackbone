<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use XBB\Actions\Resource\DeleteResource;
use XBB\Actions\Resource\StoreResource;
use XBB\Actions\Resource\UpdatePasteContent;
use XBB\Livewire\Dashboard;
use XBB\Livewire\Preview;
use XBB\Models\Resource;
use XBB\Models\User;

beforeEach(function () {
    Storage::fake();
    Queue::fake(); // isolate preview generation
});

function pasteOf(User $user, string $content = "old text\n", string $name = 'notes.md'): Resource
{
    return app(StoreResource::class)($user, data: $content, name: $name, mime: 'text/plain')->fresh();
}

test('the owner can edit a paste and its links keep working', function () {
    $user = User::factory()->create();
    $paste = pasteOf($user);
    $urls = [$paste->preview_ext_url, $paste->raw_url, $paste->download_url];

    $this->actingAs($user);

    Livewire::withQueryParams(['edit' => 1])
        ->test(Preview::class, ['resource' => $paste])
        ->assertSet('editing', true)
        ->call('savePaste', "  new text\n")
        ->assertHasNoErrors()
        ->assertRedirect($paste->preview_ext_url);

    $paste->refresh();

    expect($paste->data)->toBe("  new text\n")
        ->and($paste->size)->toBe(strlen("  new text\n"))
        ->and($paste->fingerprint)->toBe(sha1("  new text\n"))
        ->and($paste->filename)->toBe('notes.md')
        ->and([$paste->preview_ext_url, $paste->raw_url, $paste->download_url])->toBe($urls);

    expect($this->get($paste->raw_url)->assertOk()->getContent())->toBe("  new text\n");

    $this->assertDatabaseHas('activity_log', [
        'event' => 'resource.edited',
        'subject_id' => $paste->id,
        'causer_id' => $user->id,
    ]);
});

test('a paste created through the API can be edited', function () {
    $user = User::factory()->create();
    $paste = app(StoreResource::class)($user, data: 'from the API')->fresh();

    $this->actingAs($user);

    Livewire::test(Preview::class, ['resource' => $paste])
        ->call('savePaste', 'edited')
        ->assertHasNoErrors();

    expect($paste->fresh()->data)->toBe('edited');
});

test('nobody but the owner can edit a paste', function (?User $visitor) {
    $paste = pasteOf(User::factory()->create());

    if ($visitor) {
        $this->actingAs($visitor);
    }

    Livewire::withQueryParams(['edit' => 1])
        ->test(Preview::class, ['resource' => $paste])
        ->assertSet('editing', false)
        ->call('savePaste', 'defaced')
        ->assertForbidden();

    expect($paste->fresh()->data)->toBe("old text\n");
})->with([
    'guest' => null,
    'another user' => fn () => User::factory()->create(),
    'an admin' => fn () => User::factory()->create(['is_admin' => true]),
]);

test('files and links cannot be edited', function (Resource $resource) {
    $user = $resource->user;
    Storage::put($resource->storage_path, 'file');

    $this->actingAs($user);

    Livewire::withQueryParams(['edit' => 1])
        ->test(Preview::class, ['resource' => $resource])
        ->assertSet('editing', false)
        ->call('savePaste', 'https://example.org')
        ->assertForbidden();

    expect(fn () => app(UpdatePasteContent::class)($resource, 'x'))->toThrow(InvalidArgumentException::class);
})->with([
    'file' => fn () => Resource::factory()->text()->create(),
    'link' => fn () => Resource::factory()->link()->create(),
]);

test('the edit button is only offered on the pastes of the owner', function () {
    $user = User::factory()->create();
    $paste = pasteOf($user);
    $file = Resource::factory()->for($user)->create();
    $editUrl = fn (Resource $resource) => e(route('preview', ['resource' => $resource->code, 'edit' => 1]));

    $this->get($paste->preview_url)->assertOk()->assertDontSee($editUrl($paste), false);

    $this->actingAs($user);
    $this->get($paste->preview_url)->assertOk()->assertSee($editUrl($paste), false);

    Livewire::test(Dashboard::class)
        ->assertSeeHtml($editUrl($paste))
        ->assertDontSeeHtml($editUrl($file));
});

test('opening the editor is not counted as a view', function () {
    $user = User::factory()->create();
    $paste = pasteOf($user);

    $this->actingAs($user)->get(route('preview', ['resource' => $paste->code, 'edit' => 1]))
        ->assertOk()
        ->assertSee('savePaste', false);

    expect($paste->fresh()->views)->toBe(0);
});

test('a paste cannot be emptied', function () {
    $user = User::factory()->create();
    $paste = pasteOf($user);

    $this->actingAs($user);

    Livewire::test(Preview::class, ['resource' => $paste])
        ->call('savePaste', '')
        ->assertHasErrors(['content']);

    expect($paste->fresh()->data)->toBe("old text\n");
});

test('saving unchanged text does nothing', function () {
    $user = User::factory()->create();
    $paste = pasteOf($user);

    app(UpdatePasteContent::class)($paste, "old text\n", $user);

    $this->assertDatabaseMissing('activity_log', ['event' => 'resource.edited']);
});

test('an edit may not push the owner over quota, but may always shrink the paste', function () {
    $user = User::factory()->create(['quota' => 20]);
    $paste = pasteOf($user, str_repeat('a', 15));

    $this->actingAs($user);

    Livewire::test(Preview::class, ['resource' => $paste])
        ->call('savePaste', str_repeat('b', 21))
        ->assertNoRedirect();
    expect($paste->fresh()->data)->toBe(str_repeat('a', 15));

    // The old text no longer counts: 20 bytes replace 15 bytes.
    app(UpdatePasteContent::class)($paste, str_repeat('b', 20), $user);
    expect($user->storageUsed())->toBe(20);

    $user->update(['quota' => 5]);
    app(UpdatePasteContent::class)($paste->fresh(), str_repeat('c', 10), $user);
    expect($paste->fresh()->size)->toBe(10);
});

test('editing leaves a duplicate and its stored file alone', function () {
    $user = User::factory()->create();
    $file = app(StoreResource::class)($user, UploadedFile::fake()->createWithContent('same.txt', "old text\n"));
    $paste = pasteOf($user);

    app(UpdatePasteContent::class)($paste, 'new text', $user);

    Storage::assertExists($file->storage_path);
    expect($file->fresh()->fingerprint)->toBe(sha1("old text\n"));
});

test('editing removes a stored file that only the paste still referred to', function () {
    $user = User::factory()->create();
    $file = app(StoreResource::class)($user, UploadedFile::fake()->createWithContent('same.txt', "old text\n"));
    $paste = pasteOf($user);

    app(DeleteResource::class)($file, $user);
    Storage::assertExists(sha1("old text\n"));

    app(UpdatePasteContent::class)($paste, 'new text', $user);
    Storage::assertMissing(sha1("old text\n"));
});
