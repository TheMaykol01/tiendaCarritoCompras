@props([
    'titulo',
    'descripcion',
    'activo' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-type="product" data-radius="sharp">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <meta name="login-url" content="{{ route('login') }}" />
        <meta name="theme-color" content="#0c0f0d" />
        <meta name="page-type" content="product" />
        <meta name="site-kind" content="tech" />
        <title>{{ $titulo }} — CodeTechMarket</title>
        <meta name="description" content="{{ $descripcion }}" />
        <meta property="og:title" content="{{ $titulo }} — CodeTechMarket" />
        <meta property="og:description" content="{{ $descripcion }}" />
        <meta property="og:type" content="website" />

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Manrope:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap"
            rel="stylesheet"
        />

        @vite(['resources/css/app.css', 'resources/js/main.js'])
    </head>
    <body class="storefront-body">
        <a class="skip-link" href="#main">Saltar al contenido</a>

        <x-storefront.header :activo="$activo ?? null" />

        <main id="main">
            {{ $slot }}
        </main>

        <x-storefront.footer />

        <x-storefront.chat-bubble />

        @auth
            <div id="cart-overlay" class="cart-overlay"></div>

            <aside
                id="cart-drawer"
                role="dialog"
                aria-modal="true"
                aria-label="Carrito de compras"
                class="cart-drawer"
                data-cart-show="{{ route('cart.index') }}"
                data-cart-store="{{ route('cart.store') }}"
                data-cart-update="{{ route('cart.items.update', ':productId') }}"
                data-cart-destroy="{{ route('cart.items.destroy', ':productId') }}"
                data-checkout="{{ route('checkout.store') }}"
            >
                <header class="cart-drawer__header">
                    <div>
                        <p class="eyebrow">CTM / Carrito</p>
                        <h2 class="cart-drawer__title">Tu selección</h2>
                    </div>
                    <button id="cart-close" type="button" aria-label="Cerrar carrito" class="icon-button">
                        <svg class="icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </header>

                <div id="cart-items" class="cart-drawer__items"></div>

                <footer class="cart-drawer__footer">
                    <p id="cart-error" class="cart-drawer__error" hidden></p>
                    <div class="cart-total">
                        <span>Total</span>
                        <span id="cart-total" class="cart-total__value">$0.00</span>
                    </div>
                    <p class="cart-drawer__note">Envío calculado al confirmar. Pago simulado en este entorno.</p>
                    <button id="checkout-button" type="button" class="btn btn--lime btn--block btn--large">
                        Finalizar compra
                    </button>
                </footer>
            </aside>

            <x-storefront.checkout-simulator />
            <x-confirmation-dialog />
        @endauth
    </body>
</html>
