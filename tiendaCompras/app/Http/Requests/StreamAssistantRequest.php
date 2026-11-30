<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StreamAssistantRequest extends FormRequest
{
    /**
     * Any storefront visitor can query the assistant stream.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for the incoming chat query.
     *
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'mensaje' => ['required', 'string', 'max:600'],
        ];
    }

    /**
     * Validation messages in Spanish.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mensaje.required' => 'Escribe una consulta antes de enviarla.',
            'mensaje.max' => 'La consulta no puede superar los 600 caracteres.',
        ];
    }
}
