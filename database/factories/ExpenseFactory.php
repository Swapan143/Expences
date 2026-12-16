<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_category_id' => ExpenseCategory::factory(),
            'expense_date' => fake()->dateTimeBetween('-2 months')->format('Y-m-d'),
            'title' => fake()->sentence(3),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
            'description' => fake()->optional()->sentence(),
            'receipt_path' => null,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }
}
