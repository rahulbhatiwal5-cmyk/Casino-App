<?php

namespace App\Http\Requests;

use App\Models\DepositRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepositRequest extends FormRequest
{
    /**
     * Only real players add money.
     */
    public function authorize(): bool
    {
        return ! $this->user()->is_bot;
    }

    /**
     * Strip the spaces people often copy along with a UTR number.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'utr' => preg_replace('/\s+/', '', (string) $this->input('utr')),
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
            'amount' => self::amountRules(),
            'utr' => ['required', 'digits:12', Rule::unique(DepositRequest::class)],
        ];
    }

    /**
     * Rules for the amount, shared with the wallet's "Next" step so both check the same limits.
     *
     * @return list<string>
     */
    public static function amountRules(): array
    {
        return ['required', 'integer', 'between:'.config('game.min_deposit').','.config('game.max_deposit')];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'utr.digits' => 'The UTR number must be exactly 12 digits.',
            'utr.unique' => 'This UTR number has already been submitted.',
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
            'utr' => 'UTR number',
        ];
    }
}
