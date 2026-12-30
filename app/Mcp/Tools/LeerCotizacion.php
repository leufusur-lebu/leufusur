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
#[Description('Lee una cotización con su cliente, sus líneas y sus totales. Sirve de base para armar una propuesta.')]
class LeerCotizacion extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $cotizacion = Cotizacion::with('cliente', 'lineas')
            ->where('numero_cotizacion', trim((string) $request->get('numero_cotizacion')))
            ->first();

        if (! $cotizacion) {
            return Response::error('No encontré esa cotización. Usa listar-cotizaciones para ver las que hay.');
        }

        $cliente = $cotizacion->cliente;

        return Response::json([
            'numero_cotizacion' => $cotizacion->numero_cotizacion,
            'descripcion' => $cotizacion->descripcion,
            'estado' => $cotizacion->estado->value,
            'fecha_emision' => $cotizacion->fecha_emision->toDateString(),
            'fecha_vencimiento' => $cotizacion->fecha_vencimiento->toDateString(),
            'id_mercado_publico' => $cotizacion->id_mercado_publico,
            'cliente' => [
                'rut' => $cliente->rut_run,
                'tipo' => $cliente->tipo->value,
                'nombre' => $cliente->nombre,
                'nombre_empresa' => $cliente->nombre_empresa,
                'giro' => $cliente->giro,
                'direccion' => $cliente->direccion,
            ],
            'lineas' => $cotizacion->lineas->map(fn ($linea) => [
                'descripcion' => $linea->descripcion,
                'detalle' => $linea->detalle_extendido ? trim(strip_tags(str_replace(['<br>', '</li>', '</div>'], "\n", $linea->detalle_extendido))) : null,
                'unidad' => $linea->unidad,
                'cantidad' => (float) $linea->cantidad,
                'valor_unitario' => (float) $linea->valor_unitario,
                'subtotal' => (float) $linea->subtotal_calculado,
            ])->all(),
            'descuento_porcentaje' => (float) $cotizacion->descuento_porcentaje,
            'total_neto' => (float) $cotizacion->base_gravada_calculada,
            'iva' => (float) $cotizacion->iva_calculado,
            'total' => (float) $cotizacion->total_calculado,
            'propuestas' => $cotizacion->propuestas()->pluck('numero_propuesta')->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'numero_cotizacion' => $schema->string()->required()->description('Por ejemplo CTZ-20261229-001.'),
        ];
    }
}
