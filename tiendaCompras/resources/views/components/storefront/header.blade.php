@props(['activo' => null])

<div class="topbar">
    <div class="container topbar__inner">
        <p>Envío nacional · Retiro en tienda</p>
        <p class="topbar__aside">Stock en tiempo real · 30 días para devolver</p>
    </div>
</div>

<header class="site-header" data-site-header>
    <div class="container site-header__inner">
        <a href="{{ route('home') }}" class="brand" aria-label="CodeTechMarket, ir al inicio">
            <span class="brand__mark" aria-hidden="true">C</span>
            <span class="brand__word">CodeTech<span>Market</span></span>
        </a>

        <nav id="site-nav" class="site-nav" aria-label="Principal">
            @foreach ([
                'home' => 'Inicio',
                'catalog' => 'Productos',
                'stores' => 'Sucursales',
                'about' => 'Nosotros',
                'contact' => 'Contacto',
            ] as $ruta => $etiqueta)
                <a
                    href="{{ route($ruta) }}"
                    @class(['site-nav__link', 'site-nav__link--active' => $activo === $ruta])
                    @if ($activo === $ruta) aria-current="page" @endif
                >{{ $etiqueta }}</a>
            @endforeach
        </nav>

        <div class="site-header__actions">
            @auth
                <span class="account-chip">
                    <span class="account-chip__dot" aria-hidden="true"></span>
                    <span class="account-chip__name">{{ auth()->user()->name }}</span>
                </span>

                <a href="{{ route('settings.profile') }}" class="header-link">Mi cuenta</a>

                <button id="cart-button" type="button" aria-label="Abrir carrito" class="cart-toggle">
                    <svg class="icon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 3h2l2.2 12.4a1.5 1.5 0 0 0 1.5 1.1h8.6a1.5 1.5 0 0 0 1.5-1.2L20.5 7H6"/><circle cx="9.5" cy="20" r="1"/><circle cx="16.5" cy="20" r="1"/></svg>
                    <span class="cart-toggle__label">Carrito</span>
                    <span id="cart-badge" class="cart-badge"></span>
                </button>

                <form method="POST" action="{{ route('logout') }}" class="logout-form">
                    @csrf
                    <button type="submit" class="logout-button" aria-label="Cerrar sesión">
                        <svg class="icon icon--sm" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M9 8l4 4-4 4M13 12H3"/></svg>
                        <span class="logout-button__text">Cerrar sesión</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="header-link">Iniciar sesión</a>
                <a href="{{ route('register') }}" class="btn btn--dark btn--small">Crear cuenta</a>
            @endauth

            <button
                id="nav-toggle"
                type="button"
                class="nav-toggle"
                aria-expanded="false"
                aria-controls="site-nav"
                aria-label="Abrir menú"
            >
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
            </button>
        </div>
    </div>
</header>
