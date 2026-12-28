<?php

use App\Enums\CategoriaProducto;
use App\Models\Producto;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

use function Livewire\Volt\{layout, mount, state, usesFileUploads};

usesFileUploads();
layout('layouts.gestion');

state(['producto' => null])->locked();

state([
    'nombre' => '',
    'marca' => 'IMOU',
    'modelo' => '',
    'categoria' => CategoriaProducto::CamaraInterior->value,
    'resumen' => '',
    'descripcion' => '',
    'caracteristicas' => '',
    'precio' => '',
    'disponible' => true,
    'destacado' => false,
    'publicado' => false,
    'foto' => null,
]);

mount(function (?Producto $producto = null) {
    if ($producto?->exists) {
        $this->producto = $producto;
        $this->nombre = $producto->nombre;
        $this->marca = $producto->marca;
        $this->modelo = $producto->modelo ?? '';
        $this->categoria = $producto->categoria->value;
        $this->resumen = $producto->resumen;
        $this->descripcion = $producto->descripcion ?? '';
        $this->caracteristicas = implode("\n", $producto->caracteristicas ?? []);
        $this->precio = $producto->precio ?? '';
        $this->disponible = $producto->disponible;
        $this->destacado = $producto->destacado;
        $this->publicado = $producto->publicado;
    }
});

$guardar = function () {
    $datos = $this->validate([
        'nombre' => ['required', 'string', 'max:255'],
        'marca' => ['required', 'string', 'max:100'],
        'modelo' => ['nullable', 'string', 'max:100'],
        'categoria' => ['required', Rule::enum(CategoriaProducto::class)],
        'resumen' => ['required', 'string', 'max:255'],
        'descripcion' => ['nullable', 'string', 'max:5000'],
        'caracteristicas' => ['nullable', 'string', 'max:3000'],
        'precio' => ['nullable', 'integer', 'min:1', 'max:99999999'],
        'disponible' => ['boolean'],
        'destacado' => ['boolean'],
        'publicado' => ['boolean'],
        'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
    ]);

    $datos['modelo'] = $datos['modelo'] !== '' ? $datos['modelo'] : null;
    $datos['descripcion'] = $datos['descripcion'] !== '' ? $datos['descripcion'] : null;
    $datos['precio'] = filled($datos['precio']) ? (int) $datos['precio'] : null;
    $datos['caracteristicas'] = str($datos['caracteristicas'] ?? '')
        ->split('/\R/')
        ->map(fn (string $linea) => trim($linea))
        ->filter()
        ->values()
        ->all();

    unset($datos['foto']);
    $fotoAnterior = $this->producto?->foto;

    if ($this->foto) {
        $datos['foto'] = $this->foto->store('productos', 'local');
    }

    if ($this->producto) {
        // El slug no cambia al editar, para no romper enlaces ya compartidos.
        $this->producto->update($datos);
    } else {
        Producto::create([...$datos, 'slug' => Producto::generarSlug($datos['nombre'])]);
    }

    if ($this->foto && $fotoAnterior) {
        Storage::disk('local')->delete($fotoAnterior);
    }

    session()->flash('status', $this->producto ? 'Producto actualizado.' : 'Producto creado.');

    $this->redirectRoute('gestion.productos.index', navigate: true);
};

?>

<div>
    <div class="py-12">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h1 class="text-lg font-semibold text-gray-900">
                        {{ $producto ? 'Editar producto' : 'Nuevo producto' }}
                    </h1>

                    <form wire:submit="guardar" class="mt-6 space-y-6">
                        <div>
                            <x-input-label for="nombre" value="Nombre" />
                            <x-text-input id="nombre" wire:model="nombre" type="text" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
                        </div>

                        <div class="grid gap-6 sm:grid-cols-3">
                            <div>
                                <x-input-label for="marca" value="Marca" />
                                <x-text-input id="marca" wire:model="marca" type="text" class="mt-1 block w-full" />
                                <x-input-error :messages="$errors->get('marca')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="modelo" value="Modelo (opcional)" />
                                <x-text-input id="modelo" wire:model="modelo" type="text" class="mt-1 block w-full" />
                                <x-input-error :messages="$errors->get('modelo')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="categoria" value="Categoría" />
                                <select id="categoria" wire:model="categoria"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                    @foreach (CategoriaProducto::cases() as $opcion)
                                        <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('categoria')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="precio" value="Precio con IVA incluido, en pesos (opcional)" />
                            <x-text-input id="precio" wire:model="precio" type="number" min="1" step="1"
                                class="mt-1 block w-full sm:w-56" />
                            <p class="mt-1 text-xs text-gray-500">Sin puntos. Si lo dejas vacío, la tienda muestra "Consultar precio".</p>
                            <x-input-error :messages="$errors->get('precio')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="resumen" value="Resumen (una frase)" />
                            <x-text-input id="resumen" wire:model="resumen" type="text" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('resumen')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="descripcion" value="Descripción (opcional)" />
                            <textarea id="descripcion" wire:model="descripcion" rows="4"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                            <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="caracteristicas" value="Características, una por línea (opcional)" />
                            <textarea id="caracteristicas" wire:model="caracteristicas" rows="7"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                            <x-input-error :messages="$errors->get('caracteristicas')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="foto" value="Foto (JPG, PNG o WebP, hasta 10 MB)" />
                            @if ($producto?->foto)
                                <x-tienda.foto-producto :producto="$producto" class="mt-2 h-32 w-44 rounded-md border border-gray-200" />
                            @endif
                            <input id="foto" type="file" wire:model="foto" accept="image/jpeg,image/png,image/webp"
                                class="mt-2 block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200">
                            <div wire:loading wire:target="foto" class="mt-2 text-xs text-gray-500">Subiendo foto…</div>
                            <x-input-error :messages="$errors->get('foto')" class="mt-2" />
                        </div>

                        <div class="space-y-3">
                            @foreach ([
                                'publicado' => 'Publicado: visible en la tienda',
                                'disponible' => 'Disponible (si no, aparece "Por encargo")',
                                'destacado' => 'Destacado: aparece primero',
                            ] as $campo => $etiqueta)
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" wire:model="{{ $campo }}"
                                        class="rounded border-gray-300 text-teal-600 shadow-sm focus:ring-teal-500">
                                    {{ $etiqueta }}
                                </label>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('gestion.productos.index') }}" wire:navigate
                                class="text-sm text-gray-600 hover:text-gray-900">
                                Cancelar
                            </a>
                            <x-primary-button wire:loading.attr="disabled" wire:target="foto, guardar">
                                {{ $producto ? 'Guardar cambios' : 'Crear producto' }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
