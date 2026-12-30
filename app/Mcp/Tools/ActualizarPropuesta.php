<?php

namespace App\Mcp\Tools;

use App\Livewire\Actions\GuardarPropuesta;
use App\Mcp\Tools\Concerns\ManejaPropuestas;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Modifica una propuesta que está en borrador. Solo cambia los campos que envíes; "secciones" y "planes", si vienen, reemplazan completos a los actuales, así que lee primero la propuesta con leer-propuesta. No cambia el cliente ni el estado.')]
class ActualizarPropuesta extends Tool
{
    use ManejaPropuestas;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request, GuardarPropuesta $guardarPropuesta): Response
    {
        $propuesta = $this->buscarPropuesta($request->get('propuesta'));

        if (! $propuesta) {
            return Response::error('No encontré esa propuesta. Usa listar-propuestas para ver las que hay.');
        }

        try {
            ['propuesta' => $propuesta, 'avisos' => $avisos] = $guardarPropuesta->actualizar(
                $propuesta,
                Arr::except($request->all(), ['propuesta']),
            );
        } catch (ValidationException $excepcion) {
            return $this->errorDeValidacion($excepcion);
        }

        return Response::json([
            'mensaje' => 'Propuesta '.$propuesta->numero_propuesta.' actualizada.',
            'avisos' => $avisos,
            'propuesta' => GuardarPropuesta::exportar($propuesta),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'propuesta' => $schema->string()->required()->description('Id, número PRP-AAAAMMDD-XXX o número de la cotización vinculada.'),
            'titulo' => $schema->string(),
            'fecha_validez' => $schema->string()->description('AAAA-MM-DD.'),
            ...$this->esquemaContenido($schema),
        ];
    }
}
