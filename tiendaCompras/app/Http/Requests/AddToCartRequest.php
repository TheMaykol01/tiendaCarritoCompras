<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
{
    /**
     * The route is protected by the auth middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The validation rules for adding a product to the cart.
     *
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(
                    fn (Builder $consulta) => $consulta->where('is_active', true),
                ),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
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
            'product_id.exists' => 'El producto ya no está disponible en el catálogo.',
            'quantity.required' => 'Indica la cantidad que quieres agregar.',
            'quantity.min' => 'La cantidad mínima es 1.',
            'quantity.max' => 'La cantidad máxima por producto es 99.',
        ];
    }
}
