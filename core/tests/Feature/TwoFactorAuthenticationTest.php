<?php

use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Fortify;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use PragmaRX\Google2FA\Google2FA;
use XBB\Livewire\User\Profile;
use XBB\Livewire\User\TwoFactorAuthentication;
use XBB\Models\User;

/**
 * Open the page and return a function that calls one of its actions the way a browser
 * does. `Livewire::test()` skips the middleware this has to go through.
 *
 * @return Closure(string): TestResponse
 */
function openTwoFactorPage(): Closure
{
    $page = test()->get(route('user.profile.two-factor'))->assertOk()->getContent();

    preg_match_all('/wire:snapshot="([^"]+)"/', $page, $matches);
    $snapshot = collect($matches[1])
        ->map(fn (string $snapshot) => html_entity_decode($snapshot, ENT_QUOTES))
        ->sole(fn (string $snapshot) => json_decode($snapshot, true)['memo']['name'] === 'user.two-factor-authentication');

    return function (string $action) use ($snapshot) {
        // Every browser request starts clean; in a test they all share one process.
        Livewire::flushState();

        return test()->postJson(EndpointResolver::updatePath(), ['components' => [[
            'snapshot' => $snapshot,
            'updates' => [],
            'calls' => [['path' => '', 'method' => $action, 'params' => []]],
        ]]], ['X-Livewire' => 'true', 'Accept' => '*/*']);
    };
}

test('the page asks to confirm the password first', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('user.profile.two-factor'))
        ->assertRedirect(route('password.confirm'));

    $this->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect(route('user.profile.two-factor'));

    $this->get(route('user.profile.two-factor'))
        ->assertOk()
        ->assertSeeLivewire(TwoFactorAuthentication::class);
});

test('an action on the page is refused once the password confirmation expires', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user)->session(['auth.password_confirmed_at' => now()->unix()]);
    $call = openTwoFactorPage();

    $call('regenerateRecoveryCodes')->assertOk();

    $this->travel(config('auth.password_timeout') + 1)->seconds();

    $call('turnOff')->assertRedirect(route('password.confirm'));
    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('the browser cannot open the two-factor tab from another profile tab', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create());

    Livewire::test(Profile::class, ['tab' => 'tokens'])->set('tab', 'two-factor');
})->throws(CannotUpdateLockedPropertyException::class);

test('two-factor login turns on after a valid code', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $page = Livewire::test(TwoFactorAuthentication::class)->call('startSetup');

    $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
    $page->assertSee($secret)->assertSeeHtml('<svg');
    expect($user->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $page->set('code', 'wrong')->call('confirmSetup')->assertHasErrors('code');
    expect($user->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $page->set('code', (new Google2FA)->getCurrentOtp($secret))->call('confirmSetup')
        ->assertHasNoErrors()
        ->assertSee($user->recoveryCodes()[0])
        ->assertDontSee($secret);
    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->assertDatabaseHas('activity_log', ['description' => 'user.two_factor_enabled', 'causer_id' => $user->id]);
});

test('cancelling the setup removes the key without logging that it was turned off', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(TwoFactorAuthentication::class)->call('startSetup')->call('cancelSetup');

    expect($user->refresh()->two_factor_secret)->toBeNull();
    $this->assertDatabaseMissing('activity_log', ['description' => 'user.two_factor_disabled']);
});

test('a user can turn two-factor login off', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user);

    Livewire::test(TwoFactorAuthentication::class)->call('turnOff');

    expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();
    $this->assertDatabaseHas('activity_log', ['description' => 'user.two_factor_disabled', 'causer_id' => $user->id]);
});

test('recovery codes stay hidden until the user asks for them', function () {
    $user = User::factory()->withTwoFactor()->create();
    $this->actingAs($user);

    Livewire::test(TwoFactorAuthentication::class)
        ->assertDontSee($user->recoveryCodes()[0])
        ->toggle('showRecoveryCodes')
        ->assertSee($user->recoveryCodes()[0]);
});

test('new recovery codes replace the old ones', function () {
    $user = User::factory()->withTwoFactor()->create();
    $oldCode = $user->recoveryCodes()[0];
    $this->actingAs($user);

    Livewire::test(TwoFactorAuthentication::class)
        ->call('regenerateRecoveryCodes')
        ->assertDontSee($oldCode)
        ->assertSee($user->recoveryCodes()[0]);

    expect($user->refresh()->recoveryCodes())->not->toContain($oldCode);
    $this->assertDatabaseHas('activity_log', ['description' => 'user.recovery_codes_generated', 'causer_id' => $user->id]);
});

test('copying the recovery codes does not repeat them in the message', function () {
    $this->actingAs(User::factory()->withTwoFactor()->create());

    $page = Livewire::test(TwoFactorAuthentication::class)->dispatch('clipboard:copied', text: 'secret-code');

    expect(json_encode($page->effects['xjs']))
        ->toContain('Recovery codes copied')
        ->not->toContain('secret-code');
});
