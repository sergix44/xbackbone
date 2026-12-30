<?php

namespace XBB\Livewire\User;

use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\On;
use Livewire\Component;
use Mary\Traits\Toast;
use XBB\Livewire\Concerns\ConfirmsClipboardCopy;
use XBB\Models\User;

/**
 * Only render this on a route with the `password.confirm` middleware: it shows the
 * secret key and the recovery codes, and can turn two-factor login off.
 */
class TwoFactorAuthentication extends Component
{
    use Toast;

    public string $code = '';

    public bool $showRecoveryCodes = false;

    /**
     * Create the secret key. Two-factor login stays off until a code confirms that
     * the authenticator app is set up.
     */
    public function startSetup(EnableTwoFactorAuthentication $enable): void
    {
        $enable(auth()->user());
    }

    public function confirmSetup(ConfirmTwoFactorAuthentication $confirm): void
    {
        $this->resetValidation();

        $confirm(auth()->user(), $this->code);

        $this->reset('code');
        $this->showRecoveryCodes = true;

        $this->success(__('Two-factor login is on. Save your recovery codes now.'));
    }

    public function cancelSetup(DisableTwoFactorAuthentication $disable): void
    {
        $disable(auth()->user());

        $this->reset('code');
        $this->resetValidation();
    }

    public function turnOff(DisableTwoFactorAuthentication $disable): void
    {
        $disable(auth()->user());

        $this->reset('showRecoveryCodes');

        $this->success(__('Two-factor login is off.'));
    }

    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generate): void
    {
        $generate(auth()->user());

        $this->showRecoveryCodes = true;

        $this->success(__('New recovery codes generated. The old ones no longer work.'));
    }

    /**
     * Unlike {@see ConfirmsClipboardCopy}, this does not repeat the copied text.
     */
    #[On('clipboard:copied')]
    public function confirmCopy(): void
    {
        $this->skipRender();

        $this->success(__('Recovery codes copied to clipboard'));
    }

    public function render(): object
    {
        /** @var User $user */
        $user = auth()->user();

        return view('livewire.user.two-factor-authentication', [
            'user' => $user,
            'secretKey' => $user->two_factor_secret === null
                ? null
                : Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
        ]);
    }
}
