<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryStatus;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $expense = $this->route('expense');

        if ($expense instanceof Expense) {
            return (bool) $this->user()?->can('update', $expense);
        }

        return (bool) $this->user()?->can('create', Expense::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $expense = $this->route('expense');

        return [
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'expense_category_id' => [
                'required',
                'integer',
                Rule::exists('expense_categories', 'id')->where(function ($query) use ($expense): void {
                    $query->where(function ($query) use ($expense): void {
                        $query->where('status', CategoryStatus::Active->value);

                        if ($expense instanceof Expense) {
                            $query->orWhere('id', $expense->expense_category_id);
                        }
                    });
                }),
            ],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99', 'decimal:0,2'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'remove_receipt' => ['sometimes', 'boolean'],
        ];
    }
}
