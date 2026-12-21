<?php

namespace App\Http\Requests\Admin;

use App\Enums\Symbol;
use App\Game\DiceRoller;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Many different preset results at once: one round per line, the dice separated by commas,
 * e.g. "Chidi, Taj, Lal Paan". Symbol names or values work, in any letter case.
 */
class BulkStorePresetResultsRequest extends FormRequest
{
    public const MAX_LINES = 1000;

    /**
     * @var list<list<string>>
     */
    private array $parsedRounds = [];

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
            'lines' => ['required', 'string', 'max:100000'],
        ];
    }

    /**
     * Read every line into dice, reporting the first lines that don't make sense.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $this->string('lines')->toString())), fn (string $line): bool => $line !== ''));

                if (count($lines) > self::MAX_LINES) {
                    $validator->errors()->add('lines', 'Add at most '.self::MAX_LINES.' rounds at once. Add the rest in another go.');

                    return;
                }

                foreach ($lines as $index => $line) {
                    $dice = $this->parseLine($line);

                    if ($dice === null) {
                        $validator->errors()->add('lines', 'Line '.($index + 1).' ("'.Str::limit($line, 40).'") needs exactly '.DiceRoller::DICE_COUNT.' symbols from: '.collect(Symbol::cases())->map->label()->implode(', ').'.');

                        return;
                    }

                    $this->parsedRounds[] = $dice;
                }

                if ($this->parsedRounds === []) {
                    $validator->errors()->add('lines', 'Write at least one round.');
                }
            },
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['lines' => 'rounds list'];
    }

    /**
     * @return list<list<string>>
     */
    public function diceForEachRound(): array
    {
        return $this->parsedRounds;
    }

    /**
     * "Chidi, taj, lal paan" becomes ['chidi', 'taj', 'lal-paan'], or null when it isn't three known symbols.
     *
     * @return list<string>|null
     */
    private function parseLine(string $line): ?array
    {
        $names = array_map('trim', explode(',', $line));

        if (count($names) !== DiceRoller::DICE_COUNT) {
            return null;
        }

        $dice = [];

        foreach ($names as $name) {
            $symbol = $this->symbolNamed($name);

            if ($symbol === null) {
                return null;
            }

            $dice[] = $symbol->value;
        }

        return $dice;
    }

    private function symbolNamed(string $name): ?Symbol
    {
        $normalised = preg_replace('/[^a-z]/', '', strtolower($name));

        foreach (Symbol::cases() as $symbol) {
            if ($normalised === preg_replace('/[^a-z]/', '', strtolower($symbol->label()))) {
                return $symbol;
            }
        }

        return null;
    }
}
