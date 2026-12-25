<?php

namespace Database\Factories;

use App\Models\Block;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Block>
 */
class BlockFactory extends Factory
{
    /**
     * Walks the 12x8 layout grid so each generated block lands on a distinct
     * cell
     */
    private static int $gridCursor = 1;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cell = self::$gridCursor++;

        return [
            'room_id' => Room::factory(),
            'name' => fake()->randomElement(['Block A', 'Block B', 'Block C', 'Main Floor', 'Balcony']),
            'type' => 'seating',
            'position_x' => $cell % 12,
            'position_y' => intdiv($cell, 12) % 8,
            'rotation' => fake()->randomElement([0, 90, 180, 270]),
            'order' => fake()->numberBetween(0, 10),
        ];
    }

    /**
     * Indicate that the block is a seating block.
     */
    public function seating(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'seating',
            'name' => fake()->randomElement(['Block A', 'Block B', 'Block C', 'Main Floor', 'Balcony']),
        ]);
    }

    /**
     * Indicate that the block is a stage block.
     */
    public function stage(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'stage',
            'name' => fake()->randomElement(['Main Stage', 'Side Stage', 'Platform', 'Podium']),
            'rotation' => 0,
        ]);
    }

    public function entrance(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'entrance',
            'name' => 'Entrance',
            'position_x' => -1,
            'position_y' => 2,
            'rotation' => 0,
        ]);
    }

    public function comment(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'comment',
            'name' => 'Note',
        ]);
    }
}
