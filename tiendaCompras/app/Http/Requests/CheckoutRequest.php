<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /**
     * Guest buyers must identify themselves; signed-in users skip the fields.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The validation rules for completing a purchase.
     *
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        $reglaInvitado = 'nullable';
        if ($this->user() === null) {
            $reglaInvitado = 'required';
        }

        return [
            'customer_name' => [$reglaInvitado, 'string', 'max:255'],
            'customer_email' => [$reglaInvitado, 'string', 'email', 'max:255'],
        ];
    }

    /**
     * The error messages shown in Spanish.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Indica tu nombre para completar el pedido.',
            'customer_email.required' => 'Indica tu correo para completar el pedido.',
            'customer_email.email' => 'Ese correo no es válido.',
        ];
    }
}
