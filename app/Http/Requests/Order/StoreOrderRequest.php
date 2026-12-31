<?php

namespace App\Http\Requests\Order;

use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('contact_phone')) {
            $this->merge([
                'contact_phone' => PhoneNormalizer::normalize((string) $this->input('contact_phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'delivery_address' => [
                Rule::requiredIf(fn () => blank($this->user()?->profile?->address)),
                'nullable',
                'string',
                'max:255',
            ],
            'contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+9639\d{8}$/'],
            'payment_method' => ['required', 'string', Rule::in(['cash_on_delivery', 'sham_cash'])],
            'payment_reference' => [
                'nullable',
                'required_if:payment_method,sham_cash',
                'string',
                'max:100',
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.book_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('books', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.return_date' => ['required', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'delivery_address.required' => 'Delivery address is required because your profile does not have one.',
            'idempotency_key.required' => 'Idempotency key is required.',
            'idempotency_key.uuid' => 'Idempotency key must be a valid UUID.',
            'contact_phone.regex' => 'Contact phone must be a valid Syrian mobile number (e.g. 09xxxxxxxx).',
            'payment_reference.required_if' => 'Payment reference is required when paying by ShamCash.',            'items.required' => 'At least one book item is required.',
            'items.min' => 'At least one book item is required.',
            'items.*.book_id.distinct' => 'Duplicate books are not allowed in the same order.',
            'items.*.book_id.exists' => 'One or more selected books do not exist or have been removed.',
            'items.*.return_date.after' => 'Return date must be after today.',
        ];
    }
}
