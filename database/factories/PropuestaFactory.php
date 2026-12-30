<?php

namespace Database\Factories;

use App\Enums\EstadoPropuesta;
use App\Models\Cliente;
use App\Models\Propuesta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Propuesta>
 */
class PropuestaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'cotizacion_id' => null,
            // Igual que CotizacionFactory: unique() es seguro en creaciones por lote.
            'numero_propuesta' => 'PRP-'.now()->format('Ymd').'-'.fake()->unique()->numerify('###'),
            'titulo' => fake()->sentence(4),
            'subtitulo' => null,
            'atencion' => null,
            'fecha_emision' => today(),
            'fecha_validez' => today()->addDays(15),
            'estado' => EstadoPropuesta::Borrador,
        ];
    }
}
