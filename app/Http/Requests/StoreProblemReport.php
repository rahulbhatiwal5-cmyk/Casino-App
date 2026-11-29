<?php

namespace App\Http\Requests;

use App\Enums\ProblemReportCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProblemReport extends FormRequest
{
    /**
     * Only real players send reports.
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
            'category' => ['required', Rule::enum(ProblemReportCategory::class)],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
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
            'category' => 'problem type',
            'message' => 'description',
        ];
    }
}
