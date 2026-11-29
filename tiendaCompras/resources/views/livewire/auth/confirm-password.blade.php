<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('home'), navigate: true);
    }
}; ?>

<div class="stack">
    <x-auth-header
        titulo="Confirma tu contraseña"
        descripcion="Esta es un área segura. Confirma tu contraseña antes de continuar."
    />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="confirmPassword" class="stack">
        <!-- Password -->
        <div class="field">
            <flux:input
                wire:model="password"
                id="password"
                label="Contraseña"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Contraseña"
            />
        </div>

        <flux:button variant="primary" type="submit" class="w-full">Confirmar</flux:button>
    </form>
</div>
