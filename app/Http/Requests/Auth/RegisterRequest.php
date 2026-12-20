<?php

namespace App\Http\Requests\Auth;

use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge([
                'phone' => PhoneNormalizer::normalize((string) $this->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'phone'    => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8','confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex'  => 'The phone number format is incorrect; please use an international format, such as +9639xxxxxxxx, or a local format, such as 09xxxxxxxx..',
            'phone.unique' => 'The phone number is already registered.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }
}
