<?php

namespace App\Http\Requests\Tenancy;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantLogoRequest extends FormRequest
{
    /**
     * Maximum upload size in kilobytes.
     */
    public const MAX_KILOBYTES = 2048;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'logo' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.self::MAX_KILOBYTES,
                'dimensions:max_width=4000,max_height=4000',
            ],
        ];
    }
}
