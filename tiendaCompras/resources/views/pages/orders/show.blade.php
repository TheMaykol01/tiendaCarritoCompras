<x-storefront.layout titulo="Detalle del pedido" descripcion="Resumen de tu pedido en CodeTechMarket.">
    <section class="order" aria-labelledby="order-title">
        <div class="container">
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

            <div class="order__hero">
                @if ($pedido->status->isCancelled())
                    <div class="order__check order__check--cancelled" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </div>
                    <p class="eyebrow">Pedido cancelado / Resumen</p>
                    <h1 id="order-title" class="page-title">Pedido #{{ $pedido->id }}<br /><span>cancelado.</span></h1>
                    <p class="order__lead">
                        Este pedido fue cancelado y el stock de sus productos volvió al inventario.
                        No se realizará ningún cobro.
                    </p>
                @else
                    <div class="order__check" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                    </div>
                    <p class="eyebrow">Pago aprobado / Confirmación</p>
                    <h1 id="order-title" class="page-title">Pedido #{{ $pedido->id }}<br /><span>confirmado.</span></h1>
                    <p class="order__lead">
                        Registramos tu compra el {{ $pedido->created_at->translatedFormat('d \d\e F \d\e Y \a \l\a\s H:i') }}.
                        Te escribiremos a {{ $pedido->customer_email }} para coordinar la entrega.
                    </p>
                @endif
            </div>

            <div class="order__grid">
                <div class="order__panel">
                    <div class="order__panel-head">
                        <h2>Resumen del pedido</h2>
                        <span class="status-pill status-pill--{{ $pedido->status->value }}"><span aria-hidden="true"></span>{{ $pedido->status->label() }}</span>
                    </div>

                    <div class="order__items">
                        @foreach ($pedido->items as $linea)
                            <article class="order__item">
                                <div class="order__item-info">
                                    <p class="order__name">{{ $linea->product_name }}</p>
                                    <p class="order__meta">{{ $linea->quantity }} × ${{ number_format((float) $linea->unit_price, 2) }}</p>
                                </div>
                                <p class="order__line-total">${{ number_format($linea->line_total, 2) }}</p>
                            </article>
                        @endforeach
                    </div>

                    <div class="order__total">
                        <span>
                            @if ($pedido->status->isCancelled())
                                Total del pedido
                            @else
                                Total pagado
                            @endif
                        </span>
                        <strong>${{ number_format((float) $pedido->total, 2) }}</strong>
                    </div>
                </div>

                <aside class="order__aside">
                    <p class="eyebrow">Entrega</p>
                    <dl class="order__data">
                        <div>
                            <dt>Cliente</dt>
                            <dd>{{ $pedido->customer_name }}</dd>
                        </div>
                        <div>
                            <dt>Correo</dt>
                            <dd>{{ $pedido->customer_email }}</dd>
                        </div>
                        <div>
                            <dt>Estado</dt>
                            <dd>{{ $pedido->status->label() }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('catalog') }}" class="btn btn--lime btn--block btn--large">Seguir comprando</a>

                    @if ($pedido->status->isCancellable())
                        <x-orders.cancel-form :pedido="$pedido" />
                    @endif

                    <a href="{{ route('contact') }}" class="order__help">¿Dudas con tu pedido? Escríbenos</a>
                </aside>
            </div>
        </div>
    </section>
</x-storefront.layout>
