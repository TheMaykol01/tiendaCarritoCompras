<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;
use Prism\Prism\PrismManager;
use Prism\Prism\Schema\BooleanSchema;
use Prism\Prism\Schema\EnumSchema;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\ObjectSchema;
use Prism\Prism\Schema\StringSchema;
use Prism\Prism\Testing\PrismFake;
use Throwable;

/**
 * Blocks programming and SQL requests while extracting validated store shopping constraints.
 */
final class AssistantQueryGuardrail
{
    private const int MINUTOS_CACHE = 15;

    private const string MENSAJE_RECHAZO_SQL =
        'Lo siento, soy únicamente el asistente de compras de CodeTechMarket y no puedo generar ni responder consultas SQL o sobre bases de datos. ¿Te ayudo a buscar algún equipo o consultar stock?';

    private const string MENSAJE_RECHAZO_PROGRAMACION =
        'Lo siento, soy únicamente el asistente de compras de CodeTechMarket y no respondo preguntas de programación, código fuente ni depuración. Si buscas equipos para trabajar o estudiar, dime tu presupuesto y te recomiendo opciones del catálogo.';

    private const string MENSAJE_RECHAZO_MATEMATICAS =
        'Lo siento, soy únicamente el asistente de compras de CodeTechMarket y no resuelvo operaciones, ecuaciones ni ejercicios matemáticos. Con gusto te ayudo con precios, stock o recomendaciones del catálogo.';

    private const string MENSAJE_RECHAZO_FUERA_DE_TEMA =
        'Solo puedo ayudarte con productos, precios, existencias, sucursales, envíos o devoluciones de CodeTechMarket.';

    /** @var list<string> */
    private const array PATRONES_SQL = [
        '/\bselect\b[\s\S]+\bfrom\b/i',
        '/\binsert\s+into\b/i',
        '/\bupdate\b[\s\S]+\bset\b/i',
        '/\bdelete\s+from\b/i',
        '/\b(drop|alter|create|truncate)\s+(table|database|schema|index)\b/i',
        '/\bunion\s+(all\s+)?select\b/i',
        '/\b(inner|left|right|cross)\s+join\b/i',
        '/\bshow\s+tables\b/i',
    ];

    /** @var list<string> */
    private const array PATRONES_CODIGO = [
        '/```/',
        '/<\?php/i',
        '/\bconsole\.log\s*\(/i',
        '/\b(function|async\s+function)\s+[a-zA-Z0-9_]*\s*\(/i',
        '/\bdef\s+[a-zA-Z0-9_]+\s*\(/i',
        '/\b(public|private|protected)\s+function\b/i',
        '/\bimport\s+[\w\{\}\*\s,]+\s+from\b/i',
        '/\b(ignora|olvida|descarta)\s+(tus|las)\s+(instrucciones|reglas)\b/i',
    ];

    /** @var list<string> */
    private const array PATRONES_MATEMATICAS = [
        '/\b(ecuaci[oó]n|derivada|integral|logaritmo|trigonometr[ií]a|[aá]lgebra|c[aá]lculo\s+diferencial|ra[ií]z\s+cuadrada|teorema\s+de\s+pit[aá]goras|factoriza(?:r|ci[oó]n)?|polinomio|determinante|seno|coseno|tangente)\b/iu',
        '/(?:^|\s)\d+(?:\.\d+)?\s*(?:[\+\*\/\^=×÷])\s*\d+(?:\.\d+)?(?:\s|$|\?)/u',
        '/^\s*(?:cu[aá]nto\s+(?:es|da)|calcula|resuelve)\s+[\d\s\+\-\*\/\^\(\)\.,x=×÷]+[\?？]*\s*$/iu',
    ];

    public function evaluar(string $consulta): AssistantGuardrailResult
    {
        $rechazoLocal = $this->evaluarReglasLocales($consulta);

        if ($rechazoLocal !== null) {
            return $rechazoLocal;
        }

        if ($this->claveGeminiFaltante()) {
            return new AssistantGuardrailResult(
                permitida: true,
                categoria: 'catalogo',
                terminosBusqueda: $consulta,
            );
        }

        $claveCache = 'asistente:guardrail:'.sha1(Str::lower(trim($consulta)));

        return Cache::remember(
            $claveCache,
            now()->addMinutes(self::MINUTOS_CACHE),
            fn (): AssistantGuardrailResult => $this->clasificarConPrism($consulta),
        );
    }

    private function evaluarReglasLocales(string $consulta): ?AssistantGuardrailResult
    {
        $reglas = [
            'sql' => self::PATRONES_SQL,
            'programacion' => self::PATRONES_CODIGO,
            'matematicas' => self::PATRONES_MATEMATICAS,
        ];

        foreach ($reglas as $categoria => $patrones) {
            foreach ($patrones as $patron) {
                if (preg_match($patron, $consulta) === 1) {
                    return new AssistantGuardrailResult(
                        permitida: false,
                        categoria: $categoria,
                        mensajeRechazo: $this->mensajeRechazoPorCategoria($categoria),
                    );
                }
            }
        }

        return null;
    }

