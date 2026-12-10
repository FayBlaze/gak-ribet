<?php

namespace Database\Factories;

use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'building_id' => Building::factory(),
            'name' => 'Ruang Kelas '.fake()->unique()->bothify('R-###'),
            'code' => fake()->bothify('CLS-##'),
            'capacity' => fake()->numberBetween(20, 80),
            'facilities' => ['Proyektor HD', 'Whiteboard', 'AC', 'Wi-Fi'],
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}