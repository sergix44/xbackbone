<?php

use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use XBB\Livewire\Auth\TwoFactorChallenge;
use XBB\Models\User;

function currentTwoFactorCode(User $user): string
{
    return (new Google2FA)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
}

test('a user with two-factor login is asked for a code before being signed in', function () {
    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
    $this->get(route('two-factor.login'))->assertOk()->assertSeeLivewire(TwoFactorChallenge::class);
});

test('a user who did not finish the setup is not asked for a code', function () {
    $user = User::factory()->withTwoFactor()->create(['two_factor_confirmed_at' => null]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('the code page sends visitors who did not enter a password to the login page', function () {
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));
});

test('a valid code signs the user in', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->post(route('two-factor.login.store'), ['code' => currentTwoFactorCode($user)])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('a wrong code is refused and logged', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->followingRedirects()
        ->post(route('two-factor.login.store'), ['code' => 'wrong'])
        ->assertSee('The provided two factor authentication code was invalid.');

    $this->assertGuest();
    $this->assertDatabaseHas('activity_log', ['description' => 'auth.two_factor_failed', 'causer_id' => $user->id]);
});

test('a recovery code signs the user in only once', function () {
    $user = User::factory()->withTwoFactor()->create();
    $code = $user->recoveryCodes()[0];
    $signIn = function () use ($user, $code) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        return $this->post(route('two-factor.login.store'), ['recovery_code' => $code]);
    };

    $signIn()->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('activity_log', ['description' => 'auth.recovery_code_used', 'causer_id' => $user->id]);

    $this->post(route('logout'));

    $signIn()->assertSessionHasErrors('recovery_code');
    $this->assertGuest();
});

test('codes cannot be guessed without limit', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('two-factor.login.store'), ['code' => 'wrong'])->assertRedirect();
    }

    $this->post(route('two-factor.login.store'), ['code' => currentTwoFactorCode($user)])->assertTooManyRequests();
    $this->assertGuest();
});
