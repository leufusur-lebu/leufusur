<?php

namespace App\Mcp\Tools;

use App\Models\Cotizacion;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Lista las cotizaciones del portal, las más recientes primero (máximo 50). Filtra por texto (número, descripción, cliente, RUT o ID de Mercado Público).')]
class ListarCotizaciones extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $buscar = trim((string) $request->get('buscar', ''));

        $cotizaciones = Cotizacion::query()
            ->with('cliente')
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($query) use ($buscar) {
                    $query->where('numero_cotizacion', 'like', "%{$buscar}%")
                        ->orWhere('descripcion', 'like', "%{$buscar}%")
                        ->orWhere('id_mercado_publico', 'like', "%{$buscar}%")
                        ->orWhereHas('cliente', fn ($query) => $query->where('nombre', 'like', "%{$buscar}%")
                            ->orWhere('nombre_empresa', 'like', "%{$buscar}%")
                            ->orWhere('rut_run', 'like', "%{$buscar}%"));
                });
            })
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Cotizacion $cotizacion) => [
                'numero_cotizacion' => $cotizacion->numero_cotizacion,
                'descripcion' => $cotizacion->descripcion,
                'cliente' => $cotizacion->cliente->nombre_empresa ?: $cotizacion->cliente->nombre,
                'rut_cliente' => $cotizacion->cliente->rut_run,
                'estado' => $cotizacion->estado->value,
                'fecha_emision' => $cotizacion->fecha_emision->toDateString(),
                'total_neto' => (float) $cotizacion->base_gravada_calculada,
                'total' => (float) $cotizacion->total_calculado,
                'id_mercado_publico' => $cotizacion->id_mercado_publico,
            ]);

        return Response::json(['cotizaciones' => $cotizaciones->all()]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'buscar' => $schema->string()->description('Texto a buscar. Opcional.'),
        ];
    }
}
