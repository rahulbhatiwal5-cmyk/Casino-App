<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEarnMoneySettingsRequest extends FormRequest
{
    /**
     * Highest values the admin can set, so a typo can't hand out a fortune.
     */
    public const HIGHEST_SIGNUP_BONUS = 10000;

    public const HIGHEST_DEPOSIT_PERCENT = 100;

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
            'referral_signup_bonus' => ['required', 'integer', 'min:0', 'max:'.self::HIGHEST_SIGNUP_BONUS],
            'referral_deposit_percent' => ['required', 'integer', 'min:0', 'max:'.self::HIGHEST_DEPOSIT_PERCENT],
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
            'referral_signup_bonus' => 'registration reward',
            'referral_deposit_percent' => 'first deposit percent',
        ];
    }
}
