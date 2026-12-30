<?php

namespace App\Mcp\Tools;

use App\Livewire\Actions\GuardarPropuesta;
use App\Mcp\Tools\Concerns\ManejaPropuestas;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Lee una propuesta completa: encabezado, cliente, secciones con su texto y planes con sus líneas y totales. Devuelve los datos con la misma forma que acepta actualizar-propuesta.')]
class LeerPropuesta extends Tool
{
    use ManejaPropuestas;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response
    {
        $propuesta = $this->buscarPropuesta($request->get('propuesta'));

        if (! $propuesta) {
            return Response::error('No encontré esa propuesta. Usa listar-propuestas para ver las que hay.');
        }

        return Response::json(GuardarPropuesta::exportar($propuesta));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'propuesta' => $schema->string()->required()->description('Id, número PRP-AAAAMMDD-XXX o número de la cotización vinculada.'),
        ];
    }
}
