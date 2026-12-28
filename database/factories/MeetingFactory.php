<?php

namespace Database\Factories;

use App\Models\Meeting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meeting>
 */
class MeetingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDay()->setTime(10, 0);

        return [
            'title' => fake()->sentence(3),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'created_by' => User::factory(),
            'reminder_sent_at' => null,
        ];
    }
}
