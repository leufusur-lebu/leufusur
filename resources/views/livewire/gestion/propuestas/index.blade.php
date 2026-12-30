<?php

use App\Enums\EstadoPropuesta;
use App\Models\Propuesta;
use Illuminate\Support\Str;
use Livewire\WithPagination;

use function Livewire\Volt\{computed, layout, state, uses};

uses([WithPagination::class]);
layout('layouts.gestion');

state([
    'search' => '',
    'estado' => '',
    'sortBy' => 'created_at',
    'sortDirection' => 'desc',
]);

$updatedSearch = fn () => $this->resetPage();
$updatedEstado = fn () => $this->resetPage();

$ordenarPor = function (string $columna) {
    if ($this->sortBy === $columna) {
        $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
        $this->sortBy = $columna;
        $this->sortDirection = 'asc';
    }
};

$eliminar = function (Propuesta $propuesta) {
    $numero = $propuesta->numero_propuesta;
    $propuesta->delete();

    session()->flash('status', 'Propuesta '.$numero.' eliminada.');
};

$propuestas = computed(function () {
    return Propuesta::query()
        ->with('cliente', 'cotizacion', 'planes')
        ->when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('numero_propuesta', 'like', "%{$this->search}%")
                    ->orWhere('titulo', 'like', "%{$this->search}%")
                    ->orWhereHas('cotizacion', fn ($query) => $query->where('numero_cotizacion', 'like', "%{$this->search}%"))
                    ->orWhereHas('cliente', function ($query) {
                        $query->where('nombre', 'like', "%{$this->search}%")
                            ->orWhere('nombre_empresa', 'like', "%{$this->search}%");
                    });
            });
        })
        ->when($this->estado, fn ($query) => $query->where('estado', $this->estado))
        ->orderBy($this->sortBy, $this->sortDirection)
        ->paginate(10);
});

?>

<div>
    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    {{-- Encabezado --}}
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <h1 class="text-lg font-semibold text-gray-900">Propuestas comerciales</h1>

                        <a href="{{ route('gestion.propuestas.create') }}" wire:navigate
                            class="inline-flex items-center justify-center rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-500">
                            + Nueva propuesta
                        </a>
                    </div>

                    {{-- Mensajes flash --}}
                    @if (session('status'))
                        <div class="mt-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
                            {{ session('status') }}
                        </div>
                    @endif

                    {{-- Filtros --}}
                    <div class="mt-6 flex flex-col gap-4 sm:flex-row">
                        <div class="flex-1">
                            <input type="search" wire:model.live.debounce.300ms="search"
                                placeholder="Buscar por número, título, cotización o cliente..."
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                        </div>

                        <div class="sm:w-56">
                            <select wire:model.live="estado"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                <option value="">Todos los estados</option>
                                @foreach (EstadoPropuesta::cases() as $opcion)
                                    <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Tabla --}}
                    <div class="mt-6 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="py-3 pr-3 text-left">
                                        <button wire:click="ordenarPor('numero_propuesta')"
                                            class="text-xs font-medium uppercase tracking-wide text-gray-500 hover:text-gray-700">
                                            Número
                                            @if ($sortBy === 'numero_propuesta')
                                                {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                                            @endif
                                        </button>
                                    </th>
                                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                                        Título y cliente
                                    </th>
                                    <th class="px-3 py-3 text-left">
                                        <button wire:click="ordenarPor('fecha_emision')"
                                            class="text-xs font-medium uppercase tracking-wide text-gray-500 hover:text-gray-700">
                                            Emisión
                                            @if ($sortBy === 'fecha_emision')
                                                {{ $sortDirection === 'asc' ? '↑' : '↓' }}
                                            @endif
                                        </button>
                                    </th>
                                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                                        Total con IVA
                                    </th>
                                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                                        Estado
                                    </th>
                                    <th class="py-3 pl-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500">
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($this->propuestas as $propuesta)
                                    <tr wire:key="propuesta-{{ $propuesta->id }}">
                                        <td class="py-3 pr-3 text-sm font-medium text-gray-900">
                                            {{ $propuesta->numero_propuesta }}
                                            @if ($propuesta->cotizacion)
                                                <div class="text-xs font-normal text-gray-500">{{ $propuesta->cotizacion->numero_cotizacion }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-sm">
                                            <div class="text-gray-900">{{ Str::limit($propuesta->titulo, 60) }}</div>
                                            <div class="text-gray-500">{{ $propuesta->cliente->nombre_empresa ?: $propuesta->cliente->nombre }}</div>
                                        </td>
                                        <td class="px-3 py-3 text-sm text-gray-500">
                                            {{ $propuesta->fecha_emision->format('d-m-Y') }}
                                        </td>
                                        <td class="px-3 py-3 text-sm text-gray-500">
                                            @if ($propuesta->planes->count() > 1)
                                                desde ${{ number_format($propuesta->planes->min('total_calculado'), 0, ',', '.') }}
                                                <div class="text-xs">{{ $propuesta->planes->count() }} planes</div>
                                            @else
                                                ${{ number_format($propuesta->planes->sum('total_calculado'), 0, ',', '.') }}
                                            @endif
                                        </td>
                                        <td class="px-3 py-3">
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
                                        </td>
                                        <td class="py-3 pl-3 text-right text-sm">
                                            <a href="{{ route('gestion.propuestas.show', $propuesta) }}" wire:navigate
                                                class="font-medium text-teal-600 hover:text-teal-500">Ver</a>
                                            <a href="{{ route('gestion.propuestas.pdf', $propuesta) }}" target="_blank"
                                                class="ml-3 font-medium text-teal-600 hover:text-teal-500">PDF</a>
                                            <button wire:click="eliminar({{ $propuesta->id }})"
                                                wire:confirm="¿Eliminar la propuesta {{ $propuesta->numero_propuesta }}? Esta acción no se puede deshacer."
                                                class="ml-3 font-medium text-red-600 hover:text-red-500">
                                                Eliminar
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-sm text-gray-500">
                                            @if ($search || $estado)
                                                No se encontraron propuestas con esos filtros.
                                            @else
                                                Aún no hay propuestas comerciales registradas.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6">
                        {{ $this->propuestas->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
