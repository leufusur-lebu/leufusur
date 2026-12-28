<?php

namespace Database\Seeders;

use App\Enums\CategoriaProducto;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    /**
     * Catálogo inicial de cámaras WiFi IMOU, sin precio ni foto (se completan en /gestion/productos).
     * En local quedan publicadas para revisar la tienda; en producción quedan como borrador.
     * Se puede ejecutar varias veces: no modifica productos que ya existan.
     */
    public function run(): void
    {
        foreach ($this->productos() as $producto) {
            Producto::firstOrCreate(
                ['slug' => $producto['slug']],
                [...$producto, 'marca' => 'IMOU', 'publicado' => app()->isLocal()],
            );
        }
    }

    /**
     * @return list<array{slug: string, nombre: string, modelo: string, categoria: CategoriaProducto, resumen: string, descripcion: string, caracteristicas: list<string>}>
     */
    private function productos(): array
    {
        return [
            [
                'slug' => 'imou-ranger-2c-4mp',
                'nombre' => 'IMOU Ranger 2C 4MP',
                'modelo' => 'IPC-TA42P',
                'categoria' => CategoriaProducto::CamaraInterior,
                'resumen' => 'Cámara giratoria para vigilar una habitación completa desde el celular.',
                'descripcion' => 'Ideal para living, dormitorio de niños o local pequeño. Gira de lado a lado, sigue el movimiento y te permite escuchar y hablar desde la aplicación.',
                'caracteristicas' => [
                    'Resolución 4 MP (2560 × 1440)',
                    'Giro horizontal de 355°',
                    'Visión nocturna hasta 10 m',
                    'Audio bidireccional y sirena',
                    'Detección de personas',
                    'Graba en microSD de hasta 256 GB (no incluida)',
                    'WiFi de 2,4 GHz',
                ],
            ],
            [
                'slug' => 'imou-bullet-2e-5mp',
                'nombre' => 'IMOU Bullet 2E 5MP',
                'modelo' => 'IPC-K3DP-5H0WF',
                'categoria' => CategoriaProducto::CamaraExterior,
                'resumen' => 'Cámara fija para patio, entrada o estacionamiento, resistente a la lluvia.',
                'descripcion' => 'Apunta siempre al mismo lugar, así que funciona muy bien en accesos y portones. Se conecta por WiFi o por cable de red.',
                'caracteristicas' => [
                    'Resolución 5 MP (2880 × 1620)',
                    'Visión nocturna hasta 30 m',
                    'Resistente a polvo y lluvia (IP67)',
                    'Detección de personas',
                    'Micrófono incorporado',
                    'Graba en microSD (no incluida)',
                    'WiFi de 2,4 GHz o cable de red',
                ],
            ],
            [
                'slug' => 'imou-cruiser-2-5mp',
                'nombre' => 'IMOU Cruiser 2 5MP',
                'modelo' => 'IPC-GS7EP-5M0WE',
                'categoria' => CategoriaProducto::CamaraExterior,
                'resumen' => 'Cámara giratoria de exterior que distingue personas y vehículos.',
                'descripcion' => 'Una sola cámara cubre un patio o frontis amplio, porque puedes moverla desde el celular. Avisa cuando detecta una persona o un vehículo.',
                'caracteristicas' => [
                    'Resolución 5 MP (3K)',
                    'Movimiento horizontal y vertical a distancia',
                    'Visión nocturna hasta 30 m',
                    'Resistente a polvo y lluvia (IP66)',
                    'Detección de personas y vehículos',
                    'Audio bidireccional y sirena',
                    'Graba en microSD de hasta 256 GB (no incluida)',
                    'WiFi de 2,4 GHz o cable de red',
                ],
            ],
        ];
    }
}
