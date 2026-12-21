<?php

namespace Database\Factories;

use App\Models\CompraAgilSeguimiento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompraAgilSeguimiento>
 */
class CompraAgilSeguimientoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'codigo' => fake()->unique()->numerify('######-##-COT26'),
            'nombre' => fake()->sentence(4),
            'organismo' => 'Municipalidad de '.fake()->city(),
            'nombre_region' => 'Región del Biobío',
            'monto_disponible' => fake()->numberBetween(100000, 5000000),
            'estado' => 'publicada',
            'fecha_cierre' => '2026-12-31 16:00',
            'notas' => null,
        ];
    }
}
