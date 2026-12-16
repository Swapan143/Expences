<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $account = $this->route('user');

        if ($account instanceof User) {
            return (bool) $this->user()?->can('update', $account);
        }

        return (bool) $this->user()?->can('create', User::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $account = $this->route('user');
        $editing = $account instanceof User;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($account instanceof User ? $account : null),
            ],
            'password' => [
                Rule::excludeIf(fn (): bool => $editing && ! $this->filled('password')),
                Rule::requiredIf(! $editing),
                'string',
                'min:8',
                'confirmed',
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', Rule::enum(UserStatus::class)],
        ];
    }

    /**
     * Keep the last active super admin in place.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $account = $this->route('user');

                if (! $account instanceof User || ! $account->isOnlyActiveSuperAdmin() || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $role = UserRole::tryFrom($this->string('role')->toString());
                $status = UserStatus::tryFrom($this->string('status')->toString());

                if ($role !== UserRole::SuperAdmin || $status !== UserStatus::Active) {
                    $validator->errors()->add('role', 'The last active super admin must stay an active super admin.');
                }
            },
        ];
    }
}
