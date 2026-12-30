<?php

namespace App\Mcp\Tools;

use App\Enums\TipoCliente;
use App\Livewire\Actions\GuardarPropuesta;
use App\Mcp\Tools\Concerns\ManejaPropuestas;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Crea una propuesta comercial completa, siempre como borrador, para que Jonathan la revise en el portal. El cliente se busca por RUT; si no existe se crea con los datos entregados. Devuelve la propuesta guardada con sus totales y su enlace.')]
class CrearPropuesta extends Tool
{
    use ManejaPropuestas;

    /**
     * Handle the tool request.
     */
    public function handle(Request $request, GuardarPropuesta $guardarPropuesta): Response
    {
        try {
            ['propuesta' => $propuesta, 'avisos' => $avisos] = $guardarPropuesta->crear($request->all());
        } catch (ValidationException $excepcion) {
            return $this->errorDeValidacion($excepcion);
        }

        return Response::json([
            'mensaje' => 'Propuesta '.$propuesta->numero_propuesta.' creada como borrador.',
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
            'cliente' => $schema->object([
                'rut' => $schema->string()->required()->description('RUT con puntos y guion, por ejemplo 65.110.781-4.'),
                'tipo' => $schema->string()->enum(array_column(TipoCliente::cases(), 'value'))->description('Solo si hay que crear el cliente. Por defecto "empresa".'),
                'nombre' => $schema->string()->description('Razón social (empresa) o nombre (persona). Necesario solo si el cliente no existe.'),
                'nombre_empresa' => $schema->string()->description('Para una persona natural con negocio. Opcional.'),
                'giro' => $schema->string(),
                'direccion' => $schema->string(),
                'email' => $schema->string(),
                'telefono' => $schema->string(),
            ])->required(),
            'titulo' => $schema->string()->required()->description('Título de la propuesta.'),
            'fecha_validez' => $schema->string()->required()->description('Válida hasta, AAAA-MM-DD.'),
            ...$this->esquemaContenido($schema),
            'planes' => $this->esquemaContenido($schema)['planes']->required(),
        ];
    }
}
