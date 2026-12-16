<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:255'],
            // Induk tidak boleh dirinya sendiri / turunannya (mencegah siklus).
            'parent_id' => ['nullable', 'exists:categories,id', Rule::notIn($category?->descendantIds() ?? [])],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama kategori', 'parent_id' => 'induk kategori', 'description' => 'deskripsi'];
    }
}
