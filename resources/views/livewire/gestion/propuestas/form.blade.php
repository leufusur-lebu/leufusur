<?php

use App\Enums\EstadoPropuesta;
use App\Enums\UbicacionSeccion;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Propuesta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

use function Livewire\Volt\{computed, layout, mount, state};

layout('layouts.gestion');

/**
 * Las secciones, planes y líneas se indexan por uuid (como en el formulario de cotizaciones):
 * al quitar una fila las demás conservan su clave y Livewire no mezcla valores entre filas.
 */
state([
    'propuesta' => null,
    'cliente_id' => null,
    'clienteSearch' => '',
    'cotizacion_id' => '',
    'titulo' => '',
    'subtitulo' => '',
    'atencion' => '',
    'fecha_emision' => fn () => today()->toDateString(),
    'fecha_validez' => fn () => today()->addDays(15)->toDateString(),
    'secciones' => fn () => [],
    'planes' => fn () => [],
]);

/**
 * @return array{descripcion: string, detalle: string, unidad: string, cantidad: int|float, valor_unitario: int|float}
 */
$lineaVacia = fn (): array => ['descripcion' => '', 'detalle' => '', 'unidad' => 'UN', 'cantidad' => 1, 'valor_unitario' => 0];

mount(function (?Propuesta $propuesta = null) {
    if ($propuesta?->exists) {
        if (! $propuesta->estado->esEditable()) {
            $this->redirectRoute('gestion.propuestas.show', $propuesta, navigate: true);

            return;
        }

        $propuesta->load('cliente', 'secciones', 'planes.lineas');

        $this->propuesta = $propuesta;
        $this->cliente_id = $propuesta->cliente_id;
        $this->clienteSearch = $propuesta->cliente->nombre;
        $this->cotizacion_id = (string) ($propuesta->cotizacion_id ?? '');
        $this->titulo = $propuesta->titulo;
        $this->subtitulo = $propuesta->subtitulo ?? '';
        $this->atencion = $propuesta->atencion ?? '';
        $this->fecha_emision = $propuesta->fecha_emision->toDateString();
        $this->fecha_validez = $propuesta->fecha_validez->toDateString();

        $this->secciones = $propuesta->secciones->mapWithKeys(fn ($seccion) => [
            (string) Str::uuid() => [
                'titulo' => $seccion->titulo,
                'contenido' => $seccion->contenido ?? '',
                'ubicacion' => $seccion->ubicacion->value,
            ],
        ])->all();

        $this->planes = $propuesta->planes->mapWithKeys(fn ($plan) => [
            (string) Str::uuid() => [
                'nombre' => $plan->nombre,
                'descripcion' => $plan->descripcion ?? '',
                'lineas' => $plan->lineas->mapWithKeys(fn ($linea) => [
                    (string) Str::uuid() => [
                        'descripcion' => $linea->descripcion,
                        'detalle' => $linea->detalle ?? '',
                        'unidad' => $linea->unidad,
                        'cantidad' => (float) $linea->cantidad,
                        'valor_unitario' => (float) $linea->valor_unitario,
                    ],
                ])->all(),
            ],
        ])->all();

        return;
    }

    // Propuesta nueva: secciones típicas de las propuestas Leufu Sur, todas editables.
    $this->secciones = [
        (string) Str::uuid() => [
            'titulo' => 'Presentación',
            'contenido' => 'Leufu Sur SpA es una empresa de la comuna de Lebu dedicada a la integración de soluciones tecnológicas: infraestructura TI, desarrollo de software, sitios web, videovigilancia IP, redes y fibra óptica.',
            'ubicacion' => UbicacionSeccion::Antes->value,
        ],
        (string) Str::uuid() => ['titulo' => 'Alcance', 'contenido' => '', 'ubicacion' => UbicacionSeccion::Antes->value],
        (string) Str::uuid() => [
            'titulo' => 'Condiciones comerciales',
            'contenido' => "- Valores en pesos chilenos, netos más IVA.\n- Forma de pago: \n- Plazo de ejecución: ",
            'ubicacion' => UbicacionSeccion::Despues->value,
        ],
    ];

    $this->planes = [
        (string) Str::uuid() => ['nombre' => 'Plan Base', 'descripcion' => '', 'lineas' => [(string) Str::uuid() => $this->lineaVacia()]],
    ];

    // Desde una cotización (?cotizacion=ID): toma el cliente, el título y sus líneas como primer plan.
    $cotizacionOrigen = request()->integer('cotizacion');

    if ($cotizacionOrigen && $cotizacion = Cotizacion::with('cliente', 'lineas')->find($cotizacionOrigen)) {
        $this->cliente_id = $cotizacion->cliente_id;
        $this->clienteSearch = $cotizacion->cliente->nombre;
        $this->cotizacion_id = (string) $cotizacion->id;
        $this->titulo = $cotizacion->descripcion;
        $this->planes = [];
        $this->agregarPlanDesdeCotizacion();
    }
});

