<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlayerRequest extends FormRequest
{
    /**
     * Highest wagering requirement the admin can set, so a typo can't lock a player out of withdrawals forever.
     */
    public const MAX_WAGERING = 10000000;

    /**
     * The admin route group already checks access-admin; repeat it so the request is safe on its own.
     */
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /**
     * Strip spaces and dashes from the mobile number and treat an empty email as none.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => preg_replace('/\D+/', '', (string) $this->input('mobile')),
            'email' => trim((string) $this->input('email')) ?: null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $player */
        $player = $this->route('player');

        return [
            'name' => ['required', 'string', 'max:255'],
            'country_code' => ['required', Rule::in(array_keys(RegisterRequest::COUNTRY_CODES))],
            'mobile' => [
                'required',
                'digits_between:6,15',
                Rule::when($this->input('country_code') === '+91', ['regex:/^[6-9]\d{9}$/']),
                Rule::unique(User::class)->ignore($player),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique(User::class)->ignore($player)],
            'wagering_remaining' => ['required', 'integer', 'min:0', 'max:'.self::MAX_WAGERING],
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
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'mobile.unique' => 'Another account already uses this mobile number.',
            'email.unique' => 'Another account already uses this email.',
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
            'mobile' => 'mobile number',
            'wagering_remaining' => 'wagering left',
        ];
    }
}
