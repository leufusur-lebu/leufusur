<?php

namespace Database\Factories;

use App\Models\LineaPropuestaPlan;
use App\Models\PropuestaPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LineaPropuestaPlan>
 */
class LineaPropuestaPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cantidad = fake()->numberBetween(1, 10);
        $valorUnitario = fake()->numberBetween(5000, 200000);

        return [
            'propuesta_plan_id' => PropuestaPlan::factory(),
            'descripcion' => fake()->sentence(3),
            'detalle' => null,
            'unidad' => 'UN',
            'cantidad' => $cantidad,
            'valor_unitario' => $valorUnitario,
            'subtotal_calculado' => $cantidad * $valorUnitario,
            'orden' => 0,
        ];
    }
}
