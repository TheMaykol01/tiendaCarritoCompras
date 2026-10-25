<x-storefront.layout title="Pedido confirmado" description="Resumen de tu pedido en AZUL.">
    <div class="container page">
        <section class="order-summary" aria-labelledby="order-title">
            <p class="eyebrow">Confirmación</p>
            <h1 id="order-title" class="title-display title-page">Pedido #{{ $order->id }}</h1>
            <p class="catalog__count">
                Realizado el {{ $order->created_at->translatedFormat('d \d\e F \d\e Y \a \l\a\s H:i') }}
                · Estado: <strong>{{ $order->status->label() }}</strong>
            </p>

            <div class="order-summary__items">
                @foreach ($order->items as $item)
                    <article class="order-summary__item">
                        <div>
                            <p class="order-summary__name">{{ $item->product_name }}</p>
                            <p class="order-summary__meta">
                                {{ $item->quantity }} × ${{ number_format((float) $item->unit_price, 2) }}
                            </p>
                        </div>
                        <p class="order-summary__total">${{ number_format($item->line_total, 2) }}</p>
                    </article>
                @endforeach
            </div>

            <p class="order-summary__grand-total">Total: ${{ number_format((float) $order->total, 2) }}</p>
            <p class="catalog__count">Confirmaremos el envío a {{ $order->customer_email }}.</p>

            <a href="{{ route('catalog') }}" class="btn btn--primary">Seguir comprando</a>
        </section>
    </div>
</x-storefront.layout>
