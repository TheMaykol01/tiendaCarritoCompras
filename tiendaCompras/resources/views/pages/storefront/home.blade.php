<x-storefront.layout titulo="Inicio" descripcion="CodeTechMarket: laptops, audio y equipo de trabajo con stock real, precios claros y retiro en tienda." activo="home">
    <section class="hero" data-enter>
        <div class="container hero__grid">
            <div class="hero__copy">
                <p class="eyebrow"><span class="eyebrow__dot" aria-hidden="true"></span> Marketplace técnico · Caracas / Barquisimeto</p>

                <h1 class="hero__title">
                    Tecnología que
                    <em>trabaja</em>
                    al ritmo que tú.
                </h1>

                <p class="hero__lead">
                    Laptops, audio y equipo de trabajo elegido por personas que sí los usan.
                    Stock real, precios claros y soporte que responde.
                </p>

                <div class="hero__actions">
                    <a href="{{ route('catalog') }}" class="btn btn--lime btn--large">
                        Explorar catálogo
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('stores') }}" class="btn btn--outline btn--large">Ver sucursales</a>
                </div>

                <dl class="hero__facts">
                    <div>
                        <dt>Productos activos</dt>
                        <dd>{{ $cantidadProductos }}</dd>
                    </div>
                    <div>
                        <dt>Sucursales</dt>
                        <dd>{{ $cantidadSucursales }}</dd>
                    </div>
                    <div>
                        <dt>Inventario</dt>
                        <dd>En vivo</dd>
                    </div>
                </dl>
            </div>

            <div class="hero__visual">
                <div class="terminal" aria-label="Productos destacados del catálogo">
                    <div class="terminal__bar">
                        <span class="terminal__lights" aria-hidden="true"><span></span><span></span><span></span></span>
                        <span>catálogo / en vivo</span>
                        <span class="terminal__code">CTM-01</span>
                    </div>

                    <div class="terminal__rows">
                        @forelse ($destacados as $producto)
                            <a href="{{ route('catalog') }}" class="terminal__row">
                                <span class="terminal__index" aria-hidden="true">0{{ $loop->iteration }}</span>
                                <span class="terminal__name">{{ $producto->name }}</span>
                                <span class="terminal__stock">{{ (int) ($producto->available_stock ?? 0) }} u.</span>
                                <span class="terminal__price">${{ number_format($producto->price, 2) }}</span>
                            </a>
                        @empty
                            <p class="terminal__empty">El catálogo se está actualizando.</p>
                        @endforelse
                    </div>

                    <div class="terminal__footer">
                        <span><span class="terminal__pulse" aria-hidden="true"></span> Inventario conectado</span>
                        <span>USD</span>
                    </div>
                </div>

                <span class="hero__stamp" aria-hidden="true">CTM</span>
            </div>
        </div>
    </section>

    <section class="section band band--dark" aria-labelledby="categories-title">
        <div class="container">
            <header class="section-head section-head--dark">
                <div>
                    <p class="eyebrow">01 / Especialidades</p>
                    <h2 id="categories-title">Compra por<br />especialidad.</h2>
                </div>
                <p class="section-head__lead">
                    Un catálogo corto y revisado. Si está publicado, hay unidades disponibles para enviar o retirar.
                </p>
            </header>

            <div class="category-grid">
                @forelse ($categorias as $entrada)
                    <a href="{{ route('catalog', ['categoria' => $entrada['categoria']->name]) }}" class="category-card">
                        <span class="category-card__index" aria-hidden="true">0{{ $loop->iteration }}</span>
                        <x-product-icon :icono="$entrada['categoria']->icon" class="category-card__icon" />
                        <h3 class="category-card__name">{{ $entrada['categoria']->name }}</h3>
                        <p class="category-card__count">{{ trans_choice('{1} :count producto|[2,*] :count productos', $entrada['cantidad'], ['count' => $entrada['cantidad']]) }}</p>
                        <span class="category-card__arrow" aria-hidden="true">↗</span>
                    </a>
                @empty
                    <p class="section-empty">Estamos preparando el catálogo.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="featured-title">
        <div class="container">
            <header class="section-head section-head--split">
                <div>
                    <p class="eyebrow">02 / Selección</p>
                    <h2 id="featured-title">Lo que está<br />entrando.</h2>
                </div>
                <a href="{{ route('catalog') }}" class="text-link">Ver todo el catálogo <span aria-hidden="true">→</span></a>
            </header>

            <div class="featured-grid">
                @forelse ($destacados as $producto)
                    <x-storefront.product-card :producto="$producto" :indice="$loop->iteration" destacado />
                @empty
                    <p class="section-empty">No hay productos disponibles en este momento.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section section--paper" aria-labelledby="why-title">
        <div class="container why-grid">
            <div class="why-intro">
                <p class="eyebrow">03 / Cómo trabajamos</p>
                <h2 id="why-title">Menos ruido.<br />Más equipo que funciona.</h2>
                <p class="why-intro__lead">
                    No vendemos todo. Vendemos lo que podemos sostener: inventario claro, entrega real y alguien al otro lado.
                </p>
                <a href="{{ route('about') }}" class="text-link">Conoce la tienda <span aria-hidden="true">→</span></a>
            </div>

            <ol class="why-list">
                <li class="why-item">
                    <span class="why-item__index" aria-hidden="true">01</span>
                    <div>
                        <h3>Stock real, no promesas</h3>
                        <p>Cada unidad que ves está descontada del inventario. Si algo se agota, deja de venderse.</p>
                    </div>
                </li>
                <li class="why-item">
                    <span class="why-item__index" aria-hidden="true">02</span>
                    <div>
                        <h3>Retiro o envío nacional</h3>
                        <p>Recoge en cualquiera de nuestras sucursales o recibe en tu puerta con seguimiento.</p>
                    </div>
                </li>
                <li class="why-item">
                    <span class="why-item__index" aria-hidden="true">03</span>
                    <div>
                        <h3>Soporte que responde</h3>
                        <p>Escríbenos por WhatsApp o correo. Te ayuda una persona que conoce el catálogo.</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <section class="section band band--dark stores-teaser" aria-labelledby="stores-teaser-title">
        <div class="container stores-teaser__grid">
            <div class="stores-teaser__intro">
                <p class="eyebrow">04 / Sucursales</p>
                <h2 id="stores-teaser-title">Vélo. Tócalo.<br />Llévatelo.</h2>
                <p>
                    Cuatro puntos de retiro para que no dependas de una caja. Pasa, prueba el equipo y decide sin prisa.
                </p>
                <a href="{{ route('stores') }}" class="btn btn--lime">Encontrar mi tienda</a>
            </div>

            <ul class="stores-teaser__list">
                @foreach ($sucursales as $sucursal)
                    <li>
                        <a href="{{ route('stores') }}" class="stores-teaser__item">
                            <span class="stores-teaser__index" aria-hidden="true">0{{ $loop->iteration }}</span>
                            <span class="stores-teaser__name">{{ $sucursal->nombre }}</span>
                            <span class="stores-teaser__zone">{{ $sucursal->zonas[0] }}</span>
                            <span class="stores-teaser__arrow" aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="closing" aria-labelledby="closing-title">
        <div class="container closing__inner">
            <p class="eyebrow">05 / Siguiente paso</p>
            <h2 id="closing-title">Arma tu setup.<br /><span>Nosotros ponemos el resto.</span></h2>
            <div class="closing__actions">
                <a href="{{ route('catalog') }}" class="btn btn--dark btn--large">Entrar al catálogo <span aria-hidden="true">→</span></a>
                <a href="{{ route('contact') }}" class="btn btn--outline btn--large">Hablar con alguien</a>
            </div>
        </div>
    </section>
</x-storefront.layout>
