<?php

use App\Enums\EstadoPropuesta;
use App\Enums\UbicacionSeccion;
use App\Models\Propuesta;
use Illuminate\Support\Facades\Session;

use function Livewire\Volt\{layout, mount, state};

layout('layouts.gestion');

state(['propuesta' => null]);

mount(function (Propuesta $propuesta) {
    $this->propuesta = $propuesta->load('cliente', 'cotizacion', 'secciones', 'planes.lineas');
});

$cambiarEstado = function (string $accion) {
    $transiciones = [
        'enviada' => ['marcarEnviada', 'Propuesta marcada como enviada.'],
        'aceptada' => ['marcarAceptada', 'Propuesta marcada como aceptada.'],
        'rechazada' => ['marcarRechazada', 'Propuesta marcada como rechazada.'],
        'borrador' => ['volverABorrador', 'La propuesta volvió a borrador y se puede editar.'],
    ];

    if (! isset($transiciones[$accion])) {
        return;
    }

    [$metodo, $mensaje] = $transiciones[$accion];

    try {
        $this->propuesta->{$metodo}();
        $this->propuesta->refresh();
        Session::flash('status', $mensaje);
    } catch (RuntimeException $e) {
        Session::flash('error', $e->getMessage());
    }
};

$duplicar = function () {
    $nueva = $this->propuesta->duplicar();

    Session::flash('status', 'Propuesta duplicada como '.$nueva->numero_propuesta.'.');

    $this->redirectRoute('gestion.propuestas.edit', $nueva, navigate: true);
};

$eliminar = function () {
    $numero = $this->propuesta->numero_propuesta;
    $this->propuesta->delete();

    Session::flash('status', 'Propuesta '.$numero.' eliminada.');

    $this->redirectRoute('gestion.propuestas.index', navigate: true);
};

?>

