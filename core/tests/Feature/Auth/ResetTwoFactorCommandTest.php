<?php

use XBB\Models\User;

test('it changes nothing without --apply', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->artisan('xbackbone:reset-two-factor', ['email' => $user->email])
        ->expectsOutputToContain('--apply')
        ->assertSuccessful();

    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('it turns two-factor login off with --apply', function () {
    $user = User::factory()->withTwoFactor()->create(['email' => 'bob@example.com']);

    $this->artisan('xbackbone:reset-two-factor', ['email' => 'Bob@Example.com', '--apply' => true])->assertSuccessful();

    expect($user->refresh())
        ->hasEnabledTwoFactorAuthentication()->toBeFalse()
        ->two_factor_recovery_codes->toBeNull();
    $this->assertDatabaseHas('activity_log', [
        'description' => 'user.two_factor_disabled',
        'subject_id' => $user->id,
        'causer_id' => null,
    ]);
});

test('it fails when no user has the email address', function () {
    $this->artisan('xbackbone:reset-two-factor', ['email' => 'nobody@example.com', '--apply' => true])
        ->expectsOutputToContain('nobody@example.com')
        ->assertFailed();
});
