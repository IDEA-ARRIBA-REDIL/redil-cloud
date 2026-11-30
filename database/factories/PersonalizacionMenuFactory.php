<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PersonalizacionMenu>
 */
class PersonalizacionMenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clave' => 'personas',
            'nombre' => fake()->word(),
            'icono' => 'ti-users',
            'orden' => 20,
            'activo' => true,
        ];
    }
}
