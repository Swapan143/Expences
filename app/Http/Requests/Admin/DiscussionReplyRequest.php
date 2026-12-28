<?php

namespace App\Http\Requests\Admin;

use App\Models\Discussion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DiscussionReplyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $discussion = $this->route('discussion');

        return $discussion instanceof Discussion
            && (bool) $this->user()?->can('reply', $discussion);
    }

    /**
     * Normalize the reply before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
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
            'body' => ['required', 'string', 'max:5000'],
        ];
    }
}
