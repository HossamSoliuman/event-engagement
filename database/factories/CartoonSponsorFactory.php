<?php

namespace Database\Factories;

use App\Models\CartoonSponsor;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CartoonSponsor>
 */
class CartoonSponsorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->company(),
            'logo_path' => 'cartoons/sponsors/'.fake()->uuid().'.png',
            'processed_logo_path' => null,
            'card_color' => '#ffffff',
            'brand_color' => fake()->hexColor(),
            'role' => CartoonSponsor::ROLE_BOTH,
            'placements' => ['bib', 'finish_arch'],
            'share' => 1,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function main(): static
    {
        return $this->state(fn (array $attributes) => ['role' => CartoonSponsor::ROLE_MAIN]);
    }

    public function co(): static
    {
        return $this->state(fn (array $attributes) => ['role' => CartoonSponsor::ROLE_CO]);
    }

    public function frameOnly(): static
    {
        return $this->state(fn (array $attributes) => ['placements' => [CartoonSponsor::FRAME_ONLY]]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
