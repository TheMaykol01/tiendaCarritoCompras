<?php

namespace App\Support;

/**
 * Typed result returned by the assistant scope guardrail and structured intent classifier.
 */
final readonly class AssistantGuardrailResult
{
    public function __construct(
        public bool $permitida,
        public string $categoria,
        public string $mensajeRechazo = '',
        public ?float $presupuestoMaximo = null,
        public ?int $cantidadDeseada = null,
        public string $terminosBusqueda = '',
    ) {}
}
