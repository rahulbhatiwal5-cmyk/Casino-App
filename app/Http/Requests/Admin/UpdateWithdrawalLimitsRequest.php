<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWithdrawalLimitsRequest extends FormRequest
{
    /**
     * Highest limit the admin can set, so a typo can't make the field useless.
     */
    public const HIGHEST_LIMIT = 10000000;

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
            'min_withdrawal' => ['required', 'integer', 'min:1', 'max:'.self::HIGHEST_LIMIT],
            'max_withdrawal' => ['required', 'integer', 'gte:min_withdrawal', 'max:'.self::HIGHEST_LIMIT],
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
            'max_withdrawal.gte' => 'The maximum withdrawal must be at least the minimum withdrawal.',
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
            'min_withdrawal' => 'minimum withdrawal',
            'max_withdrawal' => 'maximum withdrawal',
        ];
    }
}
