<?php

namespace App\Mcp\Tools\Concerns;

use App\Enums\UbicacionSeccion;
use App\Models\Propuesta;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Response;

/**
 * Piezas comunes de las herramientas del conector que trabajan con propuestas.
 */
trait ManejaPropuestas
{
    /**
     * Busca una propuesta por su id o por su número (PRP-… o el CTZ de la cotización vinculada).
     */
    protected function buscarPropuesta(mixed $identificador): ?Propuesta
    {
        $identificador = trim((string) $identificador);

        if ($identificador === '') {
            return null;
        }

        if (ctype_digit($identificador)) {
            return Propuesta::find((int) $identificador);
        }

        return Propuesta::where('numero_propuesta', $identificador)->first()
            ?? Propuesta::whereHas('cotizacion', fn ($query) => $query->where('numero_cotizacion', $identificador))
                ->latest('id')
                ->first();
    }

    protected function errorDeValidacion(ValidationException $excepcion): Response
    {
        return Response::error('No se guardó nada. '.implode(' ', $excepcion->validator->errors()->all()));
    }

    /**
     * Campos del encabezado, secciones y planes, compartidos por crear y actualizar.
     *
     * @return array<string, Type>
     */
    protected function esquemaContenido(JsonSchema $schema): array
    {
        return [
            'cotizacion' => $schema->string()->nullable()
                ->description('Número de una cotización del mismo cliente (CTZ-AAAAMMDD-XXX) para vincularla. El PDF muestra entonces ese número. Opcional.'),
            'subtitulo' => $schema->string()->nullable()
                ->description('Línea bajo el título, por ejemplo el nombre del lugar o del sitio. Opcional.'),
            'atencion' => $schema->string()->nullable()
                ->description('Persona de contacto del cliente, por ejemplo "Sr. Juan Pérez". Opcional.'),
            'fecha_emision' => $schema->string()
                ->description('Fecha de emisión AAAA-MM-DD. Si no viene, se usa hoy.'),
            'secciones' => $schema->array()
                ->description('Secciones de texto en el orden en que van en el documento. Reemplazan completas a las anteriores.')
                ->items($schema->object([
                    'titulo' => $schema->string()->required()->description('Título de la sección, sin numerar (el PDF numera).'),
                    'ubicacion' => $schema->string()->enum(array_column(UbicacionSeccion::cases(), 'value'))
                        ->description('"antes" o "despues" de la propuesta económica. Por defecto "antes".'),
                    'contenido' => $schema->string()
                        ->description('Texto de la sección. Línea en blanco separa párrafos; "- " viñeta; "### " subtítulo; "| Etiqueta | Valor |" filas de tabla; **negrita**. Sin HTML.'),
                ])),
            'planes' => $schema->array()
                ->description('Alternativas con sus valores (al menos una). Reemplazan completas a las anteriores. Neto e IVA 19% los calcula el portal.')
                ->items($schema->object([
                    'nombre' => $schema->string()->required()->description('Por ejemplo "Plan Base".'),
                    'descripcion' => $schema->string()->description('Una o dos líneas sobre qué incluye el plan. Opcional.'),
                    'total_neto' => $schema->number()->description('Total neto esperado, solo para verificar la suma. Opcional.'),
                    'lineas' => $schema->array()->required()->items($schema->object([
                        'descripcion' => $schema->string()->required()->description('Ítem, por ejemplo "Hosting Profesional SSD 20 GB".'),
                        'detalle' => $schema->string()->description('Nota breve bajo el ítem, por ejemplo "$159.900 anuales". Opcional.'),
                        'unidad' => $schema->string()->description('UN, GL, MT, HH, MES… Por defecto UN.'),
                        'cantidad' => $schema->number()->required(),
                        'valor_unitario' => $schema->number()->required()->description('Valor unitario neto en pesos, sin IVA.'),
                    ])),
                ])),
        ];
    }
}
