<?php

use App\Enums\CategoriaProducto;
use App\Models\Producto;
use Illuminate\Support\Facades\Storage;
use Livewire\WithPagination;

use function Livewire\Volt\{computed, layout, state, uses};

uses([WithPagination::class]);
layout('layouts.gestion');

state([
    'search' => '',
    'categoria' => '',
]);

$updatedSearch = fn () => $this->resetPage();
$updatedCategoria = fn () => $this->resetPage();

$alternarPublicado = function (Producto $producto) {
    $producto->update(['publicado' => ! $producto->publicado]);
};

$alternarDisponible = function (Producto $producto) {
    $producto->update(['disponible' => ! $producto->disponible]);
};

$eliminar = function (Producto $producto) {
    if ($producto->foto) {
        Storage::disk('local')->delete($producto->foto);
    }

    $producto->delete();
    session()->flash('status', 'Producto eliminado.');
};

$productos = computed(function () {
    return Producto::query()
        ->when($this->search, function ($query) {
            $query->where(function ($query) {
                $query->where('nombre', 'like', "%{$this->search}%")
                    ->orWhere('modelo', 'like', "%{$this->search}%")
                    ->orWhere('marca', 'like', "%{$this->search}%");
            });
        })
        ->when($this->categoria, fn ($query) => $query->where('categoria', $this->categoria))
        ->orderBy('nombre')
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
                        <h1 class="text-lg font-semibold text-gray-900">Productos de la tienda</h1>

                        <div class="flex items-center gap-4">
                            <a href="{{ route('tienda.index') }}" target="_blank"
                                class="text-sm font-medium text-teal-600 hover:text-teal-500">Ver tienda</a>
                            <a href="{{ route('gestion.productos.create') }}" wire:navigate
                                class="inline-flex items-center justify-center rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-500">
                                + Nuevo producto
                            </a>
                        </div>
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
                                placeholder="Buscar por nombre, marca o modelo..."
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                        </div>

                        <div class="sm:w-56">
                            <select wire:model.live="categoria"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm">
                                <option value="">Todas las categorías</option>
                                @foreach (CategoriaProducto::cases() as $opcion)
                                    <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Tabla --}}
                    <div class="mt-6 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr class="text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                                    <th class="py-3 pr-3">Producto</th>
                                    <th class="px-3 py-3">Categoría</th>
                                    <th class="px-3 py-3 text-right">Precio con IVA</th>
                                    <th class="px-3 py-3">Stock</th>
                                    <th class="px-3 py-3">Estado</th>
                                    <th class="py-3 pl-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($this->productos as $producto)
                                    <tr wire:key="producto-{{ $producto->id }}">
                                        <td class="py-3 pr-3 text-sm text-gray-900">
                                            {{ $producto->nombre }}
                                            @if ($producto->destacado)
                                                <span class="text-amber-500" title="Destacado">★</span>
                                            @endif
                                            <span class="block text-xs text-gray-500">{{ $producto->modelo ?? $producto->marca }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-sm text-gray-500">{{ $producto->categoria->label() }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right text-sm tabular-nums text-gray-900">
                                            {{ $producto->precioFormateado() }}
                                        </td>
                                        <td class="px-3 py-3">
                                            <button wire:click="alternarDisponible({{ $producto->id }})" title="Cambiar"
                                                @class([
                                                    'whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium',
                                                    'bg-cyan-50 text-cyan-700' => $producto->disponible,
                                                    'bg-amber-50 text-amber-700' => ! $producto->disponible,
                                                ])>
                                                {{ $producto->disponible ? 'Disponible' : 'Por encargo' }}
                                            </button>
                                        </td>
                                        <td class="px-3 py-3">
                                            <button wire:click="alternarPublicado({{ $producto->id }})" title="Cambiar"
                                                @class([
                                                    'whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium',
                                                    'bg-green-50 text-green-700' => $producto->publicado,
                                                    'bg-slate-100 text-slate-700' => ! $producto->publicado,
                                                ])>
                                                {{ $producto->publicado ? 'Publicado' : 'Borrador' }}
                                            </button>
                                        </td>
                                        <td class="whitespace-nowrap py-3 pl-3 text-right text-sm">
                                            <a href="{{ route('gestion.productos.edit', $producto) }}" wire:navigate
                                                class="font-medium text-teal-600 hover:text-teal-500">Editar</a>
                                            <button wire:click="eliminar({{ $producto->id }})"
                                                wire:confirm="¿Eliminar {{ $producto->nombre }}? Esta acción no se puede deshacer."
                                                class="ml-4 font-medium text-red-600 hover:text-red-500">
                                                Eliminar
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-sm text-gray-500">
                                            @if ($search || $categoria)
                                                No se encontraron productos con esos filtros.
                                            @else
                                                Aún no hay productos en la tienda.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6">
                        {{ $this->productos->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
