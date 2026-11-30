<?php

namespace App\Actions;

use App\Support\AssistantConversationHistory;
use App\Support\AssistantGuardrailResult;
use App\Support\AssistantQueryGuardrail;
use Generator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Prism\Prism\Contracts\Message;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Exceptions\PrismRateLimitedException;
use Prism\Prism\Facades\Prism;
use Prism\Prism\PrismManager;
use Prism\Prism\Streaming\Adapters\SSEAdapter;
use Prism\Prism\Streaming\EventID;
use Prism\Prism\Streaming\Events\ErrorEvent;
use Prism\Prism\Streaming\Events\StepFinishEvent;
use Prism\Prism\Streaming\Events\StepStartEvent;
use Prism\Prism\Streaming\Events\StreamEndEvent;
use Prism\Prism\Streaming\Events\StreamEvent;
use Prism\Prism\Streaming\Events\StreamStartEvent;
use Prism\Prism\Streaming\Events\TextCompleteEvent;
use Prism\Prism\Streaming\Events\TextDeltaEvent;
use Prism\Prism\Streaming\Events\TextStartEvent;
use Prism\Prism\Streaming\StreamedMessages;
use Prism\Prism\Testing\PrismFake;
use Prism\Prism\Text\PendingRequest;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Streams Gemini text responses with scope guardrails and catalog tools.
 */
final class StreamAssistantReply
{
    public function __construct(
        private BuildStoreSystemPrompt $constructorPrompt,
        private AssistantConversationHistory $historial,
        private AssistantQueryGuardrail $guardrail,
        private SearchCatalogTool $herramientaCatalogo,
    ) {}

    public function __invoke(string $consulta, Session $sesion): StreamedResponse
    {
        $evaluacion = $this->guardrail->evaluar($consulta);

        if (! $evaluacion->permitida) {
            return (new SSEAdapter)($this->flujoRechazo($evaluacion->mensajeRechazo));
        }

        $peticionPrism = $this->construirPeticion($consulta, $sesion, $evaluacion);
        $flujoSeguro = $this->envolverFlujoConErrores($peticionPrism);

        return (new SSEAdapter)(
            $flujoSeguro,
            $peticionPrism,
            function (PendingRequest $solicitud, Collection $eventos) use ($sesion, $consulta): void {
                $this->guardarTurnoDesdeEventos($sesion, $consulta, $eventos);
            },
        );
    }

    private function construirPeticion(
        string $consulta,
        Session $sesion,
        AssistantGuardrailResult $evaluacion,
    ): PendingRequest {
        $modelo = (string) config('prism.providers.gemini.model', 'gemini-3.5-flash-lite');
        $promptSistema = ($this->constructorPrompt)();
        $mensajes = $this->historial->obtenerMensajes($sesion);
        $mensajes[] = new UserMessage($this->enriquecerConsultaConRestricciones($consulta, $evaluacion));

        return Prism::text()
            ->using(Provider::Gemini, $modelo)
            ->withSystemPrompt($promptSistema)
            ->withMessages($mensajes)
            ->withTools([($this->herramientaCatalogo)()])
            ->withMaxSteps(3);
    }

    private function enriquecerConsultaConRestricciones(string $consulta, AssistantGuardrailResult $evaluacion): string
    {
        $notas = [];

        if ($evaluacion->presupuestoMaximo !== null) {
            $notas[] = 'Presupuesto máximo detectado: $'.number_format($evaluacion->presupuestoMaximo, 2, '.', '').' USD.';
        }

        if ($evaluacion->cantidadDeseada !== null) {
            $notas[] = 'Cantidad solicitada: '.$evaluacion->cantidadDeseada.' unidades.';
        }

        if ($notas === []) {
            return $consulta;
        }

        return $consulta."\n[Filtros extraídos: ".implode(' ', $notas).']';
    }

