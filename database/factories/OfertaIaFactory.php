<?php

namespace Database\Factories;

use App\Models\OfertaIa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfertaIa>
 */
class OfertaIaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => 'compra_agil',
            'codigo' => fake()->unique()->numerify('####-###-COT26'),
            'nombre' => fake()->sentence(5),
            'organismo' => 'I Municipalidad de '.fake()->city(),
            'zona' => 'provincia_arauco',
            'monto' => fake()->numberBetween(100000, 8000000),
            'fecha_cierre' => now('America/Santiago')->addDays(5)->format('Y-m-d').' 16:00',
            'motivo' => 'Calza con el rubro de Leufusur.',
            'prioridad' => 'media',
            'estado' => 'nueva',
            'informada_el' => now(),
        ];
    }

    public function licitacion(): static
    {
        return $this->state(fn () => [
            'tipo' => 'licitacion',
            'codigo' => fake()->unique()->numerify('####-##-LE26'),
        ]);
    }
}