$clientesSugeridos = computed(function () {
    if ($this->cliente_id || trim($this->clienteSearch) === '') {
        return collect();
    }

    return Cliente::query()
        ->where(function ($query) {
            $query->where('nombre', 'like', "%{$this->clienteSearch}%")
                ->orWhere('nombre_empresa', 'like', "%{$this->clienteSearch}%");
        })
        ->orderBy('nombre')
        ->limit(8)
        ->get();
});

$cotizacionesDelCliente = computed(function () {
    if (! $this->cliente_id) {
        return collect();
    }

    return Cotizacion::where('cliente_id', $this->cliente_id)->latest('fecha_emision')->get();
});

$seleccionarCliente = function (Cliente $cliente) {
    $this->cliente_id = $cliente->id;
    $this->clienteSearch = $cliente->nombre;
    $this->cotizacion_id = '';
};

$quitarCliente = function () {
    $this->cliente_id = null;
    $this->clienteSearch = '';
    $this->cotizacion_id = '';
};

$agregarSeccion = function () {
    $this->secciones[(string) Str::uuid()] = ['titulo' => '', 'contenido' => '', 'ubicacion' => UbicacionSeccion::Antes->value];
};

$quitarSeccion = function (string $key) {
    unset($this->secciones[$key]);
};

$moverSeccion = function (string $key, int $direccion) {
    $claves = array_keys($this->secciones);
    $posicion = array_search($key, $claves, true);
    $destino = $posicion + $direccion;

    if ($posicion === false || $destino < 0 || $destino >= count($claves)) {
        return;
    }

    [$claves[$posicion], $claves[$destino]] = [$claves[$destino], $claves[$posicion]];
    $this->secciones = array_merge(...array_map(fn ($clave) => [$clave => $this->secciones[$clave]], $claves));
};

$agregarPlan = function () {
    $this->planes[(string) Str::uuid()] = ['nombre' => '', 'descripcion' => '', 'lineas' => [(string) Str::uuid() => $this->lineaVacia()]];
};

$quitarPlan = function (string $key) {
    if (count($this->planes) <= 1) {
        return;
    }

    unset($this->planes[$key]);
};

$agregarPlanDesdeCotizacion = function () {
    $cotizacion = Cotizacion::with('lineas')
        ->where('cliente_id', $this->cliente_id)
        ->find($this->cotizacion_id);

    if (! $cotizacion) {
        return;
    }

    $this->planes[(string) Str::uuid()] = [
        'nombre' => count($this->planes) ? 'Plan '.(count($this->planes) + 1) : 'Plan Base',
        'descripcion' => '',
        'lineas' => $cotizacion->lineas->mapWithKeys(fn ($linea) => [
            (string) Str::uuid() => [
                'descripcion' => $linea->descripcion,
                'detalle' => '',
                'unidad' => $linea->unidad,
                'cantidad' => (float) $linea->cantidad,
                'valor_unitario' => (float) $linea->valor_unitario,
            ],
        ])->all() ?: [(string) Str::uuid() => $this->lineaVacia()],
    ];
};

$agregarLinea = function (string $planKey) {
    $this->planes[$planKey]['lineas'][(string) Str::uuid()] = $this->lineaVacia();
};

$quitarLinea = function (string $planKey, string $lineaKey) {
    if (count($this->planes[$planKey]['lineas'] ?? []) <= 1) {
        return;
    }

    unset($this->planes[$planKey]['lineas'][$lineaKey]);
};

/**
 * Neto, IVA y total de cada plan, en vivo mientras se escribe.
 */
