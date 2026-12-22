<?php

use App\Models\CompraAgilSeguimiento;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use function Livewire\Volt\{computed, layout, state};

layout('layouts.gestion');

state([
    'vista' => 'buscar',
    'q' => '',
    'region' => '',
    'estado' => 'publicada',
    'numeroPagina' => 1,
    'resultados' => [],
    'paginacion' => null,
    'buscado' => false,
    'error' => '',
    'detalle' => null,
    'detalleCodigo' => null,
    'detalleError' => '',
    'editandoNotaId' => null,
    'notaEnEdicion' => '',
    'filtroInstitucion' => '',
]);

$regiones = computed(fn () => [
    15 => 'Arica y Parinacota',
    1 => 'Tarapacá',
    2 => 'Antofagasta',
    3 => 'Atacama',
    4 => 'Coquimbo',
    5 => 'Valparaíso',
    13 => 'Metropolitana de Santiago',
    6 => "O'Higgins",
    7 => 'Maule',
    16 => 'Ñuble',
    8 => 'Biobío',
    9 => 'La Araucanía',
    14 => 'Los Ríos',
    10 => 'Los Lagos',
    11 => 'Aysén',
    12 => 'Magallanes',
]);

$estados = computed(fn () => [
    'publicada' => 'Publicadas (abiertas)',
    'proveedor_seleccionado' => 'Proveedor seleccionado',
    'cerrada' => 'Cerradas',
    'desierta' => 'Desiertas',
    'cancelada' => 'Canceladas',
]);

$guardados = computed(fn () => CompraAgilSeguimiento::query()
    ->where('user_id', auth()->id())
    ->latest()
    ->get());

$codigosGuardados = computed(fn () => $this->guardados->pluck('codigo')->all());

/**
 * Filtros rápidos por tipo de institución. Como la API de Mercado Público sólo
 * permite filtrar por región, estas coincidencias se aplican sobre el organismo
 * comprador de nuestro lado. Los patrones van sin tildes ni ñ para compararlos
 * con el nombre del organismo normalizado.
 */
$institucionFiltros = computed(fn () => [
    'arauco' => [
        'label' => 'Provincia de Arauco',
        'patrones' => ['arauco', 'canete', 'contulmo', 'curanilahue', 'lebu', 'los alamos', 'tirua'],
    ],
    'salud' => [
        'label' => 'Salud y Hospitales',
        'patrones' => ['hospital', 'salud', 'cesfam', 'cecosf', 'complejo asistencial', 'posta'],
    ],
    'municipalidades' => [
        'label' => 'Municipalidades',
        'patrones' => ['municipalidad'],
    ],
]);

/**
 * Consulta el listado de compras ágiles a la API de Mercado Público
 * con los filtros actuales. Cachea las respuestas correctas 5 minutos.
 */
$cargarResultados = function () {
    $this->error = '';
    $this->buscado = true;

    $ticket = config('services.mercadopublico.ticket');

    if (blank($ticket)) {
        $this->error = 'Falta configurar el ticket de Mercado Público (variable MERCADOPUBLICO_TICKET).';
        $this->resultados = [];
        $this->paginacion = null;

        return;
    }

    $params = array_filter([
        'q' => trim($this->q),
        'region' => $this->region,
        'estado' => $this->estado,
        'numero_pagina' => $this->numeroPagina,
        'tamano_pagina' => 20,
    ], fn ($value) => $value !== '' && $value !== null);

    $base = rtrim((string) config('services.mercadopublico.base_url'), '/');
    $cacheKey = 'compra-agil:list:'.md5(json_encode($params));

    $data = Cache::get($cacheKey);

    if ($data === null) {
        try {
            $response = Http::withHeaders(['ticket' => $ticket])
                ->timeout((int) config('services.mercadopublico.timeout', 30))
                ->get($base.'/v2/compra-agil', $params);
        } catch (\Throwable $e) {
            report($e);
            $this->error = 'No se pudo conectar con Mercado Público. Vuelve a intentar en unos segundos.';
            $this->resultados = [];
            $this->paginacion = null;

            return;
        }

        $data = $response->json();

        if ($response->successful() && is_array($data) && ($data['success'] ?? null) === 'OK') {
            Cache::put($cacheKey, $data, now()->addMinutes(5));
        }
    }

    if (! is_array($data) || ($data['success'] ?? null) !== 'OK') {
        $this->error = data_get($data, 'errors.0.detalle')
            ?? data_get($data, 'errors.0.mensaje')
            ?? 'Mercado Público no respondió correctamente. Vuelve a intentar en unos segundos.';
        $this->resultados = [];
        $this->paginacion = null;

        return;
    }

    $this->resultados = data_get($data, 'payload.items', []);
    $this->paginacion = data_get($data, 'payload.paginacion');
};