<div>
    <div class="py-12">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
            @endif

            {{-- Encabezado y acciones --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex items-center gap-3">
                            <h1 class="text-lg font-semibold text-gray-900">{{ $propuesta->numero_propuesta }}</h1>
                            <span
                                @class([
                                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-gray-100 text-gray-700' => $propuesta->estado === EstadoPropuesta::Borrador,
                                    'bg-blue-50 text-blue-700' => $propuesta->estado === EstadoPropuesta::Enviada,
                                    'bg-green-50 text-green-700' => $propuesta->estado === EstadoPropuesta::Aceptada,
                                    'bg-red-50 text-red-700' => $propuesta->estado === EstadoPropuesta::Rechazada,
                                ])>
                                {{ $propuesta->estado->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-gray-900">{{ $propuesta->titulo }}</p>
                        @if ($propuesta->subtitulo)
                            <p class="text-sm text-gray-500">{{ $propuesta->subtitulo }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($propuesta->estado === EstadoPropuesta::Borrador)
                            <a href="{{ route('gestion.propuestas.edit', $propuesta) }}" wire:navigate
                                class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                                Editar
                            </a>
                            <button wire:click="cambiarEstado('enviada')" wire:confirm="¿Marcar esta propuesta como enviada? Para editarla después tendrás que volverla a borrador."
                                class="rounded-md bg-teal-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-500">
                                Marcar como enviada
                            </button>
                        @elseif ($propuesta->estado === EstadoPropuesta::Enviada)
                            <button wire:click="cambiarEstado('borrador')" wire:confirm="¿Volver esta propuesta a borrador para corregirla?"
                                class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                                Volver a borrador
                            </button>
                            <button wire:click="cambiarEstado('rechazada')" wire:confirm="¿Marcar esta propuesta como rechazada?"
                                class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-red-700 shadow-sm ring-1 ring-inset ring-red-300 hover:bg-red-50">
                                Marcar como rechazada
                            </button>
                            <button wire:click="cambiarEstado('aceptada')" wire:confirm="¿Marcar esta propuesta como aceptada?"
                                class="rounded-md bg-teal-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-500">
                                Marcar como aceptada
                            </button>
                        @endif

                        <button wire:click="duplicar"
                            class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                            Duplicar
                        </button>

                        <a href="{{ route('gestion.propuestas.pdf', $propuesta) }}" target="_blank"
                            class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                            Exportar PDF
                        </a>

                        <button wire:click="eliminar"
                            wire:confirm="¿Eliminar la propuesta {{ $propuesta->numero_propuesta }}? Esta acción no se puede deshacer."
                            class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-red-700 shadow-sm ring-1 ring-inset ring-red-300 hover:bg-red-50">
                            Eliminar
                        </button>
                    </div>
                </div>
            </div>

            {{-- Cliente y datos --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-3 text-sm">
                    <div><dt class="text-gray-500">Cliente</dt><dd class="text-gray-900">{{ $propuesta->cliente->nombre_empresa ?: $propuesta->cliente->nombre }}</dd></div>
                    @if ($propuesta->atencion)
                        <div><dt class="text-gray-500">Atención</dt><dd class="text-gray-900">{{ $propuesta->atencion }}</dd></div>
                    @endif
                    <div>
                        <dt class="text-gray-500">Cotización</dt>
                        <dd class="text-gray-900">
                            @if ($propuesta->cotizacion)
                                <a href="{{ route('gestion.cotizaciones.show', $propuesta->cotizacion) }}" wire:navigate class="text-teal-600 hover:text-teal-500">
                                    {{ $propuesta->cotizacion->numero_cotizacion }}
                                </a>
                            @else
                                Sin cotización
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-gray-500">Emisión</dt><dd class="text-gray-900">{{ $propuesta->fecha_emision->format('d-m-Y') }}</dd></div>
                    <div><dt class="text-gray-500">Válida hasta</dt><dd class="text-gray-900">{{ $propuesta->fecha_validez->format('d-m-Y') }}</dd></div>
                    <div><dt class="text-gray-500">Número en el PDF</dt><dd class="text-gray-900">{{ $propuesta->numeroDocumento() }}</dd></div>
                </dl>
            </div>

            {{-- Secciones antes de los valores --}}
            @foreach ($propuesta->seccionesUbicadas(UbicacionSeccion::Antes) as $seccion)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6" wire:key="seccion-{{ $seccion->id }}">
                    <h2 class="text-sm font-semibold text-gray-900">{{ $seccion->titulo }}</h2>
                    <div class="prose prose-sm mt-2 max-w-none text-gray-700">{!! $seccion->contenidoHtml() !!}</div>
                </div>
            @endforeach

            {{-- Planes --}}
            @foreach ($propuesta->planes as $plan)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6" wire:key="plan-{{ $plan->id }}">
                    <h2 class="text-sm font-semibold text-gray-900">{{ $plan->nombre }}</h2>
                    @if ($plan->descripcion)
                        <p class="mt-1 text-sm text-gray-500">{{ $plan->descripcion }}</p>
                    @endif

                    <table class="mt-3 min-w-full divide-y divide-gray-200">
                        <thead>
                            <tr>
                                <th class="py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Detalle</th>
                                <th class="px-3 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Cantidad</th>
                                <th class="px-3 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Valor unitario</th>
                                <th class="py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Valor neto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($plan->lineas as $linea)
                                <tr wire:key="linea-{{ $linea->id }}">
                                    <td class="py-2 text-sm text-gray-900">
                                        {{ $linea->descripcion }}
                                        @if ($linea->detalle)
                                            <div class="text-xs text-gray-500">{{ $linea->detalle }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right text-sm text-gray-500">{{ rtrim(rtrim($linea->cantidad, '0'), '.') }} {{ $linea->unidad }}</td>
                                    <td class="px-3 py-2 text-right text-sm text-gray-500">${{ number_format($linea->valor_unitario, 0, ',', '.') }}</td>
                                    <td class="py-2 text-right text-sm text-gray-900">${{ number_format($linea->subtotal_calculado, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <dl class="mt-4 ml-auto max-w-xs space-y-1 text-sm">
                        <div class="flex justify-between"><dt class="text-gray-500">Neto</dt><dd class="text-gray-900">${{ number_format($plan->subtotal_calculado, 0, ',', '.') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">IVA (19%)</dt><dd class="text-gray-900">${{ number_format($plan->iva_calculado, 0, ',', '.') }}</dd></div>
                        <div class="flex justify-between border-t border-gray-200 pt-1 font-semibold"><dt class="text-gray-900">Total</dt><dd class="text-gray-900">${{ number_format($plan->total_calculado, 0, ',', '.') }}</dd></div>
                    </dl>
                </div>
            @endforeach

            {{-- Secciones después de los valores --}}
            @foreach ($propuesta->seccionesUbicadas(UbicacionSeccion::Despues) as $seccion)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6" wire:key="seccion-{{ $seccion->id }}">
                    <h2 class="text-sm font-semibold text-gray-900">{{ $seccion->titulo }}</h2>
                    <div class="prose prose-sm mt-2 max-w-none text-gray-700">{!! $seccion->contenidoHtml() !!}</div>
                </div>
            @endforeach

            {{-- Historial de estado --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h2 class="text-sm font-semibold text-gray-900">Historial de estado</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    <li class="flex justify-between">
                        <span class="text-gray-500">Creada (borrador)</span>
                        <span class="text-gray-900">{{ $propuesta->created_at->format('d-m-Y H:i') }}</span>
                    </li>
                    @if ($propuesta->enviada_en)
                        <li class="flex justify-between"><span class="text-gray-500">Enviada</span><span class="text-gray-900">{{ $propuesta->enviada_en->format('d-m-Y H:i') }}</span></li>
                    @endif
                    @if ($propuesta->aceptada_en)
                        <li class="flex justify-between"><span class="text-gray-500">Aceptada</span><span class="text-gray-900">{{ $propuesta->aceptada_en->format('d-m-Y H:i') }}</span></li>
                    @endif
                    @if ($propuesta->rechazada_en)
                        <li class="flex justify-between"><span class="text-gray-500">Rechazada</span><span class="text-gray-900">{{ $propuesta->rechazada_en->format('d-m-Y H:i') }}</span></li>
                    @endif
                </ul>
            </div>

            <a href="{{ route('gestion.propuestas.index') }}" wire:navigate class="inline-block text-sm text-gray-600 hover:text-gray-900">
                ← Volver a propuestas
            </a>
        </div>
    </div>
</div>