$totalesPlanes = computed(function () {
    return collect($this->planes)->map(function ($plan) {
        $neto = collect($plan['lineas'] ?? [])->sum(
            fn ($linea) => (float) ($linea['cantidad'] ?? 0) * (float) ($linea['valor_unitario'] ?? 0)
        );
        $iva = round($neto * Cotizacion::IVA);

        return ['neto' => $neto, 'iva' => $iva, 'total' => $neto + $iva];
    })->all();
});

$guardar = function () {
    if ($this->propuesta && ! $this->propuesta->fresh()->estado->esEditable()) {
        session()->flash('error', 'Esta propuesta ya no se puede editar.');
        $this->redirectRoute('gestion.propuestas.show', $this->propuesta, navigate: true);

        return;
    }

    $datos = $this->validate([
        'cliente_id' => ['required', 'exists:clientes,id'],
        'cotizacion_id' => [
            'nullable',
            Rule::exists('cotizaciones', 'id')->where('cliente_id', $this->cliente_id),
        ],
        'titulo' => ['required', 'string', 'max:255'],
        'subtitulo' => ['nullable', 'string', 'max:255'],
        'atencion' => ['nullable', 'string', 'max:255'],
        'fecha_emision' => ['required', 'date'],
        'fecha_validez' => ['required', 'date', 'after_or_equal:fecha_emision'],
        'secciones' => ['array'],
        'secciones.*.titulo' => ['required', 'string', 'max:255'],
        'secciones.*.contenido' => ['nullable', 'string', 'max:20000'],
        'secciones.*.ubicacion' => ['required', Rule::enum(UbicacionSeccion::class)],
        'planes' => ['required', 'array', 'min:1'],
        'planes.*.nombre' => ['required', 'string', 'max:255'],
        'planes.*.descripcion' => ['nullable', 'string', 'max:2000'],
        'planes.*.lineas' => ['required', 'array', 'min:1'],
        'planes.*.lineas.*.descripcion' => ['required', 'string', 'max:255'],
        'planes.*.lineas.*.detalle' => ['nullable', 'string', 'max:255'],
        'planes.*.lineas.*.unidad' => ['required', 'string', 'max:20'],
        'planes.*.lineas.*.cantidad' => ['required', 'numeric', 'min:0.01'],
        'planes.*.lineas.*.valor_unitario' => ['required', 'numeric', 'min:0'],
    ], attributes: [
        'secciones.*.titulo' => 'título de la sección',
        'planes.*.nombre' => 'nombre del plan',
        'planes.*.lineas.*.descripcion' => 'detalle',
        'planes.*.lineas.*.cantidad' => 'cantidad',
        'planes.*.lineas.*.valor_unitario' => 'valor unitario',
    ]);

    $propuesta = DB::transaction(function () use ($datos) {
        $encabezado = [
            'cliente_id' => $datos['cliente_id'],
            'cotizacion_id' => $datos['cotizacion_id'] ?: null,
            'titulo' => $datos['titulo'],
            'subtitulo' => $datos['subtitulo'] ?: null,
            'atencion' => $datos['atencion'] ?: null,
            'fecha_emision' => $datos['fecha_emision'],
            'fecha_validez' => $datos['fecha_validez'],
        ];

        if ($this->propuesta) {
            $propuesta = $this->propuesta;
            $propuesta->update($encabezado);
            $propuesta->secciones()->delete();
            $propuesta->planes()->delete();
        } else {
            $propuesta = Propuesta::create($encabezado + [
                'numero_propuesta' => Propuesta::generarNumero(),
                'estado' => EstadoPropuesta::Borrador,
            ]);
        }

        $orden = 0;
        foreach ($datos['secciones'] ?? [] as $seccion) {
            $propuesta->secciones()->create([
                'titulo' => $seccion['titulo'],
                'contenido' => trim((string) ($seccion['contenido'] ?? '')) ?: null,
                'ubicacion' => $seccion['ubicacion'],
                'orden' => $orden++,
            ]);
        }

        $ordenPlan = 0;
        foreach ($datos['planes'] as $plan) {
            $nuevoPlan = $propuesta->planes()->create([
                'nombre' => $plan['nombre'],
                'descripcion' => trim((string) ($plan['descripcion'] ?? '')) ?: null,
                'orden' => $ordenPlan++,
            ]);

            $ordenLinea = 0;
            foreach ($plan['lineas'] as $linea) {
                $nuevoPlan->lineas()->create([
                    'descripcion' => $linea['descripcion'],
                    'detalle' => trim((string) ($linea['detalle'] ?? '')) ?: null,
                    'unidad' => $linea['unidad'],
                    'cantidad' => $linea['cantidad'],
                    'valor_unitario' => $linea['valor_unitario'],
                    'subtotal_calculado' => round($linea['cantidad'] * $linea['valor_unitario']),
                    'orden' => $ordenLinea++,
                ]);
            }

            $nuevoPlan->recalcularTotales();
        }

        return $propuesta;
    });

    session()->flash('status', $this->propuesta ? 'Propuesta actualizada.' : 'Propuesta creada.');

    $this->redirectRoute('gestion.propuestas.show', $propuesta, navigate: true);
};