$buscar = function () {
    $this->vista = 'buscar';
    $termino = trim($this->q);

    // Si el término es un código de compra ágil (ej: 1368068-27-COT26),
    // abrir directamente el detalle del proceso en vez de buscar por texto.
    if ($termino !== '' && preg_match('/^\d+(?:-\d+)+-COT\d+$/i', $termino)) {
        $this->verDetalle(strtoupper($termino));

        return;
    }

    $this->numeroPagina = 1;
    $this->cargar();
};

$irAPagina = function (int $pagina) {
    $totalPaginas = (int) data_get($this->paginacion, 'total_paginas', 1);

    if ($pagina < 1 || $pagina > $totalPaginas) {
        return;
    }

    $this->numeroPagina = $pagina;
    $this->cargar();
};

/**
 * Decide si buscar normalmente (paginando en la API) o con un filtro de
 * institución activo (escaneando la región y filtrando por organismo).
 */
$cargar = function () {
    if ($this->filtroInstitucion !== '') {
        $this->cargarPorInstitucion();

        return;
    }

    $this->cargarResultados();
};

/**
 * Activa o desactiva un filtro rápido por institución y vuelve a buscar.
 */
$filtrarPorInstitucion = function (string $filtro) {
    $this->filtroInstitucion = ($this->filtroInstitucion === $filtro) ? '' : $filtro;

    // Las comunas de la Provincia de Arauco están en la Región del Biobío.
    if ($this->filtroInstitucion === 'arauco') {
        $this->region = '8';
    } elseif ($this->filtroInstitucion !== '' && $this->region === '') {
        $this->region = '8';
    }

    $this->buscar();
};

/**
 * Recorre las compras ágiles de una región (la API no filtra por institución) y
 * las cachea 10 minutos. Devuelve el arreglo de ítems, o null si falla la primera
 * página (en ese caso deja el mensaje de error listo para mostrar).
 *
 * @return array<int, array<string, mixed>>|null
 */
$escanearRegion = function (string $region): ?array {
    $ticket = config('services.mercadopublico.ticket');
    $base = rtrim((string) config('services.mercadopublico.base_url'), '/');
    $maxPaginas = 6;
    $items = [];

    for ($pagina = 1; $pagina <= $maxPaginas; $pagina++) {
        $params = array_filter([
            'region' => $region,
            'estado' => $this->estado,
            'numero_pagina' => $pagina,
            'tamano_pagina' => 50,
        ], fn ($value) => $value !== '' && $value !== null);

        try {
            $response = Http::withHeaders(['ticket' => $ticket])
                ->timeout((int) config('services.mercadopublico.timeout', 30))
                ->get($base.'/v2/compra-agil', $params);
        } catch (\Throwable $e) {
            report($e);

            if ($items === []) {
                $this->error = 'No se pudo conectar con Mercado Público. Vuelve a intentar en unos segundos.';

                return null;
            }

            break;
        }

        $data = $response->json();

        if (! $response->successful() || ! is_array($data) || ($data['success'] ?? null) !== 'OK') {
            if ($items === []) {
                $this->error = data_get($data, 'errors.0.detalle')
                    ?? data_get($data, 'errors.0.mensaje')
                    ?? 'Mercado Público no respondió correctamente. Vuelve a intentar en unos segundos.';

                return null;
            }

            break;
        }

        $items = array_merge($items, data_get($data, 'payload.items', []));

        if ($pagina >= (int) data_get($data, 'payload.paginacion.total_paginas', 1)) {
            break;
        }
    }

    return $items;
};

/**
 * Busca aplicando un filtro rápido por institución: escanea la región (por
 * defecto Biobío) y filtra por el organismo comprador, con paginación local.
 */
