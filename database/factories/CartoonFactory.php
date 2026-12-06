<?php

namespace Database\Factories;

use App\Models\Cartoon;
use App\Models\CartoonSponsor;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cartoon>
 */
class CartoonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $scene = fake()->randomElement(array_keys(Cartoon::sceneCatalog()));

        return [
            'event_id' => Event::factory(),
            'visitor_id' => fake()->regexify('[A-Za-z0-9]{32}'),
            'is_test' => false,
            'photo_path' => 'cartoons/photos/'.fake()->uuid().'.jpg',
            'status' => Cartoon::STATUS_PENDING,
            'sport' => Cartoon::sceneCatalog()[$scene]['sport'],
            'style' => fake()->randomElement(array_keys(config('cartoon.styles'))),
            'scene' => $scene,
            'placement' => CartoonSponsor::FRAME_ONLY,
            'bubble' => null,
            'attempts' => 0,
        ];
    }

    public function test(): static
    {
        return $this->state(fn (array $attributes) => ['is_test' => true, 'visitor_id' => null]);
    }

    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Cartoon::STATUS_PROCESSING,
            'attempts' => 1,
            'claimed_at' => now(),
        ]);
    }

    public function done(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Cartoon::STATUS_DONE,
            'attempts' => 1,
            'raw_path' => 'cartoons/raw/'.fake()->uuid().'.png',
            'framed_path' => 'cartoons/framed/'.fake()->uuid().'.jpg',
            'thumbnail_path' => 'cartoons/thumbs/'.fake()->uuid().'.jpg',
            'output_tokens' => 1372,
            'claimed_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Cartoon::STATUS_FAILED,
            'attempts' => 2,
            'error' => Cartoon::REFUSED_MESSAGE,
            'finished_at' => now(),
        ]);
    }
}
