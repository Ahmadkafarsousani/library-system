<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_name_arabic' => [
                'nullable',
                'string',
                'max:255',
                'required_without:category_name_english',
                Rule::unique('categories', 'category_name_arabic'),
            ],
            'category_name_english' => [
                'nullable',
                'string',
                'max:255',
                'required_without:category_name_arabic',
                Rule::unique('categories', 'category_name_english'),
            ],
        ];
    }
}
