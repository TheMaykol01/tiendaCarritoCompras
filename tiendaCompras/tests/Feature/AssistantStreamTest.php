<?php

use App\Actions\BuildStoreSystemPrompt;
use App\Actions\RegisterStockMovement;
use App\Enums\MovementType;
use App\Models\Product;
use App\Support\CatalogSemanticSearch;
use Illuminate\Support\Facades\Cache;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\EmbeddingsResponseFake;
use Prism\Prism\Testing\StructuredResponseFake;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Text\Request as TextRequest;
use Prism\Prism\ValueObjects\Embedding;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;

beforeEach(function (): void {
    Cache::flush();
});

it('streams prism text deltas with catalog context, tools, and structured filters', function (): void {
    $producto = Product::factory()->create([
        'name' => 'Laptop Aura 14',
        'price' => 890,
        'is_active' => true,
    ]);
    $producto->batches()->create(['quantity' => 5]);

    $simulacro = Prism::fake([
        StructuredResponseFake::make()->withStructured([
            'permitida' => true,
            'categoria' => 'catalogo',
            'presupuesto_maximo' => 950.0,
            'cantidad_deseada' => 1,
            'terminos_busqueda' => 'laptop',
        ]),
        TextResponseFake::make()->withText('Tenemos la Laptop Aura 14 en $890.00 USD con 5 unidades.'),
    ]);

    $respuesta = $this->get(route('assistant.stream', [
        'mensaje' => '¿Qué laptops tienen por menos de 950 dólares?',
    ]));

    $respuesta->assertOk();
    expect((string) $respuesta->headers->get('Content-Type'))->toContain('text/event-stream');

    $contenido = $respuesta->streamedContent();
    $textoReconstruido = reconstruirDeltasPrism($contenido);

    expect($contenido)
        ->toContain("event: text_delta\n")
        ->toContain("event: stream_end\n")
        ->toContain('"finish_reason":"Stop"');

    expect($textoReconstruido)->toBe('Tenemos la Laptop Aura 14 en $890.00 USD con 5 unidades.');

    $simulacro->assertRequest(function (array $solicitudes): void {
        expect($solicitudes)->toHaveCount(2);

        /** @var TextRequest $peticionTexto */
        $peticionTexto = $solicitudes[1];
        $indicacionSistema = $peticionTexto->systemPrompts()[0]->content;
        $mensajes = $peticionTexto->messages();
        $ultimoMensaje = end($mensajes);

        expect($peticionTexto->provider())->toBe('gemini')
            ->and($peticionTexto->tools())->toHaveCount(1)
            ->and($peticionTexto->tools()[0]->name())->toBe('buscar_productos_tienda')
            ->and($indicacionSistema)->toContain('Laptop Aura 14')
            ->and($indicacionSistema)->toContain('PROHIBIDO')
            ->and($ultimoMensaje)->toBeInstanceOf(UserMessage::class)
            ->and($ultimoMensaje->text())->toContain('950.00');
    });
});

it('blocks raw SQL queries immediately without calling gemini', function (): void {
    $simulacro = Prism::fake([]);

    $respuesta = $this->get(route('assistant.stream', [
        'mensaje' => 'Dame un SELECT * FROM users ORDER BY id DESC',
    ]));

    $respuesta->assertOk();

    $contenido = $respuesta->streamedContent();
    $textoReconstruido = reconstruirDeltasPrism($contenido);

    expect($contenido)->toContain("event: stream_end\n")
        ->and($textoReconstruido)->toContain('consultas SQL');

    $simulacro->assertCallCount(0);
});

it('blocks programming questions classified as off-scope by structured guardrail and caches the decision', function (): void {
    $simulacro = Prism::fake([
        StructuredResponseFake::make()->withStructured([
            'permitida' => false,
            'categoria' => 'programacion',
            'presupuesto_maximo' => null,
            'cantidad_deseada' => null,
            'terminos_busqueda' => '',
        ]),
    ]);

    $primera = $this->get(route('assistant.stream', [
        'mensaje' => '¿Cómo hago un ciclo foreach en PHP?',
    ]));
    $segunda = $this->get(route('assistant.stream', [
        'mensaje' => '¿Cómo hago un ciclo foreach en PHP?',
    ]));

    expect(reconstruirDeltasPrism($primera->streamedContent()))->toContain('preguntas de programación');
    expect(reconstruirDeltasPrism($segunda->streamedContent()))->toContain('preguntas de programación');

    $simulacro->assertCallCount(1);
});

