<?php

namespace App\Http\Requests\Tenancy;

use App\Enums\Currency;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Authorization is handled by the route's "can:tenant.update" middleware.
 */
class UpdateTenantRequest extends FormRequest
{
    /** 100% in basis points. */
    public const MAX_TAX_RATE = 10000;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'tax_rate' => ['required', 'integer', 'between:0,'.self::MAX_TAX_RATE],
        ];
    }
}
