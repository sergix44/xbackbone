<?php

namespace XBB\Livewire\Auth;

use Livewire\Component;

class TwoFactorChallenge extends Component
{
    public function render()
    {
        return view('livewire.auth.two-factor-challenge')
            ->layout('layouts::auth')
            ->title('Two-factor authentication');
    }
}
