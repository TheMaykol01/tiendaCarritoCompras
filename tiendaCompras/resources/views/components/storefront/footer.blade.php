<footer class="site-footer">
    <div class="container">
        <div class="site-footer__top">
            <div class="site-footer__statement">
                <a href="{{ route('home') }}" class="brand brand--footer" aria-label="CodeTechMarket, ir al inicio">
                    <span class="brand__mark" aria-hidden="true">C</span>
                    <span class="brand__word">CodeTech<span>Market</span></span>
                </a>
                <p class="site-footer__about">
                    Tecnología elegida para gente que construye. Catálogo corto, stock real y soporte que responde.
                </p>
                <p class="site-footer__location">Caracas · Barquisimeto</p>
            </div>

            <div class="site-footer__columns">
                <nav aria-label="Enlaces de tienda">
                    <p class="site-footer__heading">Tienda</p>
                    <ul class="site-footer__list">
                        <li><a class="site-footer__link" href="{{ route('catalog') }}">Productos</a></li>
                        <li><a class="site-footer__link" href="{{ route('stores') }}">Sucursales</a></li>
                        <li><a class="site-footer__link" href="{{ route('about') }}">Nosotros</a></li>
                        <li><a class="site-footer__link" href="{{ route('contact') }}">Contacto</a></li>
                    </ul>
                </nav>

                <div>
                    <p class="site-footer__heading">Contacto</p>
                    <ul class="site-footer__list">
                        <li><a class="site-footer__link" href="mailto:hola@codetechmarket.example">hola@codetechmarket.example</a></li>
                        <li><a class="site-footer__link" href="https://wa.me/584120000001" target="_blank" rel="noopener">WhatsApp</a></li>
                        <li>Lun a Sáb, 9:00–19:00</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="site-footer__word" aria-hidden="true">CodeTechMarket</p>

        <div class="site-footer__bottom">
            <span>© 2026 CodeTechMarket</span>
            <span>Precios en USD</span>
            <a href="#main" class="site-footer__back">Volver arriba ↑</a>
        </div>
    </div>
</footer>
