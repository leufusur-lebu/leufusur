<?php

namespace App\Mcp\Tools;

use App\Models\Cliente;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Lista los clientes del portal (máximo 50), filtrando por nombre, razón social o RUT.')]
class ListarClientes extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $buscar = trim((string) $request->get('buscar', ''));

        $clientes = Cliente::query()
            ->when($buscar !== '', fn ($query) => $query->where(function ($query) use ($buscar) {
                $query->where('nombre', 'like', "%{$buscar}%")
                    ->orWhere('nombre_empresa', 'like', "%{$buscar}%")
                    ->orWhere('rut_run', 'like', "%{$buscar}%");
            }))
            ->orderBy('nombre')
            ->limit(50)
            ->get()
            ->map(fn (Cliente $cliente) => [
                'rut' => $cliente->rut_run,
                'tipo' => $cliente->tipo->value,
                'nombre' => $cliente->nombre,
                'nombre_empresa' => $cliente->nombre_empresa,
                'giro' => $cliente->giro,
                'direccion' => $cliente->direccion,
            ]);

        return Response::json(['clientes' => $clientes->all()]);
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
