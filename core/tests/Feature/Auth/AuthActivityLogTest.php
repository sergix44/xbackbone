<?php

use Spatie\Activitylog\Models\Activity;
use XBB\Models\User;

test('a successful login logs auth.login', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->assertDatabaseHas('activity_log', [
        'description' => 'auth.login',
        'event' => 'auth.login',
        'causer_id' => $user->id,
    ]);
});

test('logging out logs auth.logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'));

    $this->assertDatabaseHas('activity_log', [
        'description' => 'auth.logout',
        'event' => 'auth.logout',
        'causer_id' => $user->id,
    ]);
});

test('a failed login attempt logs auth.failed without leaking the password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);

    $activity = Activity::query()->where('description', 'auth.failed')->firstOrFail();

    expect($activity->event)->toBe('auth.failed');
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->properties->get('email'))->toBe($user->email);
    expect($activity->properties->has('password'))->toBeFalse();
});

test('repeated failed logins trigger auth.lockout', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);

    $this->assertDatabaseHas('activity_log', [
        'description' => 'auth.lockout',
        'event' => 'auth.lockout',
    ]);
});
