<div class="card bg-base-100">
    <div class="card-body">
        <h1 class="card-title">{{ __('Two-factor login') }}</h1>
        <p class="text-sm opacity-70">
            {{ __('After your password, you also enter a code from an authenticator app on your phone. Passkeys and API tokens do not ask for a code.') }}
        </p>

        @if($user->hasEnabledTwoFactorAuthentication())
            <x-alert :title="__('Two-factor login is on.')" icon="o-shield-check" class="alert-success alert-soft mt-4"/>

            <div class="divider mt-6">{{ __('Recovery codes') }}</div>
            <p class="text-sm opacity-70">
                {{ __('Use a recovery code to sign in if you lose your phone. Each code works only once. Keep them somewhere safe, such as a password manager.') }}
            </p>

            @if($showRecoveryCodes)
                <div x-data class="flex flex-col items-start gap-3">
                    <pre x-ref="codes" class="w-full rounded-lg bg-base-200 p-4 text-sm">{{ implode("\n", $user->recoveryCodes()) }}</pre>
                    <x-button :label="__('Copy')" icon="o-clipboard-document" class="btn-sm" x-on:click="$clipboard($refs.codes.innerText)"/>
                </div>
            @endif

            <div class="mt-4 flex flex-wrap gap-2">
                <x-button :label="$showRecoveryCodes ? __('Hide recovery codes') : __('Show recovery codes')"
                          :icon="$showRecoveryCodes ? 'o-eye-slash' : 'o-eye'" wire:click="$toggle('showRecoveryCodes')"/>
                <x-button :label="__('Generate new codes')" icon="o-arrow-path" wire:click="regenerateRecoveryCodes"
                          wire:confirm="{{ __('Generate new recovery codes? The old ones will stop working.') }}" spinner="regenerateRecoveryCodes"/>
                <x-button :label="__('Turn off')" icon="o-shield-exclamation" class="btn-error" wire:click="turnOff"
                          wire:confirm="{{ __('Turn off two-factor login?') }}" spinner="turnOff"/>
            </div>
        @elseif($secretKey)
            <ol class="mt-4 list-inside list-decimal text-sm">
                <li>{{ __('Scan the QR code with your authenticator app, or type the key by hand.') }}</li>
                <li>{{ __('Enter the code the app shows.') }}</li>
            </ol>

            <div class="mt-4 flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                <div class="rounded-lg bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <div>
                    <div class="text-xs opacity-60">{{ __('Key') }}</div>
                    <code class="break-all">{{ $secretKey }}</code>
                </div>
            </div>

            <x-form wire:submit="confirmSetup" class="mt-4" no-separator>
                <x-input :label="__('Code')" :placeholder="__('Code')" wire:model="code" inputmode="numeric" autocomplete="one-time-code" inline/>

                <div class="flex flex-wrap gap-2">
                    <x-button :label="__('Turn on')" icon="o-shield-check" class="btn-primary" type="submit" spinner="confirmSetup"/>
                    <x-button :label="__('Cancel')" wire:click="cancelSetup" spinner="cancelSetup"/>
                </div>
            </x-form>
        @else
            <div class="mt-4">
                <x-button :label="__('Set up two-factor login')" icon="o-shield-check" class="btn-primary" wire:click="startSetup" spinner="startSetup"/>
            </div>
        @endif
    </div>
</div>
