<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryStatus;
use App\Models\ExpenseCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $category = $this->route('category');

        if ($category instanceof ExpenseCategory) {
            return (bool) $this->user()?->can('update', $category);
        }

        return (bool) $this->user()?->can('create', ExpenseCategory::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')->ignore($this->route('category')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::enum(CategoryStatus::class)],
        ];
    }
}
