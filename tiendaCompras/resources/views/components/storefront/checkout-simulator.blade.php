<div id="checkout-simulator" class="pay-overlay" hidden>
    <div class="pay-panel" role="dialog" aria-modal="true" aria-label="Simulador de compra">
        <div class="pay-panel__top">
            <p class="pay-panel__eyebrow"><span class="pay-panel__dot" aria-hidden="true"></span> Pago simulado · entorno seguro</p>
            <button id="pay-close" type="button" class="icon-button" aria-label="Cerrar simulador de compra">
                <svg class="icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="pay-step" data-pay-step="review">
            <p class="pay-kicker">Paso 1 de 2</p>
            <h2 class="pay-title">Confirma tu compra</h2>
            <p class="pay-lead">Revisa el resumen. Al continuar simularemos la autorización del pago y crearemos tu pedido.</p>

            <dl class="pay-summary">
                <div>
                    <dt>Artículos</dt>
                    <dd id="pay-count">0</dd>
                </div>
                <div>
                    <dt>Total</dt>
                    <dd id="pay-total">$0.00</dd>
                </div>
                <div>
                    <dt>Método</dt>
                    <dd>Tarjeta simulada</dd>
                </div>
            </dl>

            <div class="pay-card" aria-hidden="true">
                <span class="pay-card__chip"></span>
                <span class="pay-card__number">•••• •••• •••• 4242</span>
                <span class="pay-card__meta">CTM / TEST CARD</span>
            </div>

            <button id="pay-confirm" type="button" class="btn btn--lime btn--block btn--large">
                Pagar y confirmar
            </button>
            <p class="pay-disclaimer">Simulación local. No se cobrará dinero real y no se solicitan datos bancarios.</p>
        </div>

        <div class="pay-step" data-pay-step="processing" hidden>
            <p class="pay-kicker">Paso 2 de 2</p>
            <h2 class="pay-title">Procesando pago</h2>
            <p class="pay-lead">Estamos validando el inventario y generando tu pedido.</p>

            <div class="pay-spinner" aria-hidden="true"></div>

            <ol class="pay-progress" aria-live="polite">
                <li data-pay-stage="stock" class="is-active"><span aria-hidden="true"></span>Validando inventario</li>
                <li data-pay-stage="payment"><span aria-hidden="true"></span>Autorizando pago simulado</li>
                <li data-pay-stage="order"><span aria-hidden="true"></span>Generando pedido</li>
            </ol>
        </div>

        <div class="pay-step" data-pay-step="success" hidden>
            <div class="pay-success-mark" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </div>
            <p class="pay-kicker">Pago aprobado</p>
            <h2 class="pay-title">Compra confirmada</h2>
            <p id="pay-success-message" class="pay-lead">Tu pedido quedó registrado.</p>

            <a id="pay-success-link" class="btn btn--dark btn--block btn--large" href="{{ route('catalog') }}">
                Ver mi pedido
            </a>
            <button id="pay-success-close" type="button" class="pay-link">Seguir explorando</button>
        </div>

        <div class="pay-step" data-pay-step="error" hidden>
            <div class="pay-error-mark" aria-hidden="true">!</div>
            <p class="pay-kicker">Pago no completado</p>
            <h2 class="pay-title">Algo salió mal</h2>
            <p id="pay-error-message" class="pay-lead">No pudimos completar la compra.</p>

            <button id="pay-retry" type="button" class="btn btn--lime btn--block btn--large">
                Intentar de nuevo
            </button>
            <button id="pay-error-close" type="button" class="pay-link">Volver al carrito</button>
        </div>
    </div>
</div>
