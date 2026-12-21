<?php

namespace App\Http\Requests;

use App\Models\Coupon;
use App\Models\DepositRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
     * Strip the spaces people often copy along with a UTR number, and write coupon codes in capitals.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'utr' => preg_replace('/\s+/', '', (string) $this->input('utr')),
            'coupon' => filled($this->input('coupon')) ? Coupon::normalizeCode((string) $this->input('coupon')) : null,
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
            'coupon' => self::couponRules(),
        ];
    }

    /**
     * Check that the amount is high enough for the chosen coupon.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => self::ensureCouponFitsAmount($validator)];
    }

    /**
     * Rules for the optional coupon code, shared with the wallet's "Next" step.
     *
     * @return list<mixed>
     */
    public static function couponRules(): array
    {
        return ['nullable', 'string', 'max:20', Rule::exists(Coupon::class, 'code')->where('is_active', true)];
    }

    /**
     * Add an error when the amount is below the coupon's minimum, e.g. ₹500 with a "₹1,000 or more" coupon.
     */
    public static function ensureCouponFitsAmount(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['amount', 'coupon'])) {
            return;
        }

        $data = $validator->getData();
        $coupon = Coupon::findActiveByCode($data['coupon'] ?? null);

        if ($coupon && ! $coupon->appliesTo((int) $data['amount'])) {
            $validator->errors()->add('coupon', "Coupon {$coupon->code} needs at least ₹".number_format($coupon->min_amount).'. Add more or remove the coupon.');
        }
    }

    /**
     * The usable coupon the player picked, or null for none.
     */
    public function coupon(): ?Coupon
    {
        return Coupon::findActiveByCode($this->validated('coupon'));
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
            'coupon.exists' => 'This coupon is not available any more.',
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
