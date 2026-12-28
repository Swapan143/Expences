<?php

namespace App\Http\Requests\Admin;

use App\Models\Discussion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DiscussionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Discussion::class);
    }

    /**
     * Normalize the discussion fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim($this->string('title')->toString()),
            'body' => trim($this->string('body')->toString()),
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
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
