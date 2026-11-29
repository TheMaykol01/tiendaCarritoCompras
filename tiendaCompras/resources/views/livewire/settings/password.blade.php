<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component {
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $datosValidados = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $excepcion) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $excepcion;
        }

        Auth::user()->update([
            'password' => Hash::make($datosValidados['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section class="settings-section">
    @include('partials.settings-heading')

    <x-settings.layout titulo="Actualizar contraseña" subtitulo="Usa una contraseña larga y aleatoria para mantener tu cuenta segura">
        <form wire:submit="updatePassword" class="stack">
            <flux:input
                wire:model="current_password"
                id="update_password_current_passwordpassword"
                label="Contraseña actual"
                type="password"
                name="current_password"
                required
                autocomplete="current-password"
            />
            <flux:input
                wire:model="password"
                id="update_password_password"
                label="Nueva contraseña"
                type="password"
                name="password"
                required
                autocomplete="new-password"
            />
            <flux:input
                wire:model="password_confirmation"
                id="update_password_password_confirmation"
                label="Confirmar contraseña"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
            />

            <div class="form-actions form-actions--start">
                <div class="form-actions">
                    <flux:button variant="primary" type="submit" class="w-full">Guardar</flux:button>
                </div>

                <x-action-message class="me-3" on="password-updated">
                    Guardado.
                </x-action-message>
            </div>
        </form>
    </x-settings.layout>
</section>
