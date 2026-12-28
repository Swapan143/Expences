<?php

namespace Database\Factories;

use App\Enums\ConversationType;
use App\Models\Conversation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ConversationType::Direct,
            'pair_key' => fake()->unique()->numerify('##-##'),
        ];
    }

    public function direct(int $leftId, int $rightId): static
    {
        $ids = [$leftId, $rightId];
        sort($ids);

        return $this->state(fn (array $attributes): array => [
            'type' => ConversationType::Direct,
            'pair_key' => $ids[0].'-'.$ids[1],
        ]);
    }
}
