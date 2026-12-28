<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Register extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|email|max:255|unique:users,email')]
    public string $email = '';

    #[Validate('required|string|min:8|confirmed')]
    public string $password = '';

    public string $password_confirmation = '';

    public function register(): mixed
    {
        $this->validate();

        if (! app(SettingsService::class)->get('registration_open', true)) {
            $this->addError('email', 'Registration is currently closed.');

            return null;
        }

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'is_admin' => false,
            'role' => 'user',
        ]);

        Auth::login($user);
        session()->regenerate();

        return $this->redirectRoute('dashboard', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.auth.register');
    }
}
