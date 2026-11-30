<?php

namespace Database\Factories;

use App\Models\EnlaceMenu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EnlaceMenu>
 */
class EnlaceMenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->words(2, true),
            'icono' => 'ti-link',
            'url' => 'https://example.com/'.fake()->slug(),
            'orden' => 300,
            'activo' => true,
            'visibilidad' => EnlaceMenu::TODOS,
        ];
    }
}
