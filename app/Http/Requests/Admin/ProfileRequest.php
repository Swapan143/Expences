<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $changingSecret = $this->filled('password')
            || ($user !== null && $this->string('email')->toString() !== $user->email);

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'current_password' => [
                Rule::requiredIf($changingSecret),
                Rule::excludeIf(! $changingSecret),
                'current_password',
            ],
            'password' => [
                Rule::excludeIf(! $this->filled('password')),
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }
}
