<?php

namespace App\Http\Requests;

use App\Enums\Symbol;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceBetRequest extends FormRequest
{
    /**
     * Only real players bet through HTTP; bots bet from the game loop.
     */
    public function authorize(): bool
    {
        return ! $this->user()->is_bot;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'symbol' => ['required', Rule::enum(Symbol::class)],
            'amount' => ['required', 'integer', 'min:'.config('game.min_bet')],
        ];
    }
}
