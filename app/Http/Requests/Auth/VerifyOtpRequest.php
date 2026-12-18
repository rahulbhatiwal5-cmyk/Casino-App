<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    /**
     * Any guest waiting for an OTP may verify it.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drop spaces or dashes the player typed between the digits.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'otp' => preg_replace('/\D+/', '', (string) $this->input('otp')),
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
            'otp' => ['required', 'digits:4'],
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
            'otp' => 'OTP',
        ];
    }
}
