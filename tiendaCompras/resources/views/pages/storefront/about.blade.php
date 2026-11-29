<x-storefront.layout titulo="Nosotros" descripcion="Conoce CodeTechMarket: una tienda de tecnología con catálogo corto, stock real y soporte humano." activo="about">
    <header class="page-hero">
        <div class="container page-hero__inner">
            <p class="eyebrow">Nosotros / Desde Caracas</p>
            <h1 class="page-title">Somos la tienda<br /><span>de los que construyen.</span></h1>
            <p class="page-hero__lead">
                CodeTechMarket nació para quitarle ruido a comprar tecnología: menos modelos, mejor criterio
                y una persona real cuando necesitas ayuda.
            </p>
        </div>
    </header>

    <section class="section" aria-labelledby="manifesto-title">
        <div class="container split-grid">
            <div>
                <p class="eyebrow">01 / El criterio</p>
                <h2 id="manifesto-title" class="section-title">Un catálogo que cabe en una conversación.</h2>
            </div>
            <div class="split-grid__copy">
                <p>
                    Elegimos equipo que resuelve tareas concretas: escribir, diseñar, editar, escuchar,
                    programar. No llenamos la página de variantes para confundirte.
                </p>
                <p>
                    Cada referencia pasa por una prueba de uso antes de publicarse. Si no la recomendaríamos
                    a alguien de nuestro equipo, no la vendemos.
                </p>
            </div>
        </div>
    </section>

    <section class="section section--paper" aria-labelledby="values-title">
        <div class="container">
            <header class="section-head section-head--split">
                <div>
                    <p class="eyebrow">02 / Lo que nos sostiene</p>
                    <h2 id="values-title">Tres reglas<br />que no negociamos.</h2>
                </div>
                <p class="section-head__lead">Ni el catálogo ni el precio valen si la experiencia falla después de la compra.</p>
            </header>

            <div class="value-grid">
                <article class="value-card">
                    <span class="value-card__index" aria-hidden="true">01</span>
                    <h3>Claridad</h3>
                    <p>Precio final, stock visible y condiciones sin letra pequeña. Lo que ves es lo que hay.</p>
                </article>
                <article class="value-card">
                    <span class="value-card__index" aria-hidden="true">02</span>
                    <h3>Curaduría</h3>
                    <p>Menos opciones, elegidas con criterio. Te ayudamos a decidir, no a acumular pestañas.</p>
                </article>
                <article class="value-card">
                    <span class="value-card__index" aria-hidden="true">03</span>
                    <h3>Presencia</h3>
                    <p>Tienda física, WhatsApp y correo. El soporte no termina cuando se cierra la venta.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="band band--dark section" aria-labelledby="numbers-title">
        <div class="container">
            <div class="numbers-grid">
                <div>
                    <p class="eyebrow">03 / En números</p>
                    <h2 id="numbers-title" class="section-title">Lo que hay hoy.</h2>
                </div>
                <dl class="numbers-list">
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
        </div>
    </section>

    <section class="section" aria-labelledby="mission-title">
        <div class="container mission-grid">
            <article>
                <p class="eyebrow">Misión</p>
                <h2 id="mission-title" class="section-title">Que comprar equipo sea una decisión tranquila.</h2>
                <p class="mission-grid__text">
                    Ofrecer tecnología bien elegida, con información clara y entrega real, para que las personas
                    dediquen su tiempo a lo que quieren construir.
                </p>
            </article>
            <article>
                <p class="eyebrow">Visión</p>
                <h2 class="section-title">Ser la tienda técnica de referencia en Venezuela.</h2>
                <p class="mission-grid__text">
                    Crecer sin perder el trato directo: un catálogo que se recomienda de persona a persona y
                    una operación que cumple lo que promete.
                </p>
            </article>
        </div>
    </section>

    <section class="closing" aria-labelledby="about-cta-title">
        <div class="container closing__inner">
            <p class="eyebrow">Siguiente paso</p>
            <h2 id="about-cta-title">Conoce el catálogo.<br /><span>O escríbenos primero.</span></h2>
            <div class="closing__actions">
                <a href="{{ route('catalog') }}" class="btn btn--dark btn--large">Ver productos <span aria-hidden="true">→</span></a>
                <a href="{{ route('contact') }}" class="btn btn--outline btn--large">Hablar con la tienda</a>
            </div>
        </div>
    </section>
</x-storefront.layout>