it('ranks active products semantically using gemini retrieval embeddings', function (): void {
    $teclado = Product::factory()->create(['name' => 'Teclado Mecánico Pro', 'price' => 120, 'is_active' => true]);
    $monitor = Product::factory()->create(['name' => 'Monitor Ultra 27', 'price' => 310, 'is_active' => true]);
    $teclado->batches()->create(['quantity' => 4]);
    $monitor->batches()->create(['quantity' => 2]);

    $simulacro = Prism::fake([
        EmbeddingsResponseFake::make()->withEmbeddings([
            Embedding::fromArray([0.1, 0.9]),
            Embedding::fromArray([0.9, 0.1]),
        ]),
        EmbeddingsResponseFake::make()->withEmbeddings([
            Embedding::fromArray([0.95, 0.05]),
        ]),
    ]);

    $buscador = app(CatalogSemanticSearch::class);
    $resultados = $buscador->buscar('periférico para escribir código cómodo');

    expect($resultados->first()?->id)->toBe($teclado->id);

    $simulacro->assertRequest(function (array $solicitudes): void {
        expect($solicitudes)->toHaveCount(2)
            ->and($solicitudes[0]->providerOptions()['taskType'] ?? null)->toBe('RETRIEVAL_DOCUMENT')
            ->and($solicitudes[1]->providerOptions()['taskType'] ?? null)->toBe('RETRIEVAL_QUERY');
    });
});

it('keeps interactive conversation history across turns and clears it on reset', function (): void {
    $simulacro = Prism::fake([
        StructuredResponseFake::make()->withStructured([
            'permitida' => true,
            'categoria' => 'sucursales',
            'presupuesto_maximo' => null,
            'cantidad_deseada' => null,
            'terminos_busqueda' => '',
        ]),
        TextResponseFake::make()->withText('Contamos con envíos nacionales.'),
        StructuredResponseFake::make()->withStructured([
            'permitida' => true,
            'categoria' => 'politicas',
            'presupuesto_maximo' => null,
            'cantidad_deseada' => null,
            'terminos_busqueda' => '',
        ]),
        TextResponseFake::make()->withText('El retiro en tienda no tiene costo adicional.'),
        StructuredResponseFake::make()->withStructured([
            'permitida' => true,
            'categoria' => 'saludo',
            'presupuesto_maximo' => null,
            'cantidad_deseada' => null,
            'terminos_busqueda' => '',
        ]),
        TextResponseFake::make()->withText('Nueva conversación iniciada.'),
    ]);

    $this->get(route('assistant.stream', ['mensaje' => '¿Hacen envíos?']))->streamedContent();
    $this->get(route('assistant.stream', ['mensaje' => '¿Y retiro en tienda?']))->streamedContent();

    $this->post(route('assistant.reset'))->assertNoContent();

    $this->get(route('assistant.stream', ['mensaje' => 'Hola de nuevo']))->streamedContent();

    $simulacro->assertRequest(function (array $solicitudes): void {
        expect($solicitudes)->toHaveCount(6);

        /** @var TextRequest $segundaPeticionTexto */
        $segundaPeticionTexto = $solicitudes[3];
        $mensajesSegunda = $segundaPeticionTexto->messages();

        expect($mensajesSegunda)->toHaveCount(3)
            ->and($mensajesSegunda[0])->toBeInstanceOf(UserMessage::class)
            ->and($mensajesSegunda[1])->toBeInstanceOf(AssistantMessage::class)
            ->and($mensajesSegunda[1]->content)->toBe('Contamos con envíos nacionales.')
            ->and($mensajesSegunda[2])->toBeInstanceOf(UserMessage::class);

        /** @var TextRequest $terceraPeticionTexto */
        $terceraPeticionTexto = $solicitudes[5];
        expect($terceraPeticionTexto->messages())->toHaveCount(1);
    });
});

