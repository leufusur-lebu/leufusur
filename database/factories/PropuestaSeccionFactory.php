<?php

namespace Database\Factories;

use App\Enums\UbicacionSeccion;
use App\Models\Propuesta;
use App\Models\PropuestaSeccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropuestaSeccion>
 */
class PropuestaSeccionFactory extends Factory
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
            'titulo' => fake()->words(2, true),
            'contenido' => fake()->paragraph(),
            'ubicacion' => UbicacionSeccion::Antes,
            'orden' => 0,
        ];
    }
}
