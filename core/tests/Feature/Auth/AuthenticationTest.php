<?php

use XBB\Livewire\Auth\Login;
use XBB\Livewire\Dashboard;
use XBB\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response
        ->assertOk()
        ->assertSeeLivewire(Login::class);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('users can authenticate when their email has capital letters', function () {
    $user = User::factory()->create(['email' => 'Bob@Example.com']);

    $this->post(route('login.store'), ['email' => 'Bob@Example.com', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

test('users stay signed in only when they ask to be remembered', function (array $input, bool $remembered) {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', ...$input]);

    $cookie = $response->getCookie(auth()->guard()->getRecallerName());
    expect($cookie !== null)->toBe($remembered);
})->with([
    'checked' => [['remember' => '1'], true],
    'unchecked' => [[], false],
]);

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->from(route('login'))
        ->followingRedirects()
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSee(__('auth.failed'))
        ->assertSee($user->email);

    $this->assertGuest();
});

test('navigation menu can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSeeLivewire(Dashboard::class);
});

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'));

    $this->assertGuest();
});
