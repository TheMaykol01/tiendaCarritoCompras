<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;
use Prism\Prism\Contracts\Message;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;

/**
 * Stores and reconstructs interactive assistant turns inside the user session.
 */
final class AssistantConversationHistory
{
    private const string CLAVE_SESION = 'asistente_historial';

    private const int MAXIMO_MENSAJES = 20;

    /**
     * @return list<Message>
     */
    public function obtenerMensajes(Session $sesion): array
    {
        $turnosGuardados = $sesion->get(self::CLAVE_SESION, []);

        if (! is_array($turnosGuardados)) {
            return [];
        }

        $mensajes = [];

        foreach ($turnosGuardados as $turno) {
            $mensaje = $this->convertirTurnoAMensaje($turno);

            if ($mensaje !== null) {
                $mensajes[] = $mensaje;
            }
        }

        return $mensajes;
    }

    public function registrarTurno(Session $sesion, string $consultaUsuario, string $respuestaAsistente): void
    {
        $respuestaLimpia = trim($respuestaAsistente);

        if ($respuestaLimpia === '') {
            return;
        }

        $historial = $sesion->get(self::CLAVE_SESION, []);

        if (! is_array($historial)) {
            $historial = [];
        }

        $historial[] = ['rol' => 'usuario', 'contenido' => $consultaUsuario];
        $historial[] = ['rol' => 'asistente', 'contenido' => $respuestaLimpia];

        $historialRecortado = array_slice($historial, -self::MAXIMO_MENSAJES);

        $sesion->put(self::CLAVE_SESION, $historialRecortado);
        $sesion->save();
    }

    public function limpiar(Session $sesion): void
    {
        $sesion->forget(self::CLAVE_SESION);
        $sesion->save();
    }

    private function convertirTurnoAMensaje(mixed $turno): ?Message
    {
        if (! is_array($turno)) {
            return null;
        }

        $rol = $turno['rol'] ?? null;
        $contenido = $turno['contenido'] ?? null;

        if (! is_string($rol) || ! is_string($contenido) || trim($contenido) === '') {
            return null;
        }

        if ($rol === 'usuario') {
            return new UserMessage($contenido);
        }

        if ($rol === 'asistente') {
            return new AssistantMessage($contenido);
        }

        return null;
    }
}
