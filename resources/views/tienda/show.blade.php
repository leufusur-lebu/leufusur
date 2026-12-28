@extends('layouts.app')

@section('title', $producto->nombre.' — Leufu Sur SpA')
@section('description', $producto->resumen)

@section('content')
    <section class="bg-white pt-28 pb-20 sm:pt-32">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <a href="{{ route('tienda.index') }}" class="text-sm font-medium text-blue-700 hover:text-blue-800">&larr; Volver a la tienda</a>

            <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-14">
                <x-tienda.foto-producto :producto="$producto"
                    class="aspect-[4/3] w-full self-start rounded-2xl border border-slate-200" />

                <div>
                    <p class="text-sm text-slate-500">{{ $producto->categoria->label() }}</p>
                    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $producto->nombre }}</h1>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ $producto->marca }}@if ($producto->modelo), modelo {{ $producto->modelo }}@endif
                    </p>

                    <p class="mt-5 text-lg leading-relaxed text-slate-600">{{ $producto->resumen }}</p>

                    <div class="mt-6">
                        <p class="text-3xl font-bold text-slate-900">{{ $producto->precioFormateado() }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($producto->precio !== null) IVA incluido. @endif
                            {{ $producto->disponible ? 'Disponible' : 'Por encargo: te confirmamos el plazo' }}
                        </p>
                    </div>

                    <form method="GET" action="{{ route('tienda.pedir', $producto) }}" target="_blank"
                        class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-6">
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
                                Cantidad
                                <input type="number" name="cantidad" value="1" min="1" max="99" required
                                    class="w-20 rounded-lg border-slate-300 text-sm focus:border-blue-600 focus:ring-blue-600">
                            </label>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="instalacion" value="1"
                                    class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                                Quiero cotizar la instalación
                            </label>
                        </div>
                        <button type="submit"
                            class="mt-5 w-full rounded-xl bg-orange-500 px-7 py-3.5 text-sm font-semibold text-white transition hover:bg-orange-600">
                            {{ $producto->disponible ? 'Pedir por WhatsApp' : 'Encargar por WhatsApp' }}
                        </button>
                        <p class="mt-3 text-sm text-slate-500">
                            Se abre WhatsApp con tu pedido escrito. Coordinamos ahí el pago y la entrega.
                        </p>
                    </form>
                </div>
            </div>

            <div class="mt-14 grid gap-10 border-t border-slate-200 pt-10 lg:grid-cols-2 lg:gap-14">
                @if ($producto->descripcion)
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">Descripción</h2>
                        <p class="mt-4 whitespace-pre-line leading-relaxed text-slate-600">{{ $producto->descripcion }}</p>
                    </div>
                @endif

                @if ($producto->caracteristicas)
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">Características</h2>
                        <ul class="mt-4 divide-y divide-slate-200 text-slate-600">
                            @foreach ($producto->caracteristicas as $caracteristica)
                                <li class="py-2.5">{{ $caracteristica }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
