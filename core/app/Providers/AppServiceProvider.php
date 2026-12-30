<?php

namespace XBB\Providers;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;
use Laravel\Pennant\Feature;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Sqids\Sqids;
use XBB\Models\Properties\UserStatus;
use XBB\Models\User;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Sqids::class, function () {
            return new Sqids(Feature::value('id-alphabet'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Feature::resolveScopeUsing(static fn () => 'global');
        Feature::discover('XBB\\Features', app_path('Features'));

        $this->keepDisabledUsersOut();

        Gate::define('administrate', static fn (User $user) => $user->is_admin);

        // Gates the Scramble API documentation. When the feature is public anyone
        // may read it; otherwise it is restricted to authenticated users.
        Gate::define('viewApiDocs', static fn (?User $user): bool => Feature::active('public-api-docs') || $user !== null);

        Password::defaults(function () {
            $rule = Password::min(8);

            return $this->app->isProduction()
                ? $rule->mixedCase()->symbols()->numbers()->uncompromised()
                : $rule;
        });

        if ($this->app->runningInConsole()) {
            $this->registerPublishes();
        }
    }

    /**
     * Apply the disabled status to every way in. The provider covers whatever looks
     * a user up: the login form, the open sessions, the "remember me" cookies and the
     * password resets. Passkeys and API tokens bring their user along instead.
     */
    private function keepDisabledUsersOut(): void
    {
        Auth::provider('not-disabled', static fn (Application $app, array $config) => new EloquentUserProvider($app->make('hash'), $config['model'])
            ->withQuery(static fn (Builder $query) => $query->whereNot('status', UserStatus::DISABLED)));

        Passkeys::authorizeLoginUsing(static fn (Request $request, PasskeyUser $user): bool => $user instanceof User
            && ! $user->isDisabled());

        Sanctum::authenticateAccessTokensUsing(static fn (PersonalAccessToken $token, bool $isValid): bool => $isValid
            && $token->tokenable instanceof User
            && ! $token->tokenable->isDisabled());
    }

    public function registerPublishes(): void
    {
        $group = [
            base_path('public/build/') => public_path('build'),
            base_path('public/.htaccess') => public_path('.htaccess'),
        ];

        if ($this->app->environment('local')) {
            $group[base_path('public/hot')] = public_path('hot');
        }

        $this->publishes($group, 'app');

        $this->publishes([
            base_path('public/favicon.ico') => public_path('favicon.ico'),
            base_path('public/img/') => public_path('img'),
        ], 'app-img');
    }
}
