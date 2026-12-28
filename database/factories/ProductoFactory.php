<?php

namespace Database\Factories;

use App\Enums\CategoriaProducto;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nombre = 'Cámara '.fake()->unique()->bothify('??-####');

        return [
            'nombre' => $nombre,
            'slug' => Str::slug($nombre),
            'marca' => 'IMOU',
            'modelo' => fake()->bothify('IPC-####'),
            'categoria' => CategoriaProducto::CamaraInterior,
            'resumen' => fake()->sentence(6),
            'descripcion' => fake()->paragraph(),
            'caracteristicas' => ['Visión nocturna', 'Audio bidireccional'],
            'precio' => fake()->numberBetween(20, 90) * 1000 - 10,
            'disponible' => true,
            'destacado' => false,
            'publicado' => true,
            'foto' => null,
        ];
    }

    public function borrador(): static
    {
        return $this->state(fn (array $attributes): array => ['publicado' => false]);
    }

    public function agotado(): static
    {
        return $this->state(fn (array $attributes): array => ['disponible' => false]);
    }

    public function sinPrecio(): static
    {
        return $this->state(fn (array $attributes): array => ['precio' => null]);
    }
}
