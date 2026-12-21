<?php

namespace App\Http\Requests\Admin;

use App\Enums\Symbol;
use App\Game\DiceRoller;
use App\Models\Round;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pin dice to a particular future round number, optionally for several rounds in a row from it.
 */
class SchedulePresetResultsRequest extends FormRequest
{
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
            'round_number' => ['required', 'integer', 'min:'.$this->firstFutureRoundNumber()],
            'copies' => ['required', 'integer', 'between:1,'.StorePresetResultsRequest::MAX_COPIES],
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
            'round_number.min' => 'Pick a round that has not started yet: #:min or later. Use the Control page for the running round.',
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
            ->put('round_number', 'round number')
            ->put('copies', 'number of rounds')
            ->all();
    }

    /**
     * The round numbers to pin the dice to: the chosen one and the ones right after it.
     *
     * @return list<int>
     */
    public function roundNumbers(): array
    {
        $firstRoundNumber = (int) $this->validated('round_number');

        return range($firstRoundNumber, $firstRoundNumber + (int) $this->validated('copies') - 1);
    }

    /**
     * @return list<string>
     */
    public function dice(): array
    {
        return array_values($this->validated('dice'));
    }

    /**
     * Rounds are numbered in the order they open, so the next one gets the highest number so far plus one.
     */
    private function firstFutureRoundNumber(): int
    {
        return (int) Round::query()->max('id') + 1;
    }
}