?>

<div>
    <div class="py-12">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h1 class="text-lg font-semibold text-gray-900">
                        {{ $propuesta ? 'Editar propuesta '.$propuesta->numero_propuesta : 'Nueva propuesta comercial' }}
                    </h1>

                    @if (session('error'))
                        <div class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-700">
                            {{ session('error') }}
                        </div>
                    @endif

                    <form wire:submit="guardar" class="mt-6 space-y-8">
                        {{-- Datos generales --}}
                        <div class="space-y-6">
                            <div class="relative">
                                <x-input-label for="clienteSearch" value="Cliente" />

                                @if ($cliente_id)
                                    <div class="mt-1 flex items-center justify-between rounded-md border border-gray-300 px-3 py-2">
                                        <span class="text-sm text-gray-900">{{ $clienteSearch }}</span>
                                        <button type="button" wire:click="quitarCliente" class="text-xs text-teal-600 hover:text-teal-500">
                                            Cambiar
                                        </button>
                                    </div>
                                @else
                                    <x-text-input id="clienteSearch" wire:model.live.debounce.300ms="clienteSearch" type="text"
                                        placeholder="Buscar cliente por nombre..." class="mt-1 block w-full" autocomplete="off" />

                                    @if ($this->clientesSugeridos->isNotEmpty())
                                        <div class="absolute z-10 mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg">
                                            @foreach ($this->clientesSugeridos as $sugerido)
                                                <button type="button" wire:click="seleccionarCliente({{ $sugerido->id }})"
                                                    wire:key="sugerido-{{ $sugerido->id }}"
                                                    class="block w-full px-3 py-2 text-left text-sm hover:bg-gray-50">
                                                    {{ $sugerido->nombre }}
                                                    @if ($sugerido->nombre_empresa)
                                                        <span class="text-gray-500">— {{ $sugerido->nombre_empresa }}</span>
                                                    @endif
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif
                                <x-input-error :messages="$errors->get('cliente_id')" class="mt-2" />
                            </div>

                            @if ($cliente_id)
                                <div>
                                    <x-input-label for="cotizacion_id" value="Cotización vinculada (opcional)" />
                                    <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                                        <select id="cotizacion_id" wire:model.live="cotizacion_id"
                                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                            <option value="">Sin cotización</option>
                                            @foreach ($this->cotizacionesDelCliente as $opcion)
                                                <option value="{{ $opcion->id }}">{{ $opcion->numero_cotizacion }} — {{ Str::limit($opcion->descripcion, 60) }}</option>
                                            @endforeach
                                        </select>
                                        @if ($cotizacion_id)
                                            <button type="button" wire:click="agregarPlanDesdeCotizacion"
                                                class="shrink-0 rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                                                Copiar sus líneas como plan
                                            </button>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">Si la vinculas, el PDF muestra el número de la cotización.</p>
                                    <x-input-error :messages="$errors->get('cotizacion_id')" class="mt-2" />
                                </div>
                            @endif

                            <div>
                                <x-input-label for="titulo" value="Título" />
                                <x-text-input id="titulo" wire:model="titulo" type="text" class="mt-1 block w-full"
                                    placeholder="Ej: Renovación de hosting y dominio del sitio web institucional" />
                                <x-input-error :messages="$errors->get('titulo')" class="mt-2" />
                            </div>

                            <div class="grid gap-6 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="subtitulo" value="Subtítulo (opcional)" />
                                    <x-text-input id="subtitulo" wire:model="subtitulo" type="text" class="mt-1 block w-full"
                                        placeholder="Ej: Puerto Pesquero Artesanal de Lebu" />
                                    <x-input-error :messages="$errors->get('subtitulo')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="atencion" value="Atención (opcional)" />
                                    <x-text-input id="atencion" wire:model="atencion" type="text" class="mt-1 block w-full"
                                        placeholder="Ej: Sr. Juan Pérez" />
                                    <x-input-error :messages="$errors->get('atencion')" class="mt-2" />
                                </div>
                            </div>

                            <div class="grid gap-6 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="fecha_emision" value="Fecha de emisión" />
                                    <x-date-picker id="fecha_emision" model="fecha_emision" class="mt-1" />
                                    <x-input-error :messages="$errors->get('fecha_emision')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="fecha_validez" value="Válida hasta" />
                                    <x-date-picker id="fecha_validez" model="fecha_validez" class="mt-1" />
                                    <x-input-error :messages="$errors->get('fecha_validez')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        {{-- Secciones --}}
                        <div>
                            <div class="flex items-baseline justify-between">
                                <h2 class="text-sm font-semibold text-gray-900">Secciones del documento</h2>
                                <span class="text-xs text-gray-500">"- " viñeta · "### " subtítulo · "| a | b |" tabla · **negrita**</span>
                            </div>

                            <div class="mt-3 space-y-3">
                                @foreach ($secciones as $key => $seccion)
                                    <div class="rounded-md border border-gray-200 p-3" wire:key="seccion-{{ $key }}">
                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
                                            <div class="sm:flex-1">
                                                <input type="text" wire:model="secciones.{{ $key }}.titulo" placeholder="Título de la sección"
                                                    class="block w-full rounded-md border-gray-300 text-sm font-medium shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                <x-input-error :messages="$errors->get('secciones.'.$key.'.titulo')" class="mt-1" />
                                            </div>
                                            <select wire:model="secciones.{{ $key }}.ubicacion"
                                                class="block rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:w-52">
                                                @foreach (UbicacionSeccion::cases() as $ubicacion)
                                                    <option value="{{ $ubicacion->value }}">{{ $ubicacion->label() }}</option>
                                                @endforeach
                                            </select>
                                            <div class="flex items-center justify-end gap-3 sm:pt-2">
                                                <button type="button" wire:click="moverSeccion('{{ $key }}', -1)" class="text-sm text-gray-500 hover:text-gray-700" title="Subir">↑</button>
                                                <button type="button" wire:click="moverSeccion('{{ $key }}', 1)" class="text-sm text-gray-500 hover:text-gray-700" title="Bajar">↓</button>
                                                <button type="button" wire:click="quitarSeccion('{{ $key }}')"
                                                    wire:confirm="¿Quitar esta sección?" class="text-sm text-red-600 hover:text-red-500">Quitar</button>
                                            </div>
                                        </div>
                                        <textarea wire:model="secciones.{{ $key }}.contenido" rows="4"
                                            class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                                        <x-input-error :messages="$errors->get('secciones.'.$key.'.contenido')" class="mt-1" />
                                    </div>
                                @endforeach
                            </div>

                            <button type="button" wire:click="agregarSeccion" class="mt-3 text-sm font-medium text-teal-600 hover:text-teal-500">
                                + Agregar sección
                            </button>
                        </div>

                        {{-- Planes --}}
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900">Propuesta económica</h2>
                            <p class="mt-1 text-xs text-gray-500">Cada plan es una alternativa con sus propios valores. Los montos son netos; el IVA se calcula aparte.</p>
                            <x-input-error :messages="$errors->get('planes')" class="mt-2" />

                            <div class="mt-3 space-y-4">
                                @foreach ($planes as $planKey => $plan)
                                    <div class="rounded-md border border-gray-300 bg-gray-50 p-4" wire:key="plan-{{ $planKey }}">
                                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
                                            <div class="sm:flex-1">
                                                <input type="text" wire:model="planes.{{ $planKey }}.nombre" placeholder="Nombre del plan (ej: Plan Base)"
                                                    class="block w-full rounded-md border-gray-300 text-sm font-semibold shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                <x-input-error :messages="$errors->get('planes.'.$planKey.'.nombre')" class="mt-1" />
                                            </div>
                                            @if (count($planes) > 1)
                                                <button type="button" wire:click="quitarPlan('{{ $planKey }}')" wire:confirm="¿Quitar este plan y sus líneas?"
                                                    class="text-sm text-red-600 hover:text-red-500 sm:pt-2">Quitar plan</button>
                                            @endif
                                        </div>
                                        <input type="text" wire:model="planes.{{ $planKey }}.descripcion" placeholder="Descripción breve del plan (opcional)"
                                            class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">

                                        <div class="mt-3 space-y-2">
                                            @foreach ($plan['lineas'] as $lineaKey => $linea)
                                                <div class="rounded-md border border-gray-200 bg-white p-3" wire:key="linea-{{ $planKey }}-{{ $lineaKey }}">
                                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
                                                        <div class="sm:flex-1">
                                                            <input type="text" wire:model="planes.{{ $planKey }}.lineas.{{ $lineaKey }}.descripcion" placeholder="Detalle"
                                                                class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                            <x-input-error :messages="$errors->get('planes.'.$planKey.'.lineas.'.$lineaKey.'.descripcion')" class="mt-1" />
                                                            <input type="text" wire:model="planes.{{ $planKey }}.lineas.{{ $lineaKey }}.detalle" placeholder="Nota bajo el detalle (opcional)"
                                                                class="mt-1 block w-full rounded-md border-gray-200 text-xs text-gray-600 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                        </div>
                                                        <div class="sm:w-24">
                                                            <input type="text" wire:model="planes.{{ $planKey }}.lineas.{{ $lineaKey }}.unidad" placeholder="Unidad"
                                                                class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                            <x-input-error :messages="$errors->get('planes.'.$planKey.'.lineas.'.$lineaKey.'.unidad')" class="mt-1" />
                                                        </div>
                                                        <div class="sm:w-20">
                                                            <input type="number" step="0.01" min="0" wire:model.live.debounce.400ms="planes.{{ $planKey }}.lineas.{{ $lineaKey }}.cantidad" placeholder="Cant."
                                                                class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                            <x-input-error :messages="$errors->get('planes.'.$planKey.'.lineas.'.$lineaKey.'.cantidad')" class="mt-1" />
                                                        </div>
                                                        <div class="sm:w-32">
                                                            <input type="number" step="1" min="0" wire:model.live.debounce.400ms="planes.{{ $planKey }}.lineas.{{ $lineaKey }}.valor_unitario" placeholder="Valor unitario"
                                                                class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                            <x-input-error :messages="$errors->get('planes.'.$planKey.'.lineas.'.$lineaKey.'.valor_unitario')" class="mt-1" />
                                                        </div>
                                                        <div class="flex items-center justify-end sm:w-28 sm:pt-2">
                                                            <span class="text-sm text-gray-500">
                                                                ${{ number_format(round((float) ($linea['cantidad'] ?? 0) * (float) ($linea['valor_unitario'] ?? 0)), 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                        <div class="flex justify-end sm:pt-1.5">
                                                            <button type="button" wire:click="quitarLinea('{{ $planKey }}', '{{ $lineaKey }}')"
                                                                class="text-sm text-red-600 hover:text-red-500">Quitar</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <button type="button" wire:click="agregarLinea('{{ $planKey }}')"
                                                class="text-sm font-medium text-teal-600 hover:text-teal-500">
                                                + Agregar línea
                                            </button>

                                            @php($totales = $this->totalesPlanes[$planKey] ?? ['neto' => 0, 'iva' => 0, 'total' => 0])
                                            <dl class="w-full max-w-xs space-y-1 text-sm">
                                                <div class="flex justify-between"><dt class="text-gray-500">Neto</dt><dd>${{ number_format($totales['neto'], 0, ',', '.') }}</dd></div>
                                                <div class="flex justify-between"><dt class="text-gray-500">IVA (19%)</dt><dd>${{ number_format($totales['iva'], 0, ',', '.') }}</dd></div>
                                                <div class="flex justify-between border-t border-gray-200 pt-1 font-semibold"><dt>Total</dt><dd>${{ number_format($totales['total'], 0, ',', '.') }}</dd></div>
                                            </dl>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <button type="button" wire:click="agregarPlan" class="mt-3 text-sm font-medium text-teal-600 hover:text-teal-500">
                                + Agregar plan
                            </button>
                        </div>

                        {{-- Acciones --}}
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ $propuesta ? route('gestion.propuestas.show', $propuesta) : route('gestion.propuestas.index') }}"
                                wire:navigate class="text-sm text-gray-600 hover:text-gray-900">
                                Cancelar
                            </a>
                            <x-primary-button>
                                {{ $propuesta ? 'Guardar cambios' : 'Guardar borrador' }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
