<?php

namespace App\Mcp\Tools;

use App\Enums\EstadoPropuesta;
use App\Models\Propuesta;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Lista las propuestas comerciales del portal, las más recientes primero (máximo 50). Filtra por texto (número, título, cliente o cotización) y por estado.')]
class ListarPropuestas extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $buscar = trim((string) $request->get('buscar', ''));
        $estado = EstadoPropuesta::tryFrom((string) $request->get('estado', ''));

        $propuestas = Propuesta::query()
            ->with('cliente', 'cotizacion', 'planes')
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($query) use ($buscar) {
                    $query->where('numero_propuesta', 'like', "%{$buscar}%")
                        ->orWhere('titulo', 'like', "%{$buscar}%")
                        ->orWhereHas('cotizacion', fn ($query) => $query->where('numero_cotizacion', 'like', "%{$buscar}%"))
                        ->orWhereHas('cliente', fn ($query) => $query->where('nombre', 'like', "%{$buscar}%")
                            ->orWhere('nombre_empresa', 'like', "%{$buscar}%")
                            ->orWhere('rut_run', 'like', "%{$buscar}%"));
                });
            })
            ->when($estado, fn ($query) => $query->where('estado', $estado))
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Propuesta $propuesta) => [
                'id' => $propuesta->id,
                'numero_propuesta' => $propuesta->numero_propuesta,
                'cotizacion' => $propuesta->cotizacion?->numero_cotizacion,
                'titulo' => $propuesta->titulo,
                'cliente' => $propuesta->cliente->nombre_empresa ?: $propuesta->cliente->nombre,
                'estado' => $propuesta->estado->value,
                'fecha_emision' => $propuesta->fecha_emision->toDateString(),
                'fecha_validez' => $propuesta->fecha_validez->toDateString(),
                'planes' => $propuesta->planes->map(fn ($plan) => [
                    'nombre' => $plan->nombre,
                    'total_neto' => (float) $plan->subtotal_calculado,
                    'total' => (float) $plan->total_calculado,
                ])->all(),
            ]);

        return Response::json(['propuestas' => $propuestas->all()]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'buscar' => $schema->string()->description('Texto a buscar. Opcional.'),
            'estado' => $schema->string()->enum(array_column(EstadoPropuesta::cases(), 'value'))->description('Opcional.'),
        ];
    }
}
