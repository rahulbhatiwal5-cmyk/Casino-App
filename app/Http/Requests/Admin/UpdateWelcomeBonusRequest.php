<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWelcomeBonusRequest extends FormRequest
{
    /**
     * Highest bonus the admin can set, so a typo can't hand every new player a fortune.
     */
    public const HIGHEST_BONUS = 100000;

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
            'welcome_bonus' => ['required', 'integer', 'min:0', 'max:'.self::HIGHEST_BONUS],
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
            'welcome_bonus' => 'welcome bonus',
        ];
    }
}
