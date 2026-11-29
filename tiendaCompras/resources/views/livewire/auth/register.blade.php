<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $datosValidados = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $datosValidados['password'] = Hash::make($datosValidados['password']);

        event(new Registered(($usuario = User::create($datosValidados))));

        Auth::login($usuario);

        $this->redirect(route('home'), navigate: true);
    }
}; ?>

<div class="stack">
    <x-auth-header titulo="Crea tu cuenta" descripcion="Completa tus datos para empezar a comprar" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="register" class="stack">
        <!-- Name -->
        <div class="field">
            <flux:input wire:model="name" id="name" label="Nombre" type="text" name="name" required autofocus autocomplete="name" placeholder="Nombre completo" />
        </div>

        <!-- Email Address -->
        <div class="field">
            <flux:input wire:model="email" id="email" label="Correo electrónico" type="email" name="email" required autocomplete="email" placeholder="email@example.com" />
        </div>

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

        <!-- Confirm Password -->
        <div class="field">
            <flux:input
                wire:model="password_confirmation"
                id="password_confirmation"
                label="Confirmar contraseña"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Confirma tu contraseña"
            />
        </div>

        <div class="form-actions">
            <flux:button type="submit" variant="primary" class="w-full">
                Crear cuenta
            </flux:button>
        </div>
    </form>

    <div class="text-center text-sm text-muted">
        ¿Ya tienes cuenta?
        <x-text-link href="{{ route('login') }}">Inicia sesión</x-text-link>
    </div>
</div>
