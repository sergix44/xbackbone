<?php

use Livewire\Livewire;
use XBB\Livewire\User\Profile;
use XBB\Models\User;

test('an invalid email surfaces a validation error', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('email', 'not-an-email')
        ->call('updateProfile')
        ->assertHasErrors('email');
});

test('typing the same email with capital letters does not ask to verify it again', function () {
    $user = User::factory()->create(['email' => 'bob@example.com']);

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('email', 'Bob@Example.com')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->refresh())
        ->email->toBe('bob@example.com')
        ->hasVerifiedEmail()->toBeTrue();
});

test('a wrong current password surfaces an error keyed to the password field', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('currentPassword', 'wrong-password')
        ->set('newPassword', 'NewPassword123!')
        ->call('updateProfile')
        ->assertHasErrors('current_password');
});

test('a successful update clears the password fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('name', 'Renamed')
        ->set('email', $user->email)
        ->set('currentPassword', 'password')
        ->set('newPassword', 'NewPassword123!')
        ->call('updateProfile')
        ->assertHasNoErrors()
        ->assertSet('currentPassword', null)
        ->assertSet('newPassword', null);

    expect($user->fresh()->name)->toBe('Renamed');
});

test('a personal theme is persisted', function () {
    $user = User::factory()->create(['theme' => null]);

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('theme', 'dracula')
        ->call('updateTheme')
        ->assertHasNoErrors();

    expect($user->fresh()->theme)->toBe('dracula');
});

test('choosing the default theme stores null rather than an empty string', function () {
    $user = User::factory()->create(['theme' => 'dracula']);

    $this->actingAs($user);

    Livewire::test(Profile::class)
        ->set('theme', '')
        ->call('updateTheme')
        ->assertHasNoErrors();

    expect($user->fresh()->theme)->toBeNull();
});