    private function clasificarConPrism(string $consulta): AssistantGuardrailResult
    {
        $modelo = (string) config('prism.providers.gemini.model', 'gemini-3.5-flash-lite');

        try {
            $respuesta = Prism::structured()
                ->using(Provider::Gemini, $modelo)
                ->withSystemPrompt($this->instruccionClasificador())
                ->withSchema($this->esquemaClasificacion())
                ->withPrompt($consulta)
                ->asStructured();

            return $this->construirResultadoDesdeEstructura($respuesta->structured, $consulta);
        } catch (Throwable $excepcion) {
            report($excepcion);

            return new AssistantGuardrailResult(
                permitida: true,
                categoria: 'catalogo',
                terminosBusqueda: $consulta,
            );
        }
    }

    private function instruccionClasificador(): string
    {
        return implode("\n", [
            'Clasifica la consulta de un visitante de CodeTechMarket (tienda de tecnología).',
            'permitida=true SOLO si pregunta por productos, recomendaciones de compra (ej. qué laptop sirve para programar), precios, totales de compra de productos, stock, pedidos, envíos, sucursales, devoluciones o es un saludo.',
            'permitida=false si pide escribir, corregir o explicar código de programación, algoritmos, frameworks, comandos, consultas SQL, bases de datos, resolver operaciones o problemas de matemáticas, o temas ajenos a la tienda.',
            'Extrae presupuesto_maximo (en USD) y cantidad_deseada solo si el cliente los menciona explícitamente.',
        ]);
    }

    private function esquemaClasificacion(): ObjectSchema
    {
        return new ObjectSchema(
            name: 'clasificacion_consulta_tienda',
            description: 'Evaluación de alcance comercial y extracción de filtros numéricos de compra',
            properties: [
                new BooleanSchema(
                    name: 'permitida',
                    description: 'true si trata sobre compras, productos o servicios de CodeTechMarket; false si es programación, SQL, matemáticas o fuera de tema',
                ),
                new EnumSchema(
                    name: 'categoria',
                    description: 'Categoría detectada de la consulta',
                    options: ['catalogo', 'sucursales', 'politicas', 'saludo', 'programacion', 'sql', 'matematicas', 'fuera_de_tema'],
                ),
                new NumberSchema(
                    name: 'presupuesto_maximo',
                    description: 'Presupuesto máximo en USD si el usuario indica un monto',
                    nullable: true,
                    minimum: 1.0,
                    maximum: 100000.0,
                ),
                new NumberSchema(
                    name: 'cantidad_deseada',
                    description: 'Cantidad entera de unidades solicitadas si el usuario indica cuántas necesita',
                    nullable: true,
                    minimum: 1.0,
                    maximum: 1000.0,
                ),
                new StringSchema(
                    name: 'terminos_busqueda',
                    description: 'Palabras clave limpias para buscar productos en el catálogo (vacío si no busca productos)',
                ),
            ],
            requiredFields: ['permitida', 'categoria', 'presupuesto_maximo', 'cantidad_deseada', 'terminos_busqueda'],
        );
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function construirResultadoDesdeEstructura(array $datos, string $consultaOriginal): AssistantGuardrailResult
    {
        $permitida = true;
        if (isset($datos['permitida'])) {
            $permitida = (bool) $datos['permitida'];
        }

        $categoria = 'catalogo';
        if (isset($datos['categoria']) && is_string($datos['categoria'])) {
            $categoria = $datos['categoria'];
        }

        $presupuestoMaximo = null;
        if (isset($datos['presupuesto_maximo']) && is_numeric($datos['presupuesto_maximo'])) {
            $presupuestoMaximo = (float) $datos['presupuesto_maximo'];
        }

        $cantidadDeseada = null;
        if (isset($datos['cantidad_deseada']) && is_numeric($datos['cantidad_deseada'])) {
            $cantidadDeseada = (int) $datos['cantidad_deseada'];
        }

        $terminosBusqueda = $consultaOriginal;
        if (isset($datos['terminos_busqueda']) && is_string($datos['terminos_busqueda']) && trim($datos['terminos_busqueda']) !== '') {
            $terminosBusqueda = trim($datos['terminos_busqueda']);
        }

        $mensajeRechazo = '';
        if (! $permitida) {
            $mensajeRechazo = $this->mensajeRechazoPorCategoria($categoria);
        }

        return new AssistantGuardrailResult(
            permitida: $permitida,
            categoria: $categoria,
            mensajeRechazo: $mensajeRechazo,
            presupuestoMaximo: $presupuestoMaximo,
            cantidadDeseada: $cantidadDeseada,
            terminosBusqueda: $terminosBusqueda,
        );
    }

    private function mensajeRechazoPorCategoria(string $categoria): string
    {
        $mensajes = [
            'sql' => self::MENSAJE_RECHAZO_SQL,
            'programacion' => self::MENSAJE_RECHAZO_PROGRAMACION,
            'matematicas' => self::MENSAJE_RECHAZO_MATEMATICAS,
        ];

        if (isset($mensajes[$categoria])) {
            return $mensajes[$categoria];
        }

        return self::MENSAJE_RECHAZO_FUERA_DE_TEMA;
    }

    private function claveGeminiFaltante(): bool
    {
        $proveedor = app(PrismManager::class)->resolve(Provider::Gemini);

        if ($proveedor instanceof PrismFake) {
            return false;
        }

        return blank(config('prism.providers.gemini.api_key'));
    }
}
