<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        Password::sendResetLink($this->only('email'));

        session()->flash('status', 'Si la cuenta existe, enviaremos un enlace de recuperación.');
    }
}; ?>

<div class="stack">
    <x-auth-header titulo="Recupera tu contraseña" descripcion="Ingresa tu correo y te enviaremos un enlace para restablecerla" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="stack">
        <!-- Email Address -->
        <div class="field">
            <flux:input wire:model="email" label="Correo electrónico" type="email" name="email" required autofocus placeholder="email@example.com" />
        </div>

        <flux:button variant="primary" type="submit" class="w-full">Enviar enlace de recuperación</flux:button>
    </form>

    <div class="text-center text-sm text-muted">
        O vuelve a
        <x-text-link href="{{ route('login') }}">iniciar sesión</x-text-link>
    </div>
</div>
