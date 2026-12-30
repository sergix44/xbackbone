<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use XBB\Livewire\Auth\ForgotPassword;
use XBB\Models\User;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response
        ->assertSeeLivewire(ForgotPassword::class)
        ->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('capital letters in an email do not matter when requesting a reset link', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'bob@example.com']);

    $this->post('/forgot-password', ['email' => 'Bob@Example.com']);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response
            ->assertSeeLivewire(\XBB\Livewire\Auth\ResetPassword::class)
            ->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'Your password has been reset.');

        $this->assertDatabaseHas('activity_log', [
            'description' => 'user.password_changed',
            'subject_id' => $user->id,
            'causer_id' => $user->id,
        ]);

        return true;
    });
});