$cargarPorInstitucion = function () {
    $this->error = '';
    $this->buscado = true;

    if (blank(config('services.mercadopublico.ticket'))) {
        $this->error = 'Falta configurar el ticket de Mercado Público (variable MERCADOPUBLICO_TICKET).';
        $this->resultados = [];
        $this->paginacion = null;

        return;
    }

    $region = $this->region !== '' ? $this->region : '8';
    $cacheKey = 'compra-agil:scan:'.md5($region.'|'.$this->estado);

    $items = Cache::get($cacheKey);

    if ($items === null) {
        $items = $this->escanearRegion($region);

        if ($items === null) {
            $this->resultados = [];
            $this->paginacion = null;

            return;
        }

        Cache::put($cacheKey, $items, now()->addMinutes(10));
    }

    $normalizar = fn (string $texto) => strtr(mb_strtolower($texto), [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u',
    ]);

    $patrones = data_get($this->institucionFiltros, $this->filtroInstitucion.'.patrones', []);
    $q = $normalizar(trim($this->q));

    $filtrados = array_values(array_filter($items, function ($item) use ($patrones, $normalizar, $q) {
        $organismo = $normalizar((string) data_get($item, 'institucion.organismo_comprador'));

        $coincide = empty($patrones) || collect($patrones)->contains(fn ($patron) => str_contains($organismo, $patron));

        if (! $coincide) {
            return false;
        }

        if ($q !== '') {
            return str_contains($normalizar((string) data_get($item, 'nombre')).' '.$organismo, $q);
        }

        return true;
    }));

    $porPagina = 20;
    $total = count($filtrados);
    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(max(1, $this->numeroPagina), $totalPaginas);
    $this->numeroPagina = $pagina;

    $this->resultados = array_slice($filtrados, ($pagina - 1) * $porPagina, $porPagina);
    $this->paginacion = [
        'total_resultados' => $total,
        'numero_pagina' => $pagina,
        'total_paginas' => $totalPaginas,
        'tamano_pagina' => $porPagina,
    ];
};

/**
 * Carga el detalle de una compra ágil específica. El endpoint de detalle
 * a veces responde 504, por eso se reintenta y se cachea 10 minutos.
 */
$verDetalle = function (string $codigo) {
    $this->detalleError = '';
    $this->detalleCodigo = $codigo;
    $this->detalle = null;

    $ticket = config('services.mercadopublico.ticket');

    if (blank($ticket)) {
        $this->detalleError = 'Falta configurar el ticket de Mercado Público.';

        return;
    }

    $base = rtrim((string) config('services.mercadopublico.base_url'), '/');
    $cacheKey = 'compra-agil:detalle:'.md5($codigo);

    $data = Cache::get($cacheKey);

    if ($data === null) {
        try {
            $response = Http::withHeaders(['ticket' => $ticket])
                ->timeout((int) config('services.mercadopublico.timeout', 30))
                ->retry(1, 2000, throw: false)
                ->get($base.'/v2/compra-agil/'.$codigo);
        } catch (\Throwable $e) {
            report($e);
            $this->detalleError = 'No se pudo cargar el detalle. Vuelve a intentar en unos segundos.';

            return;
        }

        $data = $response->json();

        if ($response->successful() && is_array($data) && ($data['success'] ?? null) === 'OK') {
            Cache::put($cacheKey, $data, now()->addMinutes(10));
        }
    }

    if (! is_array($data) || ($data['success'] ?? null) !== 'OK') {
        $this->detalleError = data_get($data, 'errors.0.detalle')
            ?? 'No se pudo cargar el detalle (el servicio de Mercado Público a veces responde lento; reintenta).';

        return;
    }

    $this->detalle = data_get($data, 'payload');
};

$cerrarDetalle = function () {
    $this->detalle = null;
    $this->detalleCodigo = null;
    $this->detalleError = '';
};

/**
 * Guarda (o actualiza el snapshot de) un proceso para seguimiento posterior,
 * tomando los datos del resultado del listado o del detalle abierto.
 */
