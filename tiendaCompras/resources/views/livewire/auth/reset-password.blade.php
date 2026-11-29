<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = request()->string('email');
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $estado = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($usuario) {
                $usuario->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($usuario));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($estado != Password::PasswordReset) {
            $this->addError('email', __($estado));

            return;
        }

        Session::flash('status', __($estado));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div class="stack">
    <x-auth-header titulo="Restablece tu contraseña" descripcion="Ingresa tu nueva contraseña" />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="resetPassword" class="stack">
        <!-- Email Address -->
        <div class="field">
            <flux:input wire:model="email" id="email" label="Correo electrónico" type="email" name="email" required autocomplete="email" />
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
                Restablecer contraseña
            </flux:button>
        </div>
    </form>
</div>
