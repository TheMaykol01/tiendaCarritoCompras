<x-storefront.layout titulo="Sucursales" descripcion="Encuentra tu sucursal CodeTechMarket más cercana, revisa zonas de delivery y coordina tu retiro." activo="stores">
    <header class="page-hero">
        <div class="container page-hero__inner">
            <p class="eyebrow">Sucursales / {{ count($sucursales) }} puntos</p>
            <h1 class="page-title">Cuatro puntos.<br /><span>Una misma tienda.</span></h1>
            <p class="page-hero__lead">
                Pasa a probar el equipo, retira tu pedido sin costo o pide delivery en tu zona.
                Cada sucursal despacha con inventario propio.
            </p>
        </div>
    </header>

    <section class="section" aria-labelledby="branches-title">
        <div class="container">
            <h2 id="branches-title" class="sr-only">Listado de sucursales</h2>

            <div class="store-grid">
                @foreach ($sucursales as $sucursal)
                    <article class="store-card">
                        <div class="store-card__top">
                            <span class="store-card__index" aria-hidden="true">0{{ $loop->iteration }}</span>
                            <span class="store-card__status"><span aria-hidden="true"></span> Retiro disponible</span>
                        </div>

                        <h3 class="store-card__name">{{ $sucursal->nombre }}</h3>
                        <p class="store-card__address">{{ $sucursal->direccion }}</p>

                        <div class="store-card__zones">
                            <p class="store-card__label">Delivery en</p>
                            <div class="tag-row">
                                @foreach ($sucursal->zonas as $zona)
                                    <span class="tag">{{ $zona }}</span>
                                @endforeach
                            </div>
                        </div>

                        <div class="store-card__actions">
                            <a class="btn btn--lime btn--small btn--grow" href="https://wa.me/{{ $sucursal->whatsapp }}" target="_blank" rel="noopener">
                                Pedir delivery
                            </a>
                            <a class="btn btn--outline btn--small" href="{{ $sucursal->mapaUrl }}" target="_blank" rel="noopener">
                                Ubícanos
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="store-notes">
                <article class="store-note">
                    <p class="store-note__index" aria-hidden="true">01</p>
                    <h3>Retiro sin costo</h3>
                    <p>Compra en línea y recoge en la sucursal que prefieras. Te avisamos cuando esté listo.</p>
                </article>
                <article class="store-note">
                    <p class="store-note__index" aria-hidden="true">02</p>
                    <h3>Delivery por zona</h3>
                    <p>Coordina por WhatsApp con la sucursal más cercana. El costo se confirma según tu dirección.</p>
                </article>
                <article class="store-note">
                    <p class="store-note__index" aria-hidden="true">03</p>
                    <h3>Prueba antes de llevar</h3>
                    <p>Puedes revisar el equipo en tienda. Si algo no te convence, no lo llevas.</p>
                </article>
            </div>
        </div>
    </section>
</x-storefront.layout>