$guardar = function (string $codigo) {
    $fuente = collect($this->resultados)->firstWhere('codigo', $codigo);

    if (! $fuente && data_get($this->detalle, 'codigo') === $codigo) {
        $fuente = $this->detalle;
    }

    $fuente = $fuente ?: ['codigo' => $codigo];

    CompraAgilSeguimiento::updateOrCreate(
        ['user_id' => auth()->id(), 'codigo' => $codigo],
        [
            'nombre' => data_get($fuente, 'nombre'),
            'organismo' => data_get($fuente, 'institucion.organismo_comprador'),
            'nombre_region' => trim((string) data_get($fuente, 'institucion.nombre_region')) ?: null,
            'monto_disponible' => data_get($fuente, 'montos.monto_disponible_clp') ?? data_get($fuente, 'presupuesto.monto_disponible_clp'),
            'estado' => data_get($fuente, 'estado.codigo'),
            'fecha_cierre' => data_get($fuente, 'fechas.fecha_cierre'),
        ],
    );
};

$quitarGuardado = function (string $codigo) {
    CompraAgilSeguimiento::query()
        ->where('user_id', auth()->id())
        ->where('codigo', $codigo)
        ->delete();

    $this->editandoNotaId = null;
    $this->notaEnEdicion = '';
};

$editarNota = function (int $id) {
    $registro = CompraAgilSeguimiento::query()
        ->where('user_id', auth()->id())
        ->find($id);

    if (! $registro) {
        return;
    }

    $this->editandoNotaId = $registro->id;
    $this->notaEnEdicion = (string) $registro->notas;
};

$guardarNota = function () {
    $registro = CompraAgilSeguimiento::query()
        ->where('user_id', auth()->id())
        ->find($this->editandoNotaId);

    if ($registro) {
        $registro->update(['notas' => trim($this->notaEnEdicion) ?: null]);
    }

    $this->editandoNotaId = null;
    $this->notaEnEdicion = '';
};

$cancelarNota = function () {
    $this->editandoNotaId = null;
    $this->notaEnEdicion = '';
};

?>

@php
    $badgeEstado = fn (?string $codigo) => match ($codigo) {
        'publicada' => 'bg-green-50 text-green-700',
        'proveedor_seleccionado' => 'bg-blue-50 text-blue-700',
        'cerrada' => 'bg-slate-100 text-slate-700',
        'desierta' => 'bg-amber-50 text-amber-700',
        'cancelada' => 'bg-red-50 text-red-700',
        default => 'bg-slate-100 text-slate-700',
    };
    $glosaEstado = fn (?string $codigo) => match ($codigo) {
        'publicada' => 'Publicada',
        'proveedor_seleccionado' => 'Proveedor seleccionado',
        'cerrada' => 'Cerrada',
        'desierta' => 'Desierta',
        'cancelada' => 'Cancelada',
        default => $codigo ? ucfirst($codigo) : '—',
    };
    $clp = fn ($monto) => '$'.number_format((int) $monto, 0, ',', '.');
@endphp

