<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Dial codes offered on the registration form, keyed by code.
     *
     * @var array<string, string>
     */
    public const COUNTRY_CODES = [
        '+91' => 'India',
        '+977' => 'Nepal',
        '+880' => 'Bangladesh',
        '+94' => 'Sri Lanka',
        '+971' => 'UAE',
        '+44' => 'United Kingdom',
        '+1' => 'USA / Canada',
    ];

    /**
     * Registration is open to every guest.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise the mobile number and email before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => preg_replace('/\D+/', '', (string) $this->input('mobile')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'referral_code' => strtoupper(trim((string) $this->input('referral_code'))) ?: null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'country_code' => ['required', Rule::in(array_keys(self::COUNTRY_CODES))],
            'mobile' => [
                'required',
                'digits_between:6,15',
                Rule::when($this->input('country_code') === '+91', ['regex:/^[6-9]\d{9}$/']),
                Rule::unique(User::class),
            ],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
            'referral_code' => [
                'nullable',
                'string',
                Rule::exists(User::class, 'referral_code')->where('is_bot', false),
            ],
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
            'mobile.unique' => 'This mobile number is already registered.',
            'email.unique' => 'This email is already registered.',
            'referral_code.exists' => 'This invite code is not valid. Check it or leave it empty.',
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
            'name' => 'full name',
            'mobile' => 'mobile number',
            'email' => 'email address',
            'referral_code' => 'invite code',
        ];
    }
}
