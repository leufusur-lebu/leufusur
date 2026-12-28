@extends('layouts.app')

@section('title', 'Tienda de cámaras de seguridad WiFi — Leufu Sur SpA')
@section('description', 'Cámaras de seguridad WiFi para hogar y negocio en Lebu y la Provincia de Arauco, con opción de instalación.')

@section('content')
    <section class="bg-slate-900 pt-32 pb-14 sm:pt-36">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h1 class="max-w-2xl text-4xl font-bold tracking-tight text-white sm:text-5xl">Cámaras de seguridad WiFi</h1>
            <p class="mt-5 max-w-2xl text-lg leading-relaxed text-slate-300">
                Mira tu casa o negocio desde el celular. Haz tu pedido por WhatsApp y, si lo prefieres, la instalamos
                nosotros en Lebu y la Provincia de Arauco.
            </p>
        </div>
    </section>

    <section class="bg-slate-50 py-14 sm:py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            @if ($categorias->count() > 1)
                <nav class="mb-8 flex flex-wrap gap-2" aria-label="Categorías">
                    @foreach ([null, ...$categorias] as $opcion)
                        <a href="{{ route('tienda.index', $opcion ? ['categoria' => $opcion->value] : []) }}"
                            @if ($opcion === $categoriaActual) aria-current="page" @endif
                            @class([
                                'rounded-full border px-4 py-2 text-sm font-medium transition',
                                'border-blue-700 bg-blue-700 text-white' => $opcion === $categoriaActual,
                                'border-slate-300 bg-white text-slate-600 hover:border-blue-500 hover:text-blue-700' => $opcion !== $categoriaActual,
                            ])>
                            {{ $opcion?->label() ?? 'Todos' }}
                        </a>
                    @endforeach
                </nav>
            @endif

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($productos as $producto)
                    <x-tienda.tarjeta-producto :producto="$producto" />
                @empty
                    <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                        <p class="text-lg font-semibold text-slate-900">Estamos preparando el catálogo</p>
                        <p class="mt-2 text-slate-600">Escríbenos y te ayudamos a elegir la cámara que necesitas.</p>
                        <a href="https://wa.me/{{ config('services.whatsapp.numero') }}" target="_blank" rel="noopener"
                            class="mt-6 inline-block rounded-xl bg-orange-500 px-7 py-3.5 text-sm font-semibold text-white transition hover:bg-orange-600">
                            Escribir por WhatsApp
                        </a>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
