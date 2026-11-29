<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWithdrawalRequest extends FormRequest
{
    /**
     * Only real players withdraw.
     */
    public function authorize(): bool
    {
        return ! $this->user()->is_bot;
    }

    /**
     * Trim stray spaces and lower-case the UPI ID.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'upi_id' => strtolower(preg_replace('/\s+/', '', (string) $this->input('upi_id'))),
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
            'amount' => ['required', 'integer', 'between:'.config('game.min_withdrawal').','.config('game.max_withdrawal')],
            'upi_id' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9._-]{2,40}@[a-z]{2,20}$/'],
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
            'upi_id.regex' => 'Enter a UPI ID like yourname@demo.',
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
            'upi_id' => 'UPI ID',
        ];
    }
}
