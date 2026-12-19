<?php

namespace App\Http\Requests;

use App\Enums\WithdrawalMethod;
use App\Models\GameSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
     * Strip spaces, lower-case the UPI ID and upper-case the IFSC code.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'upi_id' => strtolower(preg_replace('/\s+/', '', (string) $this->input('upi_id'))),
            'bank_account_name' => preg_replace('/\s+/', ' ', trim((string) $this->input('bank_account_name'))),
            'bank_account_number' => preg_replace('/\s+/', '', (string) $this->input('bank_account_number')),
            'bank_ifsc' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('bank_ifsc'))),
        ]);
    }

    /**
     * Get the validation rules that apply to the request. Only the chosen method's fields are kept.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...self::stepOneRules(),
            'upi_id' => ['exclude_unless:method,upi', 'required', 'string', 'max:60', 'regex:/^[a-z0-9._-]{2,40}@[a-z]{2,20}$/'],
            'upi_qr' => ['exclude_unless:method,upi', 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=100,min_height=100'],
            'bank_account_name' => ['exclude_unless:method,bank', 'required', 'string', 'max:60', 'regex:/^[A-Za-z][A-Za-z .]{1,59}$/'],
            'bank_account_number' => ['exclude_unless:method,bank', 'required', 'digits_between:9,18'],
            'bank_ifsc' => ['exclude_unless:method,bank', 'required', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
        ];
    }

    /**
     * Rules for the amount (within the admin's withdrawal limits) and method, shared with the withdraw page's "Next" step so both check the same things.
     *
     * @return array<string, array<mixed>>
     */
    public static function stepOneRules(): array
    {
        $settings = GameSetting::current();

        return [
            'amount' => ['required', 'integer', 'between:'.$settings->min_withdrawal.','.$settings->max_withdrawal],
            'method' => ['required', Rule::enum(WithdrawalMethod::class)],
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
            'method.required' => 'Choose UPI or bank account.',
            'upi_id.regex' => 'Enter a UPI ID like yourname@demo.',
            'bank_account_name.regex' => 'Use only letters, spaces and dots in the name.',
            'bank_ifsc.regex' => 'Enter an 11 character IFSC code like DEMO0123456.',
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
            'upi_qr' => 'QR image',
            'bank_account_name' => 'account holder name',
            'bank_account_number' => 'account number',
            'bank_ifsc' => 'IFSC code',
        ];
    }
}
