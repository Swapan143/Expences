<?php

namespace Database\Factories;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => ActivityAction::Created,
            'subject_type' => 'expense',
            'subject_id' => fake()->numberBetween(1, 99),
            'description' => fake()->sentence(6),
            'properties' => ['new' => ['title' => fake()->words(3, true)]],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'created_at' => now(),
        ];
    }
}
