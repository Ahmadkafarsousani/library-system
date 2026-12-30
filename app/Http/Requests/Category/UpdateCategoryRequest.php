<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category=$this->route('category');
        return [
            'category_name_arabic' => [
                'nullable',
                'string',
                'max:255',
                'required_without:category_name_english',
                Rule::unique('categories', 'category_name_arabic')->ignore($category),
            ],
            'category_name_english' => [
                'nullable',
                'string',
                'max:255',
                'required_without:category_name_arabic',
                Rule::unique('categories', 'category_name_english')->ignore($category),
            ],
        ];
    }
}
