<?php

namespace XBB\Listeners;

use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use XBB\Models\User;

/**
 * Changes to the setting are attributed to whoever is signed in (the default causer),
 * because an admin can turn it off for someone else. The sign-in events happen before
 * anyone is signed in, so they name the user.
 */
class LogTwoFactorActivity
{
    public function handleConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->logSettingChange($this->toUser($event->user), 'user.two_factor_enabled');
    }

    public function handleDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $user = $this->toUser($event->user);

        // Also dispatched when a setup is cancelled before it was ever on.
        if (isset($user?->getPrevious()['two_factor_confirmed_at'])) {
            $this->logSettingChange($user, 'user.two_factor_disabled');
        }
    }

    public function handleRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        $this->logSettingChange($this->toUser($event->user), 'user.recovery_codes_generated');
    }

    public function handleFailed(TwoFactorAuthenticationFailed $event): void
    {
        $this->logSignIn($this->toUser($event->user), 'auth.two_factor_failed');
    }

    public function handleRecoveryCodeReplaced(RecoveryCodeReplaced $event): void
    {
        $this->logSignIn($this->toUser($event->user), 'auth.recovery_code_used');
    }

    private function logSettingChange(?User $user, string $name): void
    {
        if ($user !== null) {
            activity()->performedOn($user)->event($name)->log($name);
        }
    }

    private function logSignIn(?User $user, string $name): void
    {
        activity()->causedBy($user)->event($name)->log($name);
    }

    /**
     * Fortify documents `$event->user` as `App\Models\User`, which this app does not have.
     */
    private function toUser(mixed $user): ?User
    {
        return $user instanceof User ? $user : null;
    }
}
