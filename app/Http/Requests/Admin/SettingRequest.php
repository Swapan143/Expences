<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('update', Setting::class);
    }

    /**
     * Normalize the saved values before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'app_name' => trim($this->string('app_name')->toString()),
            'currency_symbol' => trim($this->string('currency_symbol')->toString()),
            'currency_code' => strtoupper(trim($this->string('currency_code')->toString())),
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
            'app_name' => ['required', 'string', 'max:100'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'currency_code' => ['required', 'string', 'alpha', 'size:3'],
        ];
    }
}
