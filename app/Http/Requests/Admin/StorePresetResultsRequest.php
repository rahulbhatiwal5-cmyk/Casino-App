<?php

namespace App\Http\Requests\Admin;

use App\Enums\Symbol;
use App\Game\DiceRoller;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePresetResultsRequest extends FormRequest
{
    /**
     * Most copies added in one go, so a typo can't add a million rows. Add again for more.
     */
    public const MAX_COPIES = 500;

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
            'dice' => ['required', 'list', 'size:'.DiceRoller::DICE_COUNT],
            'dice.*' => ['required', Rule::enum(Symbol::class)],
            'copies' => ['required', 'integer', 'between:1,'.self::MAX_COPIES],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(range(0, DiceRoller::DICE_COUNT - 1))
            ->mapWithKeys(fn (int $index): array => ["dice.{$index}" => 'die '.($index + 1)])
            ->put('copies', 'number of rounds')
            ->all();
    }

    /**
     * The same dice once for every round asked for.
     *
     * @return list<list<string>>
     */
    public function diceForEachRound(): array
    {
        return array_fill(0, (int) $this->validated('copies'), array_values($this->validated('dice')));
    }
}