<div>
    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    {{-- Encabezado --}}
                    <div class="flex flex-col gap-1">
                        <h1 class="text-lg font-semibold text-gray-900">Compra Ágil — Mercado Público</h1>
                        <p class="text-sm text-gray-500">
                            Busca oportunidades de compra ágil publicadas por organismos del Estado. Los datos provienen
                            de la API pública de Mercado Público (ChileCompra).
                        </p>
                    </div>

                    {{-- Pestañas Buscar / Guardados --}}
                    <div class="mt-5 flex gap-2 border-b border-gray-200">
                        <button type="button" wire:click="$set('vista', 'buscar')"
                            @class([
                                'border-b-2 px-3 py-2 text-sm font-medium',
                                'border-teal-600 text-teal-700' => $vista === 'buscar',
                                'border-transparent text-gray-500 hover:text-gray-700' => $vista !== 'buscar',
                            ])>
                            Buscar
                        </button>
                        <button type="button" wire:click="$set('vista', 'guardados')"
                            @class([
                                'border-b-2 px-3 py-2 text-sm font-medium',
                                'border-teal-600 text-teal-700' => $vista === 'guardados',
                                'border-transparent text-gray-500 hover:text-gray-700' => $vista !== 'guardados',
                            ])>
                            Guardados ({{ count($this->guardados) }})
                        </button>
                    </div>

                    {{-- ============================= VISTA BUSCAR ============================= --}}
                    @if ($vista === 'buscar')
                        {{-- Error --}}
                        @if ($error)
                            <div class="mt-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-700">
                                {{ $error }}
                            </div>
                        @endif

                        {{-- Filtros --}}
                        <form wire:submit="buscar" class="mt-6 flex flex-col gap-4 lg:flex-row lg:items-end">
                            <div class="flex-1">
                                <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">Palabra clave</label>
                                <input type="search" wire:model="q"
                                    placeholder="Palabra clave o ID del proceso (ej: 1368068-27-COT26)"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                            </div>

                            <div class="lg:w-56">
                                <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">Región</label>
                                <select wire:model="region"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                    <option value="">Todo el país</option>
                                    @foreach ($this->regiones as $codigo => $nombre)
                                        <option value="{{ $codigo }}">{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:w-56">
                                <label class="block text-xs font-medium uppercase tracking-wide text-gray-500">Estado</label>
                                <select wire:model="estado"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                    <option value="">Todos</option>
                                    @foreach ($this->estados as $codigo => $glosa)
                                        <option value="{{ $codigo }}">{{ $glosa }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <button type="submit" wire:loading.attr="disabled" wire:target="buscar"
                                    class="inline-flex w-full items-center justify-center rounded-md bg-teal-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-500 disabled:opacity-60 lg:w-auto">
                                    <span wire:loading.remove wire:target="buscar">Buscar</span>
                                    <span wire:loading wire:target="buscar">Buscando…</span>
                                </button>
                            </div>
                        </form>

                        {{-- Filtros rápidos por institución --}}
                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium uppercase tracking-wide text-gray-500">Institución:</span>
                            <button type="button" wire:click="filtrarPorInstitucion('')"
                                @class([
                                    'rounded-full px-3 py-1 text-xs font-medium transition',
                                    'bg-teal-600 text-white' => $filtroInstitucion === '',
                                    'bg-gray-100 text-gray-600 hover:bg-gray-200' => $filtroInstitucion !== '',
                                ])>
                                Todas
                            </button>
                            @foreach ($this->institucionFiltros as $clave => $f)
                                <button type="button" wire:click="filtrarPorInstitucion('{{ $clave }}')"
                                    @class([
                                        'rounded-full px-3 py-1 text-xs font-medium transition',
                                        'bg-teal-600 text-white' => $filtroInstitucion === $clave,
                                        'bg-gray-100 text-gray-600 hover:bg-gray-200' => $filtroInstitucion !== $clave,
                                    ])>
                                    {{ $f['label'] }}
                                </button>
                            @endforeach
                        </div>
                        @if ($filtroInstitucion)
                            <p class="mt-2 text-xs text-gray-400">
                                Mostrando sólo <span class="font-medium text-gray-600">{{ data_get($this->institucionFiltros, $filtroInstitucion.'.label') }}</span>
                                dentro de la región seleccionada. Se revisan las compras ágiles publicadas de la región, así que la primera carga puede tardar.
                            </p>
                        @endif

                        {{-- Indicador de carga --}}
                        <div wire:loading wire:target="buscar, irAPagina, filtrarPorInstitucion" class="mt-4 text-sm text-teal-700">
                            Consultando Mercado Público… puede tardar unos segundos.
                        </div>

                        {{-- Resultados --}}
                        @if ($buscado && ! $error)
                            <div wire:loading.class="opacity-50" wire:target="buscar, irAPagina, filtrarPorInstitucion">
                                <div class="mt-6 overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead>
                                            <tr>
                                                <th class="py-3 pr-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Estado</th>
                                                <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Oportunidad</th>
                                                <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Región</th>
                                                <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Monto disponible</th>
                                                <th class="px-3 py-3 text-center text-xs font-medium uppercase tracking-wide text-gray-500" title="Cotizaciones recibidas de proveedores">Cotizaciones</th>
                                                <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Cierre</th>
                                                <th class="py-3 pl-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Acción</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            @forelse ($resultados as $item)
                                                <tr wire:key="ca-{{ $item['codigo'] }}">
                                                    <td class="py-3 pr-3">
                                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeEstado(data_get($item, 'estado.codigo')) }}">
                                                            {{ data_get($item, 'estado.glosa', '—') }}
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-3 text-sm text-gray-900">
                                                        {{ data_get($item, 'nombre', '—') }}
                                                        <span class="block text-xs text-gray-500">{{ data_get($item, 'institucion.organismo_comprador') }}</span>
                                                        <span class="mt-0.5 inline-flex items-center gap-1 text-xs text-gray-400">
                                                            {{ data_get($item, 'codigo') }}
                                                            <x-copiar-id :texto="data_get($item, 'codigo')" />
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-3 text-sm text-gray-500">{{ trim((string) data_get($item, 'institucion.nombre_region')) ?: '—' }}</td>
                                                    <td class="px-3 py-3 text-right text-sm text-gray-900">{{ $clp(data_get($item, 'montos.monto_disponible_clp', 0)) }}</td>
                                                    <td class="px-3 py-3 text-center text-sm text-gray-700">{{ (int) data_get($item, 'resumen.total_ofertas_recibidas', 0) }}</td>
                                                    <td class="px-3 py-3 text-sm text-gray-500">{{ data_get($item, 'fechas.fecha_cierre', '—') }}</td>
                                                    <td class="py-3 pl-3 text-right text-sm">
                                                        <div class="flex items-center justify-end gap-3">
                                                            @if (in_array(data_get($item, 'codigo'), $this->codigosGuardados, true))
                                                                <button type="button" wire:click="quitarGuardado('{{ $item['codigo'] }}')"
                                                                    class="font-medium text-amber-600 hover:text-amber-500" title="Quitar de guardados">
                                                                    ★ Guardada
                                                                </button>
                                                            @else
                                                                <button type="button" wire:click="guardar('{{ $item['codigo'] }}')"
                                                                    class="font-medium text-gray-500 hover:text-gray-700" title="Guardar para seguimiento">
                                                                    ☆ Guardar
                                                                </button>
                                                            @endif
                                                            <button type="button" wire:click="verDetalle('{{ $item['codigo'] }}')"
                                                                wire:loading.attr="disabled" wire:target="verDetalle"
                                                                class="font-medium text-teal-600 hover:text-teal-500">
                                                                Ver detalle
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="py-8 text-center text-sm text-gray-500">
                                                        @if ($filtroInstitucion)
                                                            No hay compras ágiles de {{ data_get($this->institucionFiltros, $filtroInstitucion.'.label') }} en la región seleccionada ahora mismo.
                                                        @else
                                                            No se encontraron compras ágiles con esos filtros.
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                {{-- Paginación --}}
                                @if ($paginacion && ($paginacion['total_resultados'] ?? 0) > 0)
                                    <div class="mt-6 flex flex-col gap-3 text-sm text-gray-600 sm:flex-row sm:items-center sm:justify-between">
                                        <span>
                                            {{ number_format((int) ($paginacion['total_resultados'] ?? 0), 0, ',', '.') }} resultados ·
                                            página {{ $paginacion['numero_pagina'] ?? 1 }} de {{ $paginacion['total_paginas'] ?? 1 }}
                                        </span>
                                        <div class="flex gap-2">
                                            <button type="button" wire:click="irAPagina({{ $numeroPagina - 1 }})"
                                                @disabled($numeroPagina <= 1)
                                                class="rounded-md border border-gray-300 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-40">
                                                ← Anterior
                                            </button>
                                            <button type="button" wire:click="irAPagina({{ $numeroPagina + 1 }})"
                                                @disabled($numeroPagina >= (int) ($paginacion['total_paginas'] ?? 1))
                                                class="rounded-md border border-gray-300 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-40">
                                                Siguiente →
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @elseif (! $buscado)
                            <div class="mt-6 rounded-md border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500">
                                Usa los filtros y presiona <span class="font-medium text-gray-700">Buscar</span> para ver las compras ágiles publicadas.
                            </div>
                        @endif
                    @endif

                    {{-- ============================ VISTA GUARDADOS =========================== --}}
                    @if ($vista === 'guardados')
                        <div class="mt-6 space-y-4">
                            @forelse ($this->guardados as $g)
                                <div wire:key="guardado-{{ $g->id }}" class="rounded-lg border border-gray-200 p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeEstado($g->estado) }}">
                                                    {{ $glosaEstado($g->estado) }}
                                                </span>
                                                <span class="text-sm font-medium text-gray-900">{{ $g->nombre ?? 'Proceso '.$g->codigo }}</span>
                                            </div>
                                            <p class="mt-0.5 text-xs text-gray-500">{{ $g->organismo }}</p>
                                            <span class="mt-0.5 inline-flex items-center gap-1 text-xs text-gray-400">
                                                {{ $g->codigo }}
                                                <x-copiar-id :texto="$g->codigo" />
                                            </span>
                                        </div>
                                        <div class="text-right text-sm">
                                            <div class="font-medium text-gray-900">{{ $clp($g->monto_disponible) }}</div>
                                            <div class="text-xs text-gray-500">Cierre: {{ $g->fecha_cierre ?? '—' }}</div>
                                            <div class="text-xs text-gray-500">{{ $g->nombre_region }}</div>
                                        </div>
                                    </div>

                                    {{-- Notas de seguimiento --}}
                                    <div class="mt-3 rounded-md bg-gray-50 p-3">
                                        @if ($editandoNotaId === $g->id)
                                            <textarea wire:model="notaEnEdicion" rows="3"
                                                placeholder="Anota lo que necesites para hacerle seguimiento…"
                                                class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                                            <div class="mt-2 flex gap-2">
                                                <button type="button" wire:click="guardarNota"
                                                    class="rounded-md bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-500">
                                                    Guardar nota
                                                </button>
                                                <button type="button" wire:click="cancelarNota"
                                                    class="rounded-md bg-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-300">
                                                    Cancelar
                                                </button>
                                            </div>
                                        @else
                                            <div class="flex items-start justify-between gap-3">
                                                <p class="whitespace-pre-line text-sm text-gray-700">
                                                    @if ($g->notas)
                                                        {{ $g->notas }}
                                                    @else
                                                        <span class="italic text-gray-400">Sin notas de seguimiento.</span>
                                                    @endif
                                                </p>
                                                <button type="button" wire:click="editarNota({{ $g->id }})"
                                                    class="shrink-0 text-xs font-medium text-teal-600 hover:text-teal-500">
                                                    {{ $g->notas ? 'Editar nota' : 'Agregar nota' }}
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Acciones --}}
                                    <div class="mt-3 flex gap-4 border-t border-gray-100 pt-3 text-sm">
                                        <button type="button" wire:click="verDetalle('{{ $g->codigo }}')"
                                            wire:loading.attr="disabled" wire:target="verDetalle"
                                            class="font-medium text-teal-600 hover:text-teal-500">
                                            Ver detalle
                                        </button>
                                        <button type="button" wire:click="quitarGuardado('{{ $g->codigo }}')"
                                            wire:confirm="¿Quitar este proceso de tus guardados?"
                                            class="font-medium text-red-600 hover:text-red-500">
                                            Quitar
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-md border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500">
                                    Aún no has guardado procesos. En la pestaña <span class="font-medium text-gray-700">Buscar</span>,
                                    usa <span class="font-medium text-gray-700">☆ Guardar</span> para seguirlos desde aquí.
                                </div>
                            @endforelse
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal de detalle --}}
    @if ($detalleCodigo)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/40 p-4" wire:key="detalle-{{ $detalleCodigo }}">
            <div class="mx-auto mt-10 w-full max-w-3xl rounded-lg bg-white shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">{{ data_get($detalle, 'nombre', 'Detalle de la compra ágil') }}</h2>
                        <span class="inline-flex items-center gap-1 text-xs text-gray-400">
                            {{ $detalleCodigo }}
                            <x-copiar-id :texto="$detalleCodigo" />
                        </span>
                    </div>
                    <button type="button" wire:click="cerrarDetalle" class="rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                        <span class="sr-only">Cerrar</span>
                        ✕
                    </button>
                </div>

                <div class="max-h-[70vh] overflow-y-auto px-6 py-4">
                    @if ($detalleError)
                        <div class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-700">{{ $detalleError }}</div>
                    @elseif ($detalle)
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeEstado(data_get($detalle, 'estado.codigo')) }}">
                                    {{ data_get($detalle, 'estado.glosa', '—') }}
                                </span>
                                <span class="text-sm text-gray-500">{{ data_get($detalle, 'institucion.organismo_comprador') }}</span>
                            </div>

                            @if (data_get($detalle, 'descripcion'))
                                <p class="text-sm text-gray-700">{{ data_get($detalle, 'descripcion') }}</p>
                            @endif

                            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Región</dt>
                                    <dd class="text-gray-800">{{ trim((string) data_get($detalle, 'institucion.nombre_region')) ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">RUT organismo</dt>
                                    <dd class="text-gray-800">{{ data_get($detalle, 'institucion.rut', '—') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Presupuesto {{ data_get($detalle, 'presupuesto.tipo_presupuesto') }}</dt>
                                    <dd class="text-gray-800">{{ $clp(data_get($detalle, 'presupuesto.monto_disponible_clp', 0)) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Cierre</dt>
                                    <dd class="text-gray-800">{{ data_get($detalle, 'fechas.fecha_cierre', '—') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Cotizaciones recibidas</dt>
                                    <dd class="text-gray-800">{{ (int) data_get($detalle, 'resumen.total_ofertas_recibidas', 0) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Publicación</dt>
                                    <dd class="text-gray-800">{{ data_get($detalle, 'fechas.fecha_publicacion', '—') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-400">Entrega</dt>
                                    <dd class="text-gray-800">
                                        {{ data_get($detalle, 'entrega.direccion_entrega', '—') }}
                                        @if (data_get($detalle, 'entrega.plazo_entrega_dias'))
                                            <span class="block text-xs text-gray-500">Plazo: {{ data_get($detalle, 'entrega.plazo_entrega_dias') }} día(s)</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            @if (filled(data_get($detalle, 'productos_solicitados')))
                                <div>
                                    <h3 class="mb-2 text-xs font-medium uppercase tracking-wide text-gray-400">Productos solicitados</h3>
                                    <div class="overflow-x-auto rounded-md border border-gray-200">
                                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th class="px-3 py-2 text-left font-medium text-gray-500">Producto</th>
                                                    <th class="px-3 py-2 text-right font-medium text-gray-500">Cantidad</th>
                                                    <th class="px-3 py-2 text-left font-medium text-gray-500">Unidad</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100">
                                                @foreach (data_get($detalle, 'productos_solicitados', []) as $producto)
                                                    <tr>
                                                        <td class="px-3 py-2 text-gray-800">
                                                            {{ data_get($producto, 'nombre', '—') }}
                                                            @if (data_get($producto, 'descripcion'))
                                                                <span class="block text-xs text-gray-500">{{ data_get($producto, 'descripcion') }}</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-3 py-2 text-right text-gray-800">{{ data_get($producto, 'cantidad', '—') }}</td>
                                                        <td class="px-3 py-2 text-gray-800">{{ data_get($producto, 'unidad_medida', '—') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            @if (filled(data_get($detalle, 'documentos')))
                                <div>
                                    <h3 class="mb-2 text-xs font-medium uppercase tracking-wide text-gray-400">Documentos adjuntos</h3>
                                    <ul class="list-inside list-disc text-sm text-gray-700">
                                        @foreach (data_get($detalle, 'documentos', []) as $documento)
                                            <li>{{ data_get($documento, 'nombre', 'Documento') }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-gray-200 px-6 py-4">
                    <div class="flex items-center gap-4">
                        <a href="https://www.mercadopublico.cl" target="_blank" rel="noopener noreferrer"
                            class="text-sm font-medium text-teal-600 hover:text-teal-500">
                            Ir a Mercado Público ↗
                        </a>
                        @if (! $detalleError)
                            @if (in_array($detalleCodigo, $this->codigosGuardados, true))
                                <button type="button" wire:click="quitarGuardado('{{ $detalleCodigo }}')"
                                    class="text-sm font-medium text-amber-600 hover:text-amber-500">
                                    ★ Guardada
                                </button>
                            @else
                                <button type="button" wire:click="guardar('{{ $detalleCodigo }}')"
                                    class="text-sm font-medium text-gray-600 hover:text-gray-800">
                                    ☆ Guardar
                                </button>
                            @endif
                        @endif
                    </div>
                    <button type="button" wire:click="cerrarDetalle"
                        class="rounded-md bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
