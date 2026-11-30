<div
    id="burbuja-chat"
    class="chat-burbuja"
    data-chat-raiz
    data-chat-stream="{{ route('assistant.stream', [], false) }}"
    data-chat-reset="{{ route('assistant.reset', [], false) }}"
>
    <button
        id="chat-boton-abrir"
        type="button"
        class="chat-lanzador"
        aria-expanded="false"
        aria-controls="chat-panel"
        aria-label="Abrir asistente de compras"
        data-chat-alternar
    >
        <span class="chat-lanzador__punto" aria-hidden="true"></span>
        <svg class="icon icon--sm" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M5 5h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-6l-5 4v-4H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" />
        </svg>
        <span class="chat-lanzador__texto">Asistente</span>
    </button>

    <section
        id="chat-panel"
        class="chat-panel"
        role="dialog"
        aria-modal="false"
        aria-labelledby="chat-titulo"
        data-chat-panel
        hidden
    >
        <header class="chat-panel__cabecera">
            <div class="chat-panel__identidad">
                <p class="chat-panel__etiqueta">
                    <span class="chat-panel__punto" aria-hidden="true"></span>
                    CTM / Asistente · Gemini
                </p>
                <h2 id="chat-titulo" class="chat-panel__titulo">Consulta el catálogo</h2>
            </div>

            <div class="chat-panel__acciones">
                <button
                    id="chat-boton-limpiar"
                    type="button"
                    class="chat-panel__accion"
                    aria-label="Reiniciar conversación"
                    data-chat-limpiar
                    hidden
                >
                    Limpiar
                </button>
                <button
                    id="chat-boton-cerrar"
                    type="button"
                    class="icon-button icon-button--oscuro"
                    aria-label="Cerrar asistente"
                    data-chat-cerrar
                >
                    <svg class="icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>
        </header>

        <div
            id="chat-mensajes"
            class="chat-panel__mensajes"
            role="log"
            aria-live="polite"
            aria-relevant="additions"
            data-chat-mensajes
        ></div>

        <div class="chat-sugerencias" data-chat-sugerencias aria-label="Preguntas rápidas">
            <button type="button" class="chat-sugerencia" data-chat-sugerencia="¿Qué laptops tienen disponibles?">
                Laptops disponibles
            </button>
            <button type="button" class="chat-sugerencia" data-chat-sugerencia="¿Hacen envíos o retiro en tienda?">
                Envíos y retiro
            </button>
            <button type="button" class="chat-sugerencia" data-chat-sugerencia="¿Cómo elijo periféricos para programar?">
                Armar setup
            </button>
        </div>

        <form id="chat-formulario" class="chat-panel__pie" data-chat-formulario>
            <label for="chat-campo-mensaje" class="sr-only">Escribe tu consulta para el asistente</label>
            <textarea
                id="chat-campo-mensaje"
                class="chat-panel__entrada"
                name="mensaje"
                rows="1"
                maxlength="600"
                placeholder="Pregunta por equipos, stock o envíos…"
                data-chat-entrada
            ></textarea>
            <button
                id="chat-boton-enviar"
                type="submit"
                class="chat-panel__enviar"
                aria-label="Enviar mensaje"
                data-chat-enviar
                disabled
            >
                <svg class="icon icon--sm" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 12h14M13 5l7 7-7 7" />
                </svg>
            </button>
        </form>
    </section>
</div>
