<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component {
    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Load the authenticated user's orders for the "Mis pedidos" carousel.
     *
     * @return array{pedidos: Collection<int, Order>}
     */
    public function with(): array
    {
        $pedidos = Auth::user()
            ->orders()
            ->withCount('items')
            ->latest()
            ->get();

        return ['pedidos' => $pedidos];
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $usuario = Auth::user();

        $datosValidados = $this->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($usuario->id)
            ],
        ]);

        $usuario->fill($datosValidados);

        if ($usuario->isDirty('email')) {
            $usuario->email_verified_at = null;
        }

        $usuario->save();

        $this->dispatch('profile-updated', name: $usuario->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $usuario = Auth::user();

        if ($usuario->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('home'));

            return;
        }

        $usuario->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="settings-section">
    @include('partials.settings-heading')

    <x-settings.layout titulo="Perfil" subtitulo="Actualiza tu nombre y dirección de correo electrónico">
        @if (session('order_status'))
            <div class="order-alert" role="status">
                {{ session('order_status') }}
            </div>
        @endif

        @if (session('order_error'))
            <div class="order-alert order-alert--error" role="alert">
                {{ session('order_error') }}
            </div>
        @endif

        <form wire:submit="updateProfileInformation" class="stack">
            <flux:input wire:model="name" label="Nombre" type="text" name="name" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" label="Correo electrónico" type="email" name="email" required autocomplete="email" />

                @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail &&! auth()->user()->hasVerifiedEmail())
                    <div>
                        <p class="text-sm">
                            Tu correo electrónico no está verificado.

                            <button
                                wire:click.prevent="resendVerificationNotification"
                                class="link link--muted"
                            >
                                Haz clic aquí para reenviar el correo de verificación.
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="text-success">
                                Se envió un nuevo enlace de verificación a tu correo electrónico.
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="form-actions form-actions--start">
                <div class="form-actions">
                    <flux:button variant="primary" type="submit" class="w-full">Guardar</flux:button>
                </div>

                <x-action-message class="me-3" on="profile-updated">
                    Guardado.
                </x-action-message>
            </div>
        </form>

        <section class="orders-panel" aria-labelledby="orders-title" data-carrusel>
            <div class="orders-panel__head">
                <div>
                    <h2 id="orders-title" class="orders-panel__title">Mis pedidos</h2>
                    <p class="orders-panel__subtitle">Consulta el estado y el detalle de tus compras.</p>
                </div>

                @if ($pedidos->isNotEmpty())
                    <div class="orders-panel__controls">
                        <button
                            type="button"
                            class="orders-panel__arrow"
                            data-carrusel-anterior
                            aria-label="Ver pedidos anteriores"
                            aria-controls="orders-track"
                        >
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 5l-7 7 7 7" />
                            </svg>
                        </button>

                        <button
                            type="button"
                            class="orders-panel__arrow"
                            data-carrusel-siguiente
                            aria-label="Ver pedidos siguientes"
                            aria-controls="orders-track"
                        >
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                @endif
            </div>

            @if ($pedidos->isEmpty())
                <div class="orders-panel__empty">
                    <p class="orders-panel__empty-title">Todavía no tienes pedidos</p>
                    <p class="orders-panel__empty-text">Cuando completes una compra, aquí podrás revisar su estado y su detalle.</p>
                    <a href="{{ route('catalog') }}" class="orders-panel__empty-link">
                        Explorar productos
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0-6-6m6 6-6 6" />
                        </svg>
                    </a>
                </div>
            @else
                <div class="orders-panel__carousel">
                    <div
                        id="orders-track"
                        class="orders-panel__track"
                        data-carrusel-pista
                        tabindex="0"
                        aria-label="Lista de pedidos"
                    >
                        @foreach ($pedidos as $pedido)
                            <article class="order-card" data-carrusel-item>
                                <div class="order-card__top">
                                    <p class="order-card__number">Pedido #{{ $pedido->id }}</p>
                                    <span class="order-card__status order-card__status--{{ $pedido->status->value }}">
                                        {{ $pedido->status->label() }}
                                    </span>
                                </div>

                                <p class="order-card__date">
                                    {{ $pedido->created_at->translatedFormat('d \d\e F \d\e Y') }}
                                </p>

                                <div class="order-card__facts">
                                    <div>
                                        <span class="order-card__fact-label">Productos</span>
                                        <span class="order-card__fact-value">{{ $pedido->items_count }}</span>
                                    </div>
                                    <div>
                                        <span class="order-card__fact-label">Total</span>
                                        <span class="order-card__fact-value">${{ number_format((float) $pedido->total, 2) }}</span>
                                    </div>
                                </div>

                                <div class="order-card__actions">
                                    <a href="{{ route('orders.show', $pedido) }}" class="order-card__link">
                                        Ver detalle
                                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0-6-6m6 6-6 6" />
                                        </svg>
                                    </a>

                                    @if ($pedido->status->isCancellable())
                                        <x-orders.cancel-form
                                            :pedido="$pedido"
                                            class="order-card__cancel"
                                            clase-boton="order-card__cancel-button"
                                            etiqueta="Cancelar"
                                        />
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>
