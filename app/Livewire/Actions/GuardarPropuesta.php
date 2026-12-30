<?php

namespace App\Livewire\Actions;

use App\Enums\EstadoPropuesta;
use App\Enums\TipoCliente;
use App\Enums\UbicacionSeccion;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Propuesta;
use App\Rules\RutValido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Crea o actualiza una propuesta completa (encabezado, secciones y planes) a partir de datos
 * estructurados. La usa el conector MCP del portal.
 *
 * Los totales nunca se reciben: se calculan desde las líneas. Si un plan trae "total_neto",
 * solo se usa para avisar cuando no calza con lo calculado.
 */
class GuardarPropuesta
{
    /**
     * Crea la propuesta siempre como borrador.
     *
     * @param  array<string, mixed>  $datos
     * @return array{propuesta: Propuesta, avisos: list<string>}
     *
     * @throws ValidationException
     */
    public function crear(array $datos): array
    {
        $datos['fecha_emision'] = ($datos['fecha_emision'] ?? null) ?: today()->toDateString();

        $datos = Validator::make($datos, [
            'cliente' => ['required', 'array'],
            'cliente.rut' => ['required', 'string', new RutValido],
            'cliente.tipo' => ['nullable', Rule::enum(TipoCliente::class)],
            'cliente.nombre' => ['nullable', 'string', 'max:255'],
            'cliente.nombre_empresa' => ['nullable', 'string', 'max:255'],
            'cliente.giro' => ['nullable', 'string', 'max:255'],
            'cliente.direccion' => ['nullable', 'string', 'max:255'],
            'cliente.email' => ['nullable', 'email', 'max:255'],
            'cliente.telefono' => ['nullable', 'string', 'max:50'],
            'titulo' => ['required', 'string', 'max:255'],
            'fecha_validez' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_emision'],
            'planes' => ['required', 'array', 'min:1', 'max:10'],
            ...$this->reglasComunes(),
        ], [], $this->atributos())->validate();

        $avisos = [];

        $propuesta = DB::transaction(function () use ($datos, &$avisos) {
            $cliente = $this->resolverCliente($datos['cliente'], $avisos);

            $propuesta = Propuesta::create([
                'cliente_id' => $cliente->id,
                'cotizacion_id' => $this->resolverCotizacion($datos['cotizacion'] ?? null, $cliente, $avisos),
                'numero_propuesta' => Propuesta::generarNumero(),
                'titulo' => $datos['titulo'],
                'subtitulo' => $datos['subtitulo'] ?? null,
                'atencion' => $datos['atencion'] ?? null,
                'fecha_emision' => $datos['fecha_emision'],
                'fecha_validez' => $datos['fecha_validez'],
                'estado' => EstadoPropuesta::Borrador,
            ]);

            $this->guardarSecciones($propuesta, $datos['secciones'] ?? []);
            $this->guardarPlanes($propuesta, $datos['planes'], $avisos);

            return $propuesta;
        });

        return ['propuesta' => $propuesta, 'avisos' => $avisos];
    }

    /**
     * Actualiza una propuesta en borrador. Solo cambia lo que viene en los datos; si vienen
     * "secciones" o "planes", reemplazan completos a los actuales. El cliente no se cambia.
     *
     * @param  array<string, mixed>  $datos
     * @return array{propuesta: Propuesta, avisos: list<string>}
     *
     * @throws ValidationException
     */
    public function actualizar(Propuesta $propuesta, array $datos): array
    {
        if (! $propuesta->estado->esEditable()) {
            throw ValidationException::withMessages([
                'propuesta' => 'La propuesta '.$propuesta->numero_propuesta.' está '.mb_strtolower($propuesta->estado->label()).' y solo se puede modificar en borrador. Jonathan puede volverla a borrador desde el portal.',
            ]);
        }

        $fechaEmision = $datos['fecha_emision'] ?? $propuesta->fecha_emision->toDateString();

        $datos = Validator::make($datos, [
            'titulo' => ['sometimes', 'required', 'string', 'max:255'],
            'fecha_validez' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$fechaEmision],
            'planes' => ['sometimes', 'required', 'array', 'min:1', 'max:10'],
            ...$this->reglasComunes(),
        ], [], $this->atributos())->validate();

        $avisos = [];

