<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfertaIa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfertaIaController extends Controller
{
    /**
     * Recibe un lote de ofertas detectadas por el asistente. Crea las nuevas y
     * actualiza los datos de las ya conocidas (por tipo + código) sin tocar el
     * estado que Jonathan les haya asignado en el portal.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ofertas' => ['required', 'array', 'min:1', 'max:100'],
            'ofertas.*.tipo' => ['required', Rule::in(OfertaIa::TIPOS)],
            'ofertas.*.codigo' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-]+$/'],
            'ofertas.*.nombre' => ['required', 'string', 'max:500'],
            'ofertas.*.organismo' => ['nullable', 'string', 'max:255'],
            'ofertas.*.zona' => ['nullable', Rule::in(OfertaIa::ZONAS)],
            'ofertas.*.monto' => ['nullable', 'integer', 'min:0'],
            'ofertas.*.fecha_cierre' => ['nullable', 'date_format:Y-m-d H:i'],
            'ofertas.*.motivo' => ['nullable', 'string', 'max:2000'],
            'ofertas.*.prioridad' => ['nullable', Rule::in(OfertaIa::PRIORIDADES)],
        ]);

        $creadas = 0;
        $actualizadas = 0;

        foreach ($validated['ofertas'] as $datos) {
            $oferta = OfertaIa::query()->firstOrNew([
                'tipo' => $datos['tipo'],
                'codigo' => strtoupper($datos['codigo']),
            ]);

            $esNueva = ! $oferta->exists;

            $oferta->fill([
                'nombre' => $datos['nombre'],
                'organismo' => $datos['organismo'] ?? $oferta->organismo,
                'zona' => $datos['zona'] ?? $oferta->zona,
                'monto' => $datos['monto'] ?? $oferta->monto,
                'fecha_cierre' => $datos['fecha_cierre'] ?? $oferta->fecha_cierre,
                'motivo' => $datos['motivo'] ?? $oferta->motivo,
                'prioridad' => $datos['prioridad'] ?? ($oferta->prioridad ?: 'media'),
                'informada_el' => now(),
            ]);

            if ($esNueva) {
                $oferta->estado = 'nueva';
            }

            $oferta->save();

            $esNueva ? $creadas++ : $actualizadas++;
        }

        return response()->json([
            'creadas' => $creadas,
            'actualizadas' => $actualizadas,
        ], $creadas > 0 ? 201 : 200);
    }
}
