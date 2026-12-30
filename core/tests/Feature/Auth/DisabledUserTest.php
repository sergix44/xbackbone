<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use XBB\Models\Properties\UserStatus;
use XBB\Models\User;

test('a disabled user cannot sign in with the login form', function () {
    $user = User::factory()->disabled()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a disabled user is not asked for a two-factor code', function () {
    $user = User::factory()->disabled()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email')
        ->assertSessionMissing('login.id');
});

test('a passkey only signs in a user who is not disabled', function (UserStatus $status, bool $allowed) {
    $passkey = (new Passkey)->setRelation('user', User::factory()->create(['status' => $status]));

    expect(Passkeys::allowsLogin(request(), $passkey))->toBe($allowed);
})->with([
    'enabled' => [UserStatus::ENABLED, true],
    'disabled' => [UserStatus::DISABLED, false],
]);

test('an open session ends when its user is disabled', function () {
    $user = User::factory()->create();
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
    $this->get(route('dashboard'))->assertOk();

    $user->forceFill(['status' => UserStatus::DISABLED])->save();
    auth()->forgetGuards();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('an API token stops working when its user is disabled', function () {
    Storage::fake();
    $user = User::factory()->create();
    $token = $user->createToken('test', ['resource:upload'])->plainTextToken;
    $upload = fn () => $this->withToken($token)
        ->postJson(route('api.v1.upload'), ['file' => UploadedFile::fake()->create('notes.txt', 1)]);
    $upload()->assertCreated();

    $user->forceFill(['status' => UserStatus::DISABLED])->save();
    auth()->forgetGuards();

    $upload()->assertUnauthorized();
});

test('a disabled user is not sent a password reset link', function () {
    Notification::fake();
    $user = User::factory()->disabled()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertNothingSent();
});
