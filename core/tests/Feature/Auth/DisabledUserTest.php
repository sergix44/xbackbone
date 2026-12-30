<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Livewire\Livewire;
use XBB\Livewire\Auth\Login;
use XBB\Models\Properties\UserStatus;
use XBB\Models\User;

test('a disabled user cannot sign in with the login form', function () {
    $user = User::factory()->disabled()->create();

    Livewire::test(Login::class)
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('authenticate')
        ->assertHasErrors('form.email');

    $this->assertGuest();
});

test('a disabled user cannot sign in with a request to the login route', function () {
    $user = User::factory()->disabled()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

    $this->assertGuest();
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