    /**
     * @return Generator<StreamEvent>
     */
    private function flujoRechazo(string $mensajeRechazo): Generator
    {
        $idMensaje = EventID::generate();
        $marcaTiempo = time();

        yield new StreamStartEvent(
            id: EventID::generate(),
            timestamp: $marcaTiempo,
            model: 'guardrail',
            provider: 'gemini',
        );

        yield new StepStartEvent(id: EventID::generate(), timestamp: $marcaTiempo);
        yield new TextStartEvent(id: EventID::generate(), timestamp: $marcaTiempo, messageId: $idMensaje);
        yield new TextDeltaEvent(
            id: EventID::generate(),
            timestamp: $marcaTiempo,
            delta: $mensajeRechazo,
            messageId: $idMensaje,
        );
        yield new TextCompleteEvent(id: EventID::generate(), timestamp: $marcaTiempo, messageId: $idMensaje);
        yield new StepFinishEvent(id: EventID::generate(), timestamp: $marcaTiempo, finishReason: FinishReason::Stop);
        yield new StreamEndEvent(id: EventID::generate(), timestamp: $marcaTiempo, finishReason: FinishReason::Stop);
    }

    /**
     * @return Generator<StreamEvent>
     */
    private function envolverFlujoConErrores(PendingRequest $peticionPrism): Generator
    {
        if ($this->claveGeminiFaltante()) {
            yield $this->crearEventoError('Falta configurar GEMINI_API_KEY en el archivo .env para responder con Gemini.');

            return;
        }

        try {
            yield from $peticionPrism->asStream();
        } catch (Throwable $excepcion) {
            report($excepcion);
            yield $this->crearEventoError($this->mensajeAmigableParaError($excepcion));
        }
    }

    private function mensajeAmigableParaError(Throwable $excepcion): string
    {
        if ($excepcion instanceof PrismRateLimitedException) {
            return 'Gemini alcanzó el límite temporal de solicitudes. Intenta en unos segundos.';
        }

        if ($excepcion instanceof PrismException && $excepcion->getCode() === 404) {
            return 'El modelo configurado en GEMINI_MODEL no está disponible en tu cuenta de Gemini.';
        }

        if ($excepcion instanceof PrismException && in_array($excepcion->getCode(), [401, 403], true)) {
            return 'La clave GEMINI_API_KEY fue rechazada por Google. Revísala en el archivo .env.';
        }

        if ($excepcion instanceof PrismException && $excepcion->getCode() === 400) {
            if (str_contains($excepcion->getMessage(), 'API_KEY')) {
                return 'La clave GEMINI_API_KEY fue rechazada por Google. Revísala en el archivo .env.';
            }

            return 'Gemini rechazó el formato de la solicitud. Revisa los logs para ver el detalle.';
        }

        return 'No pude conectarme con Gemini en este momento. Intenta de nuevo.';
    }

    private function claveGeminiFaltante(): bool
    {
        $proveedor = app(PrismManager::class)->resolve(Provider::Gemini);

        if ($proveedor instanceof PrismFake) {
            return false;
        }

        return blank(config('prism.providers.gemini.api_key'));
    }

    private function crearEventoError(string $mensaje): ErrorEvent
    {
        return new ErrorEvent(
            id: EventID::generate(),
            timestamp: time(),
            errorType: 'provider_error',
            message: $mensaje,
            recoverable: false,
        );
    }

    /**
     * @param  Collection<int, StreamEvent>  $eventos
     */
    private function guardarTurnoDesdeEventos(Session $sesion, string $consulta, Collection $eventos): void
    {
        $mensajesGenerados = StreamedMessages::fromEvents($eventos);
        $textoRespuesta = $this->extraerTextoAsistente($mensajesGenerados);

        if ($textoRespuesta === '') {
            return;
        }

        $this->historial->registrarTurno($sesion, $consulta, $textoRespuesta);
    }

    /**
     * @param  Collection<int, Message>  $mensajes
     */
    private function extraerTextoAsistente(Collection $mensajes): string
    {
        $fragmentos = [];

        foreach ($mensajes as $mensaje) {
            if ($mensaje instanceof AssistantMessage && $mensaje->content !== '') {
                $fragmentos[] = $mensaje->content;
            }
        }

        return implode("\n", $fragmentos);
    }
}
