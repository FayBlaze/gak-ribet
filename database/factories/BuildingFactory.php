<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BuildingFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Gedung '.fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'location' => fake()->streetAddress().', Jakarta',
            'description' => fake()->paragraph(),
            'capacity' => fake()->numberBetween(150, 1000),
            'facilities' => ['AC Sentral', 'Audio System', 'Wi-Fi Fiber', 'Parkir Luas'],
            'is_active' => true,
        ];
    }
}