<?php

namespace App\Http\Requests\Admin;

use App\Enums\ResultMode;
use App\Game\Modes\NewPlayerWinStrategy;
use App\Models\GameMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGameModesRequest extends FormRequest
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
        $modeKeys = array_map(fn (ResultMode $mode): string => $mode->value, ResultMode::cases());
        $modeCount = count($modeKeys);

        return [
            'modes' => ['required', 'array:'.implode(',', $modeKeys), 'required_array_keys:'.implode(',', $modeKeys)],
            'modes.*.is_enabled' => ['required', 'boolean'],
            'modes.*.priority' => ['required', 'integer', 'between:1,'.$modeCount, 'distinct'],
            'modes.'.ResultMode::NewPlayerWin->value.'.winning_rounds' => ['required', 'integer', 'between:1,'.NewPlayerWinStrategy::MAX_WINNING_ROUNDS],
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
            'modes.*.priority.distinct' => 'Give every mode a different priority number.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['modes.'.ResultMode::NewPlayerWin->value.'.winning_rounds' => 'winning rounds for new players'];

        foreach (ResultMode::cases() as $mode) {
            $attributes["modes.{$mode->value}.priority"] = "{$mode->label()} priority";
            $attributes["modes.{$mode->value}.is_enabled"] = "{$mode->label()} on / off";
        }

        return $attributes;
    }

    /**
     * The new switch, priority and settings for one mode.
     *
     * @return array{is_enabled: bool, priority: int, settings: array<string, int>}
     */
    public function attributesFor(GameMode $gameMode): array
    {
        $input = $this->validated('modes')[$gameMode->mode->value];

        return [
            'is_enabled' => (bool) $input['is_enabled'],
            'priority' => (int) $input['priority'],
            'settings' => array_map('intval', array_intersect_key($input, $gameMode->mode->defaultSettings())) + $gameMode->mode->defaultSettings(),
        ];
    }
}
