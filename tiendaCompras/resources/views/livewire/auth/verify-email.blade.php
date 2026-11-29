<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('home'), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $cerrarSesion): void
    {
        $cerrarSesion();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="stack">
    <div class="text-center text-sm text-muted">
        Verifica tu correo haciendo clic en el enlace que te acabamos de enviar.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="text-center text-success">
            Enviamos un nuevo enlace de verificación al correo con el que te registraste.
        </div>
    @endif

    <div class="fieldset">
        <flux:button wire:click="sendVerification" variant="primary" class="w-full">
            Reenviar correo de verificación
        </flux:button>

        <button
            wire:click="logout"
            type="submit"
            class="link link--muted"
        >
            Cerrar sesión
        </button>
    </div>
</div>