        DB::transaction(function () use ($propuesta, $datos, &$avisos) {
            $encabezado = collect($datos)
                ->only(['titulo', 'subtitulo', 'atencion', 'fecha_emision', 'fecha_validez'])
                ->all();

            if (array_key_exists('cotizacion', $datos)) {
                $encabezado['cotizacion_id'] = $this->resolverCotizacion($datos['cotizacion'], $propuesta->cliente, $avisos);
            }

            $propuesta->update($encabezado);

            if (array_key_exists('secciones', $datos)) {
                $propuesta->secciones()->delete();
                $this->guardarSecciones($propuesta, $datos['secciones'] ?? []);
            }

            if (array_key_exists('planes', $datos)) {
                $propuesta->planes()->delete();
                $this->guardarPlanes($propuesta, $datos['planes'], $avisos);
            }
        });

        return ['propuesta' => $propuesta->refresh(), 'avisos' => $avisos];
    }

    /**
     * Representa una propuesta guardada con la misma forma de datos que reciben crear y actualizar.
     *
     * @return array<string, mixed>
     */
    public static function exportar(Propuesta $propuesta): array
    {
        $propuesta->loadMissing('cliente', 'cotizacion', 'secciones', 'planes.lineas');
        $cliente = $propuesta->cliente;

        return [
            'id' => $propuesta->id,
            'numero_propuesta' => $propuesta->numero_propuesta,
            'numero_en_documento' => $propuesta->numeroDocumento(),
            'estado' => $propuesta->estado->value,
            'url' => route('gestion.propuestas.show', $propuesta),
            'pdf' => route('gestion.propuestas.pdf', $propuesta),
            'cliente' => array_filter([
                'rut' => $cliente->rut_run,
                'tipo' => $cliente->tipo->value,
                'nombre' => $cliente->nombre,
                'nombre_empresa' => $cliente->nombre_empresa,
                'giro' => $cliente->giro,
                'direccion' => $cliente->direccion,
            ], fn ($valor) => $valor !== null),
            'cotizacion' => $propuesta->cotizacion?->numero_cotizacion,
            'titulo' => $propuesta->titulo,
            'subtitulo' => $propuesta->subtitulo,
            'atencion' => $propuesta->atencion,
            'fecha_emision' => $propuesta->fecha_emision->toDateString(),
            'fecha_validez' => $propuesta->fecha_validez->toDateString(),
            'secciones' => $propuesta->secciones->map(fn ($seccion) => [
                'titulo' => $seccion->titulo,
                'ubicacion' => $seccion->ubicacion->value,
                'contenido' => $seccion->contenido,
            ])->all(),
            'planes' => $propuesta->planes->map(fn ($plan) => [
                'nombre' => $plan->nombre,
                'descripcion' => $plan->descripcion,
                'total_neto' => (float) $plan->subtotal_calculado,
                'iva' => (float) $plan->iva_calculado,
                'total' => (float) $plan->total_calculado,
                'lineas' => $plan->lineas->map(fn ($linea) => [
                    'descripcion' => $linea->descripcion,
                    'detalle' => $linea->detalle,
                    'unidad' => $linea->unidad,
                    'cantidad' => (float) $linea->cantidad,
                    'valor_unitario' => (float) $linea->valor_unitario,
                ])->all(),
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reglasComunes(): array
    {
        return [
            'cotizacion' => ['nullable', 'string', 'max:255'],
            'subtitulo' => ['nullable', 'string', 'max:255'],
            'atencion' => ['nullable', 'string', 'max:255'],
            'fecha_emision' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'secciones' => ['nullable', 'array', 'max:40'],
            'secciones.*.titulo' => ['required', 'string', 'max:255'],
            'secciones.*.ubicacion' => ['nullable', Rule::enum(UbicacionSeccion::class)],
            'secciones.*.contenido' => ['nullable', 'string', 'max:20000'],
            'planes.*.nombre' => ['required', 'string', 'max:255'],
            'planes.*.descripcion' => ['nullable', 'string', 'max:2000'],
            'planes.*.total_neto' => ['nullable', 'numeric'],
            'planes.*.lineas' => ['required', 'array', 'min:1', 'max:100'],
            'planes.*.lineas.*.descripcion' => ['required', 'string', 'max:255'],
            'planes.*.lineas.*.detalle' => ['nullable', 'string', 'max:255'],
            'planes.*.lineas.*.unidad' => ['nullable', 'string', 'max:20'],
            'planes.*.lineas.*.cantidad' => ['required', 'numeric', 'min:0.01'],
            'planes.*.lineas.*.valor_unitario' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function atributos(): array
    {
        return [
            'cliente.rut' => 'RUT del cliente',
            'titulo' => 'título',
            'fecha_validez' => 'fecha de validez',
            'secciones.*.titulo' => 'título de la sección',
            'planes.*.nombre' => 'nombre del plan',
            'planes.*.lineas' => 'líneas del plan',
            'planes.*.lineas.*.descripcion' => 'descripción de la línea',
            'planes.*.lineas.*.cantidad' => 'cantidad',
            'planes.*.lineas.*.valor_unitario' => 'valor unitario',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $secciones
     */
    private function guardarSecciones(Propuesta $propuesta, array $secciones): void
    {
        foreach (array_values($secciones) as $orden => $seccion) {
            $propuesta->secciones()->create([
                'titulo' => $seccion['titulo'],
                'contenido' => trim((string) ($seccion['contenido'] ?? '')) ?: null,
                'ubicacion' => ($seccion['ubicacion'] ?? null) ?: UbicacionSeccion::Antes->value,
                'orden' => $orden,
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $planes
     * @param  list<string>  $avisos
     */
    private function guardarPlanes(Propuesta $propuesta, array $planes, array &$avisos): void
    {
        foreach (array_values($planes) as $ordenPlan => $plan) {
            $nuevoPlan = $propuesta->planes()->create([
                'nombre' => $plan['nombre'],
                'descripcion' => ($plan['descripcion'] ?? null) ?: null,
                'orden' => $ordenPlan,
            ]);

            foreach (array_values($plan['lineas']) as $ordenLinea => $linea) {
                $nuevoPlan->lineas()->create([
                    'descripcion' => $linea['descripcion'],
                    'detalle' => ($linea['detalle'] ?? null) ?: null,
                    'unidad' => ($linea['unidad'] ?? null) ?: 'UN',
                    'cantidad' => $linea['cantidad'],
                    'valor_unitario' => $linea['valor_unitario'],
                    'subtotal_calculado' => round($linea['cantidad'] * $linea['valor_unitario']),
                    'orden' => $ordenLinea,
                ]);
            }

            $nuevoPlan->recalcularTotales();

            if (isset($plan['total_neto']) && round((float) $plan['total_neto']) !== round((float) $nuevoPlan->subtotal_calculado)) {
                $avisos[] = sprintf(
                    'El plan "%s" suma $%s neto según sus líneas, no $%s como venía indicado.',
                    $plan['nombre'],
                    number_format((float) $nuevoPlan->subtotal_calculado, 0, ',', '.'),
                    number_format((float) $plan['total_neto'], 0, ',', '.'),
                );
            }
        }
    }

    /**
     * Usa el cliente con ese RUT si ya existe (sin modificarlo); si no, lo crea con los datos recibidos.
     *
     * @param  array<string, mixed>  $datosCliente
     * @param  list<string>  $avisos
     */
    private function resolverCliente(array $datosCliente, array &$avisos): Cliente
    {
        $existente = Cliente::where('rut_run', $datosCliente['rut'])->first();

        if ($existente) {
            return $existente;
        }

        if (blank($datosCliente['nombre'] ?? null)) {
            throw ValidationException::withMessages([
                'cliente.nombre' => 'No hay un cliente con RUT '.$datosCliente['rut'].' y no viene su nombre para crearlo.',
            ]);
        }

        $tipo = TipoCliente::tryFrom($datosCliente['tipo'] ?? '') ?? TipoCliente::Empresa;

        $cliente = Cliente::create([
            'tipo' => $tipo,
            'nombre' => $datosCliente['nombre'],
            // Igual que el formulario de clientes: una empresa guarda su razón social en "nombre".
            'nombre_empresa' => $tipo === TipoCliente::Empresa ? null : ($datosCliente['nombre_empresa'] ?? null),
            'giro' => $datosCliente['giro'] ?? null,
            'email' => $datosCliente['email'] ?? null,
            'telefono' => $datosCliente['telefono'] ?? null,
            'rut_run' => $datosCliente['rut'],
            'direccion' => $datosCliente['direccion'] ?? null,
        ]);

        $avisos[] = 'Se creó el cliente '.$cliente->nombre.' ('.$cliente->rut_run.'), que no estaba registrado.';

        return $cliente;
    }

    /**
     * @param  list<string>  $avisos
     */
    private function resolverCotizacion(?string $numero, Cliente $cliente, array &$avisos): ?int
    {
        if (blank($numero)) {
            return null;
        }

        $cotizacion = Cotizacion::where('numero_cotizacion', $numero)->first();

        if (! $cotizacion) {
            $avisos[] = 'La cotización '.$numero.' no existe en el portal; la propuesta quedó sin cotización vinculada.';

            return null;
        }

        if ($cotizacion->cliente_id !== $cliente->id) {
            $avisos[] = 'La cotización '.$numero.' es de otro cliente; la propuesta quedó sin cotización vinculada.';

            return null;
        }

        return $cotizacion->id;
    }
}
