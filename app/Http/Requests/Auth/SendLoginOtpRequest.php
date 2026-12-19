<?php

namespace App\Http\Requests\Auth;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SendLoginOtpRequest extends FormRequest
{
    /**
     * Logging in with an OTP is open to every guest.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Strip formatting and any dial code the player typed (e.g. "+91 98765-43210").
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => LoginRequest::nationalMobileNumber((string) $this->input('mobile')),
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
            'mobile' => [
                'required',
                'digits_between:6,15',
                Rule::exists(User::class, 'mobile')->where('is_bot', false),
            ],
        ];
    }

    /**
     * A blocked player gets no OTP.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->player()->isBlocked()) {
                    $validator->errors()->add('mobile', EnsureAccountIsActive::BLOCKED_MESSAGE);
                }
            },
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
            'mobile.exists' => 'No account uses this mobile number. Please register first.',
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
            'mobile' => 'mobile number',
        ];
    }

    /**
     * The player who owns the mobile number.
     */
    public function player(): User
    {
        return User::query()->players()->where('mobile', $this->input('mobile'))->firstOrFail();
    }
}
