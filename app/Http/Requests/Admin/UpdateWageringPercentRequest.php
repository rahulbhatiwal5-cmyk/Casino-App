<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWageringPercentRequest extends FormRequest
{
    /**
     * Highest percent the admin can set (10 times the deposit), so a typo can't lock players out of withdrawals.
     */
    public const HIGHEST_PERCENT = 1000;

    /**
     * The admin route group already checks access-admin; repeat it so the request is safe on its own.
     */
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'wagering_percent' => ['required', 'integer', 'min:0', 'max:'.self::HIGHEST_PERCENT],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'wagering_percent' => 'wagering percent',
        ];
    }
}
