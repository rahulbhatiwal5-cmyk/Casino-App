<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustPlayerBalanceRequest extends FormRequest
{
    /**
     * Largest single change to a player's balance, so a typo can't add crores of coins.
     */
    public const MAX_ADJUSTMENT = 1000000;

    public const DIRECTION_ADD = 'add';

    public const DIRECTION_DEDUCT = 'deduct';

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
            'direction' => ['required', Rule::in([self::DIRECTION_ADD, self::DIRECTION_DEDUCT])],
            'amount' => ['required', 'integer', 'between:1,'.self::MAX_ADJUSTMENT],
            'note' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * Whether the admin is taking coins away rather than adding them.
     */
    public function isDeduction(): bool
    {
        return $this->validated('direction') === self::DIRECTION_DEDUCT;
    }

    /**
     * The line written in the player's wallet history.
     */
    public function ledgerDescription(): string
    {
        $note = trim((string) $this->validated('note'));

        if ($note !== '') {
            return $note;
        }

        return $this->isDeduction() ? 'Balance deducted by admin' : 'Balance added by admin';
    }
}
