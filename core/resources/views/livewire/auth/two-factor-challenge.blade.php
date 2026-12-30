<div x-data="{ recovery: @js($errors->has('recovery_code')) }">
    <x-form method="post" action="{{ route('two-factor.login.store') }}" no-separator>
        @csrf

        {{-- Only the field in use is on the page, so the other one is never sent. --}}
        <template x-if="! recovery">
            <div class="flex flex-col gap-3">
                <p class="text-sm opacity-70">{{ __('Enter the code shown by your authenticator app.') }}</p>
                <x-input :label="__('Code')" :placeholder="__('Code')" name="code" error-field="code"
                         inputmode="numeric" autocomplete="one-time-code" x-init="$nextTick(() => $el.focus())" inline/>
            </div>
        </template>
        <template x-if="recovery">
            <div class="flex flex-col gap-3">
                <p class="text-sm opacity-70">{{ __('Enter one of your recovery codes. Each code works only once.') }}</p>
                <x-input :label="__('Recovery code')" :placeholder="__('Recovery code')" name="recovery_code" error-field="recovery_code"
                         autocomplete="off" x-init="$nextTick(() => $el.focus())" inline/>
            </div>
        </template>

        <div class="flex flex-col gap-2 mt-6">
            <x-button :label="__('Login')" class="btn-primary btn-block" type="submit"/>
            <button type="button" class="btn btn-link btn-sm" x-on:click="recovery = ! recovery"
                    x-text="recovery ? @js(__('Use an authentication code')) : @js(__('Use a recovery code'))"></button>
        </div>
    </x-form>
</div>
