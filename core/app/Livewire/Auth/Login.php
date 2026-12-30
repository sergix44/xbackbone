<?php

namespace XBB\Livewire\Auth;

use Livewire\Component;

class Login extends Component
{
    public function render()
    {
        return view('livewire.auth.login')
            ->layout('layouts::auth')
            ->title('Login');
    }
}