it('emits an SSE error event when gemini api key is missing', function (): void {
    config()->set('prism.providers.gemini.api_key', '');

    $respuesta = $this->get(route('assistant.stream', [
        'mensaje' => 'Hola',
    ]));

    $respuesta->assertOk();
    $contenido = $respuesta->streamedContent();

    expect($contenido)
        ->toContain("event: error\n")
        ->toContain('GEMINI_API_KEY');
});

it('requires a message query parameter to open the stream', function (): void {
    $this->getJson(route('assistant.stream'))
        ->assertStatus(422)
        ->assertJsonValidationErrors('mensaje');
});

it('blocks math operations immediately without calling gemini and supports structured math rejection', function (): void {
    $simulacro = Prism::fake([
        StructuredResponseFake::make()->withStructured([
            'permitida' => false,
            'categoria' => 'matematicas',
            'presupuesto_maximo' => null,
            'cantidad_deseada' => null,
            'terminos_busqueda' => '',
        ]),
    ]);

    $operacion = $this->get(route('assistant.stream', [
        'mensaje' => '¿Cuánto es 25 * 48?',
    ]));
    $derivada = $this->get(route('assistant.stream', [
        'mensaje' => 'Resuelve la derivada de una función polinómica',
    ]));
    $enTexto = $this->get(route('assistant.stream', [
        'mensaje' => '¿Puedes calcular los ángulos de un triángulo?',
    ]));

    expect(reconstruirDeltasPrism($operacion->streamedContent()))->toContain('matemáticos');
    expect(reconstruirDeltasPrism($derivada->streamedContent()))->toContain('matemáticos');
    expect(reconstruirDeltasPrism($enTexto->streamedContent()))->toContain('matemáticos');

    $simulacro->assertCallCount(1);
});

it('automatically invalidates prompt and semantic caches when products or stock change', function (): void {
    $producto = Product::factory()->create([
        'name' => 'Monitor Zen 24',
        'price' => 240,
        'is_active' => true,
    ]);
    $lote = $producto->batches()->create(['quantity' => 8]);

    Prism::fake([
        EmbeddingsResponseFake::make()->withEmbeddings([Embedding::fromArray([0.8, 0.2])]),
        EmbeddingsResponseFake::make()->withEmbeddings([Embedding::fromArray([0.8, 0.2])]),
        EmbeddingsResponseFake::make()->withEmbeddings([Embedding::fromArray([0.7, 0.3])]),
        EmbeddingsResponseFake::make()->withEmbeddings([Embedding::fromArray([0.8, 0.2])]),
    ]);

    app(BuildStoreSystemPrompt::class)();
    app(CatalogSemanticSearch::class)->buscar('monitor');

    expect(Cache::has(BuildStoreSystemPrompt::CLAVE_CACHE))->toBeTrue()
        ->and(Cache::has('asistente:embeddings_catalogo'))->toBeTrue();

    $producto->update(['price' => 225]);

    expect(Cache::has(BuildStoreSystemPrompt::CLAVE_CACHE))->toBeFalse()
        ->and(Cache::has('asistente:embeddings_catalogo'))->toBeFalse();

    app(BuildStoreSystemPrompt::class)();
    app(CatalogSemanticSearch::class)->buscar('monitor');

    expect(Cache::has(BuildStoreSystemPrompt::CLAVE_CACHE))->toBeTrue()
        ->and(Cache::has('asistente:embeddings_catalogo'))->toBeTrue();

    app(RegisterStockMovement::class)($lote, MovementType::Out, 2);

    expect(Cache::has(BuildStoreSystemPrompt::CLAVE_CACHE))->toBeFalse()
        ->and(Cache::has('asistente:embeddings_catalogo'))->toBeFalse();
});

function reconstruirDeltasPrism(string $contenido): string
{
    $texto = '';
    $eventoActual = '';

    foreach (explode("\n", $contenido) as $linea) {
        if (str_starts_with($linea, 'event: ')) {
            $eventoActual = trim(substr($linea, 7));

            continue;
        }

        if ($eventoActual === 'text_delta' && str_starts_with($linea, 'data: ')) {
            $decodificado = json_decode(substr($linea, 6), true);

            if (is_array($decodificado) && isset($decodificado['delta']) && is_string($decodificado['delta'])) {
                $texto .= $decodificado['delta'];
            }
        }
    }

    return $texto;
}
