<?php

use Livewire\Livewire;
use XBB\Livewire\Dashboard;
use XBB\Livewire\Preview;
use XBB\Models\Resource;
use XBB\Models\User;

test('the dashboard confirms a copied link', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(Dashboard::class)
        ->dispatch('clipboard:copied', text: 'https://example.test/AbCd.mp4')
        ->assertOk();

    expect(json_encode($component->effects['xjs'] ?? []))
        ->toContain('Copied to clipboard')
        ->toContain('AbCd.mp4');
});

test('a guest on the preview page gets the same confirmation', function () {
    $resource = Resource::factory()->create(['is_private' => false]);

    $component = Livewire::test(Preview::class, ['resource' => $resource])
        ->dispatch('clipboard:copied', text: $resource->preview_ext_url)
        ->assertOk();

    expect(json_encode($component->effects['xjs'] ?? []))->toContain('Copied to clipboard');
});

test('the confirmation escapes the copied text', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(Dashboard::class)
        ->dispatch('clipboard:copied', text: '<img src=x>');

    expect($component->effects['xjs'][0]['expression'] ?? '')
        ->toContain('&lt;img src=x&gt;')
        ->not->toContain('<img src=x>');
});

test('the copy button in the desktop navbar belongs to an Alpine component', function () {
    $resource = Resource::factory()->create(['is_private' => false]);

    // Alpine ignores `@click` outside of `x-data`.
    $this->get($resource->preview_ext_url)
        ->assertOk()
        ->assertSeeInOrder(['navbar-center', 'gap-2" x-data>', '$clipboard('], false);
});
