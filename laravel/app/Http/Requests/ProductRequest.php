<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // o grupo de rotas já exige login e troca de senha.
    }

    /**
     * Gera o slug a partir do nome quando o campo vier vazio e normaliza o que for digitado.
     */
    protected function prepareForValidation(): void
    {
        $slug = is_string($this->input('slug')) ? trim($this->input('slug')) : '';
        $name = is_string($this->input('name')) ? trim($this->input('name')) : '';

        $this->merge([
            'slug' => Str::slug($slug !== '' ? $slug : $name),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:100000'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['required', Rule::in([
                Product::STATUS_PUBLISHED,
                Product::STATUS_SOON,
                Product::STATUS_DRAFT,
            ])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do produto.',
            'slug.required' => 'Informe um nome ou um slug para gerar a URL.',
            'slug.unique' => 'Já existe um produto com este slug.',
            'color.regex' => 'A cor deve estar no formato #RRGGBB.',
            'status.in' => 'Status inválido.',
        ];
    }
}
