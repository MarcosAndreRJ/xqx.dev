<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreScreenshotRequest extends FormRequest
{
    public const MAX_KILOBYTES = 5120; // 5 MB por arquivo

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'screenshots' => ['required', 'array', 'min:1', 'max:10'],
            'screenshots.*' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.self::MAX_KILOBYTES,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'screenshots.required' => 'Selecione pelo menos uma imagem.',
            'screenshots.*.mimetypes' => 'Formato não suportado. Envie JPG, PNG ou WebP.',
            'screenshots.*.mimes' => 'Formato não suportado. Envie JPG, PNG ou WebP.',
            'screenshots.*.max' => 'Cada imagem deve ter no máximo 5 MB.',
        ];
    }
}
