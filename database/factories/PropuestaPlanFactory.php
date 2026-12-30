<?php

namespace Database\Factories;

use App\Models\Propuesta;
use App\Models\PropuestaPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropuestaPlan>
 */
class PropuestaPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'propuesta_id' => Propuesta::factory(),
            'nombre' => 'Plan '.fake()->word(),
            'descripcion' => null,
            'orden' => 0,
        ];
    }
}
