<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use function Livewire\Volt\{computed, layout, state};

layout('layouts.gestion');

state([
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
    $this->numeroPagina = 1;
    $this->cargarResultados();
};

$irAPagina = function (int $pagina) {
    $totalPaginas = (int) data_get($this->paginacion, 'total_paginas', 1);

    if ($pagina < 1 || $pagina > $totalPaginas) {
        return;
    }

    $this->numeroPagina = $pagina;
    $this->cargarResultados();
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
                                placeholder="Ej: notebook, servidor, soporte TI, software..."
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

                    {{-- Indicador de carga --}}
                    <div wire:loading wire:target="buscar, irAPagina" class="mt-4 text-sm text-teal-700">
                        Consultando Mercado Público… puede tardar unos segundos.
                    </div>

                    {{-- Resultados --}}
                    @if ($buscado && ! $error)
                        <div wire:loading.class="opacity-50" wire:target="buscar, irAPagina">
                            <div class="mt-6 overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead>
                                        <tr>
                                            <th class="py-3 pr-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Estado</th>
                                            <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Oportunidad</th>
                                            <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Región</th>
                                            <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Monto disponible</th>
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
                                                    <span class="block text-xs text-gray-400">{{ data_get($item, 'codigo') }}</span>
                                                </td>
                                                <td class="px-3 py-3 text-sm text-gray-500">{{ trim((string) data_get($item, 'institucion.nombre_region')) ?: '—' }}</td>
                                                <td class="px-3 py-3 text-right text-sm text-gray-900">{{ $clp(data_get($item, 'montos.monto_disponible_clp', 0)) }}</td>
                                                <td class="px-3 py-3 text-sm text-gray-500">{{ data_get($item, 'fechas.fecha_cierre', '—') }}</td>
                                                <td class="py-3 pl-3 text-right text-sm">
                                                    <button type="button" wire:click="verDetalle('{{ $item['codigo'] }}')"
                                                        wire:loading.attr="disabled" wire:target="verDetalle"
                                                        class="font-medium text-teal-600 hover:text-teal-500">
                                                        Ver detalle
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="py-8 text-center text-sm text-gray-500">
                                                    No se encontraron compras ágiles con esos filtros.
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
                        <p class="text-xs text-gray-400">{{ $detalleCodigo }}</p>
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
                    <a href="https://www.mercadopublico.cl" target="_blank" rel="noopener noreferrer"
                        class="text-sm font-medium text-teal-600 hover:text-teal-500">
                        Ir a Mercado Público ↗
                    </a>
                    <button type="button" wire:click="cerrarDetalle"
                        class="rounded-md bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
