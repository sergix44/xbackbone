<?php

namespace XBB\Providers;

use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;
use XBB\Actions\Fortify\CreateNewUser;
use XBB\Actions\Fortify\ResetUserPassword;
use XBB\Actions\Fortify\UpdateUserPassword;
use XBB\Actions\Fortify\UpdateUserProfileInformation;
use XBB\Livewire\Auth\ConfirmPassword;
use XBB\Livewire\Auth\ForgotPassword;
use XBB\Livewire\Auth\Login;
use XBB\Livewire\Auth\Register;
use XBB\Livewire\Auth\ResetPassword;
use XBB\Livewire\Auth\TwoFactorChallenge;
use XBB\Livewire\Auth\VerifyEmail;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', static function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        Fortify::loginView(static function () {
            return app()->call(Login::class);
        });

        Fortify::registerView(static function () {
            return app()->call(Register::class);
        });

        Fortify::requestPasswordResetLinkView(static function () {
            return app()->call(ForgotPassword::class);
        });

        Fortify::resetPasswordView(static function () {
            return app()->call(ResetPassword::class);
        });

        Fortify::verifyEmailView(static function () {
            return app()->call(VerifyEmail::class);
        });

        Fortify::confirmPasswordView(static function () {
            return app()->call(ConfirmPassword::class);
        });

        Fortify::twoFactorChallengeView(static function () {
            return app()->call(TwoFactorChallenge::class);
        });

        // Livewire only runs the middleware of a page when it loads. This one also has to
        // run before each action, or they would outlive the password confirmation.
        Livewire::addPersistentMiddleware([RequirePassword::class]);
    }
}
