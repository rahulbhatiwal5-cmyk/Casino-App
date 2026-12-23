<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends FormRequest
{
    /**
     * The admin route group already checks access-admin; repeat it so the request is safe on its own.
     */
    public function authorize(): bool
    {
        return $this->user()->can('access-admin');
    }

    /**
     * Codes are saved in capitals without spaces, so "bonus 200" becomes "BONUS200".
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Coupon::normalizeCode((string) $this->input('code')),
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
            'code' => ['required', 'string', 'alpha_num:ascii', 'min:3', 'max:20', Rule::unique(Coupon::class)],
            'min_amount' => ['required', 'integer', 'between:'.config('game.min_deposit').','.config('game.max_deposit')],
            'bonus_amount' => ['required', 'integer', 'between:1,'.config('game.max_deposit')],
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
            'code.alpha_num' => 'The coupon code may only have letters and numbers.',
            'code.unique' => 'A coupon with this code already exists.',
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
            'code' => 'coupon code',
            'min_amount' => 'minimum add amount',
            'bonus_amount' => 'bonus',
        ];
    }
}
