<?php

namespace App\Http\Requests\Book;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->request->remove('reserved_quantity');
    }

    public function rules(): array
    {
        return [
            'book_title' => ['sometimes', 'required', 'string', 'max:255'],
            'author_name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'decimal:0,2'],
            'available_quantity' => ['sometimes', 'required', 'integer', 'min:0'],
            'category_ids' => ['sometimes', 'required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'cover_image' => ['sometimes', 'nullable', 'image', 'max:2048'],
        ];
    }
}
