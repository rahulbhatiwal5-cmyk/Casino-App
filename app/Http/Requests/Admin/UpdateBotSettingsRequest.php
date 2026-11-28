<?php

namespace App\Http\Requests\Admin;

use App\Enums\Symbol;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateBotSettingsRequest extends FormRequest
{
    private const MAX_BOTS_PER_SLOT = 1000;

    private const MAX_SYMBOL_WEIGHT = 100;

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
            'is_enabled' => ['required', 'boolean'],
            'bots_per_time_slot' => ['required', 'list', 'size:'.count(config('game.bots.time_slots'))],
            'bots_per_time_slot.*' => ['required', 'array:min,max'],
            'bots_per_time_slot.*.min' => ['required', 'integer', 'min:0', 'max:'.self::MAX_BOTS_PER_SLOT],
            'bots_per_time_slot.*.max' => ['required', 'integer', 'gte:bots_per_time_slot.*.min', 'max:'.self::MAX_BOTS_PER_SLOT],
            'min_bet_amount' => ['required', 'integer', 'min:'.config('game.min_bet')],
            'max_bet_amount' => ['required', 'integer', 'gte:min_bet_amount', 'max:1000000'],
            'max_bets_per_bot' => ['required', 'integer', 'between:1,'.config('game.max_bets_per_round')],
            'symbol_weights' => ['required', 'array:'.implode(',', Symbol::values()), 'required_array_keys:'.implode(',', Symbol::values())],
            'symbol_weights.*' => ['required', 'integer', 'min:0', 'max:'.self::MAX_SYMBOL_WEIGHT],
        ];
    }

    /**
     * At least one symbol must be allowed, or bots could never bet.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('symbol_weights*')) {
                    return;
                }

                if (array_sum($this->input('symbol_weights')) === 0) {
                    $validator->errors()->add('symbol_weights', 'Give at least one symbol a weight above 0.');
                }
            },
        ];
    }

    /**
     * The validated settings with every number as an integer, ready to store.
     *
     * @return array{is_enabled: bool, bots_per_time_slot: list<array{min: int, max: int}>, min_bet_amount: int, max_bet_amount: int, max_bets_per_bot: int, symbol_weights: array<string, int>}
     */
    public function settings(): array
    {
        $validated = $this->validated();

        return [
            'is_enabled' => (bool) $validated['is_enabled'],
            'bots_per_time_slot' => array_map(
                fn (array $range): array => ['min' => (int) $range['min'], 'max' => (int) $range['max']],
                $validated['bots_per_time_slot'],
            ),
            'min_bet_amount' => (int) $validated['min_bet_amount'],
            'max_bet_amount' => (int) $validated['max_bet_amount'],
            'max_bets_per_bot' => (int) $validated['max_bets_per_bot'],
            'symbol_weights' => array_map(intval(...), $validated['symbol_weights']),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $slotAttributes = collect(config('game.bots.time_slots'))->flatMap(fn (array $slot, int $index): array => [
            "bots_per_time_slot.{$index}.min" => "minimum bots for {$slot['from']}–{$slot['to']}s",
            "bots_per_time_slot.{$index}.max" => "maximum bots for {$slot['from']}–{$slot['to']}s",
        ]);

        $symbolAttributes = collect(Symbol::cases())->mapWithKeys(fn (Symbol $symbol): array => [
            "symbol_weights.{$symbol->value}" => "{$symbol->label()} weight",
        ]);

        return [
            ...$slotAttributes,
            'min_bet_amount' => 'minimum bot bet',
            'max_bet_amount' => 'maximum bot bet',
            'max_bets_per_bot' => 'bets per bot',
            ...$symbolAttributes,
        ];
    }
}
