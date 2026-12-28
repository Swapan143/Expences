<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserStatus;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class MeetingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Meeting::class);
    }

    /**
     * Normalize the meeting fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $ids = array_values(array_unique(array_filter(
            array_map(intval(...), (array) $this->input('attendee_ids', [])),
        )));

        $this->merge([
            'title' => trim($this->string('title')->toString()),
            'start_time' => $this->clock($this->string('start_time')->toString()),
            'end_time' => $this->clock($this->string('end_time')->toString()),
            'attendee_ids' => $ids,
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
            'start_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'end_time' => ['required', 'date_format:H:i'],
            'attendee_ids' => ['required', 'array', 'min:1'],
            'attendee_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    /**
     * Ensure the meeting ends after it starts and attendees are active.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->filled(['start_date', 'start_time', 'end_date', 'end_time'])) {
                $start = $this->startsAt();
                $end = $this->endsAt();

                if ($end->lte($start)) {
                    $validator->errors()->add('end_time', 'The meeting must end after it starts.');
                }

                if ($start->lt(now()->subMinute())) {
                    $validator->errors()->add('start_time', 'Choose a start time in the future.');
                }
            }

            $ids = $this->validatedIds();

            if ($ids === []) {
                return;
            }

            $active = User::query()
                ->whereIn('id', $ids)
                ->where('status', UserStatus::Active)
                ->count();

            if ($active !== count($ids)) {
                $validator->errors()->add('attendee_ids', 'Choose active employees only.');
            }
        });
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->string('start_date')->toString().' '.$this->string('start_time')->toString());
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->string('end_date')->toString().' '.$this->string('end_time')->toString());
    }

    /**
     * @return list<int>
     */
    public function validatedIds(): array
    {
        return array_values(array_map(intval(...), (array) $this->input('attendee_ids', [])));
    }

    private function clock(string $value): string
    {
        return preg_match('/^\d{2}:\d{2}:\d{2}$/', $value) === 1
            ? substr($value, 0, 5)
            : $value;
    }
}
