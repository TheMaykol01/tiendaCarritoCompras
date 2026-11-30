<?php

namespace App\Http\Controllers;

use App\Actions\StreamAssistantReply;
use App\Http\Requests\StreamAssistantRequest;
use App\Support\AssistantConversationHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssistantStreamController extends Controller
{
    /**
     * Stream the Gemini assistant response using Prism Server-Sent Events.
     */
    public function stream(StreamAssistantRequest $peticion, StreamAssistantReply $flujoAsistente): StreamedResponse
    {
        $consulta = trim((string) $peticion->validated('mensaje'));

        return $flujoAsistente($consulta, $peticion->session());
    }

    /**
     * Clear the interactive assistant conversation stored in the user session.
     */
    public function reset(Request $peticion, AssistantConversationHistory $historial): Response
    {
        $historial->limpiar($peticion->session());

        return response()->noContent();
    }
}
