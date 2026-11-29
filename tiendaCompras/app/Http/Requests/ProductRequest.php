<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    /**
     * Any signed-in user may use this form; the panel access is guarded
     * elsewhere by the administrator middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $productoId = $this->route('producto')?->id;

        $reglaCantidadInicial = 'nullable';
        if ($this->isMethod('POST')) {
            $reglaCantidadInicial = 'required';
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'sku')->ignore($productoId),
            ],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(
                    fn ($consulta) => $consulta->where('is_active', true),
                ),
            ],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'initial_quantity' => [
                $reglaCantidadInicial,
                'integer',
                'min:0',
                'max:1000000',
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.unique' => 'Ese SKU ya está registrado en otro producto.',
            'category_id.required' => 'Elige la categoría del producto.',
            'category_id.exists' => 'La categoría ya no está activa en el catálogo.',
            'price.min' => 'El precio no puede ser negativo.',
            'initial_quantity.required' => 'Indica cuántas unidades tiene el producto.',
            'initial_quantity.integer' => 'Las unidades deben ser un número entero.',
            'initial_quantity.min' => 'Las unidades no pueden ser negativas.',
            'initial_quantity.max' => 'La cantidad de unidades es demasiado alta.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
