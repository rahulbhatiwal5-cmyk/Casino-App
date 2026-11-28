<?php

namespace App\Http\Requests\Admin;

use App\Enums\Symbol;
use App\Game\DiceRoller;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class SetRoundResultRequest extends FormRequest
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
            ->all();
    }

    /**
     * @return Collection<int, Symbol>
     */
    public function dice(): Collection
    {
        return collect($this->validated('dice'))->map(fn (string $face): Symbol => Symbol::from($face));
    }
}
