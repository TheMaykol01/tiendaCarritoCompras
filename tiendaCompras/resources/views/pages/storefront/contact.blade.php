<x-storefront.layout titulo="Contacto" descripcion="Escríbenos a CodeTechMarket: respondemos el mismo día hábil por correo o WhatsApp." activo="contact">
    <header class="page-hero">
        <div class="container page-hero__inner">
            <p class="eyebrow">Contacto / Respuesta humana</p>
            <h1 class="page-title">Hablemos de<br /><span>tu próximo equipo.</span></h1>
            <p class="page-hero__lead">
                Cuéntanos qué necesitas resolver y te orientamos sin venderte de más.
                Respondemos el mismo día hábil.
            </p>
        </div>
    </header>

    <section class="section" aria-labelledby="contact-title">
        <div class="container contact-grid">
            <div class="contact-info">
                <h2 id="contact-title" class="sr-only">Canales de contacto</h2>

                <a class="contact-card" href="mailto:hola@codetechmarket.example">
                    <span class="contact-card__index" aria-hidden="true">01</span>
                    <div>
                        <p class="contact-card__label">Correo</p>
                        <p class="contact-card__value">hola@codetechmarket.example</p>
                    </div>
                    <span class="contact-card__arrow" aria-hidden="true">↗</span>
                </a>

                <a class="contact-card" href="https://wa.me/584120000001" target="_blank" rel="noopener">
                    <span class="contact-card__index" aria-hidden="true">02</span>
                    <div>
                        <p class="contact-card__label">WhatsApp</p>
                        <p class="contact-card__value">Atención directa con la tienda</p>
                    </div>
                    <span class="contact-card__arrow" aria-hidden="true">↗</span>
                </a>

                <div class="contact-card contact-card--static">
                    <span class="contact-card__index" aria-hidden="true">03</span>
                    <div>
                        <p class="contact-card__label">Horario</p>
                        <p class="contact-card__value">Lunes a sábado, 9:00–19:00</p>
                    </div>
                </div>

                <div class="contact-callout">
                    <p class="eyebrow">¿Vienes a tienda?</p>
                    <p>Revisa la sucursal más cercana y coordina tu visita o retiro.</p>
                    <a href="{{ route('stores') }}" class="text-link">Ver sucursales <span aria-hidden="true">→</span></a>
                </div>
            </div>

            <form class="contact-form" method="post" action="{{ route('contact.store') }}">
                @csrf

                <div class="contact-form__heading">
                    <p class="eyebrow">Formulario</p>
                    <h2>Escríbenos.</h2>
                    <p>Todos los campos son necesarios.</p>
                </div>

                <div class="contact-form__fields">
                    @if (session('status'))
                        <p class="form-status">{{ session('status') }}</p>
                    @endif

                    <label class="field">
                        <span class="field__label">Nombre</span>
                        <input type="text" name="nombre" value="{{ old('nombre') }}" autocomplete="name" required class="field__control" />
                        @error('nombre')
                            <p class="field__error">{{ $message }}</p>
                        @enderror
                    </label>

                    <label class="field">
                        <span class="field__label">Correo</span>
                        <input type="email" name="correo" value="{{ old('correo') }}" autocomplete="email" required class="field__control" />
                        @error('correo')
                            <p class="field__error">{{ $message }}</p>
                        @enderror
                    </label>

                    <label class="field">
                        <span class="field__label">Mensaje</span>
                        <textarea name="mensaje" rows="5" required class="field__control">{{ old('mensaje') }}</textarea>
                        @error('mensaje')
                            <p class="field__error">{{ $message }}</p>
                        @enderror
                    </label>

                    <button @class(['btn', 'btn--lime', 'btn--block', 'btn--large']) type="submit">
                        Enviar mensaje
                    </button>
                </div>
            </form>
        </div>
    </section>
</x-storefront.layout>
