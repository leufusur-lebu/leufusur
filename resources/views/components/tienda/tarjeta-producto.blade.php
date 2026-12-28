@props(['producto'])

<a href="{{ route('tienda.show', $producto) }}"
    class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:-translate-y-1 hover:border-blue-200 hover:shadow-lg hover:shadow-blue-500/5">
    <x-tienda.foto-producto :producto="$producto" class="aspect-[4/3] w-full" />

    <div class="flex flex-1 flex-col p-6">
        <p class="text-sm text-slate-500">{{ $producto->categoria->label() }}</p>
        <h3 class="mt-1 text-lg font-semibold text-slate-900 group-hover:text-blue-700">{{ $producto->nombre }}</h3>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $producto->resumen }}</p>

        <div class="mt-auto flex items-end justify-between gap-3 pt-5">
            <div>
                <p @class(['font-bold text-slate-900', 'text-xl' => $producto->precio !== null])>{{ $producto->precioFormateado() }}</p>
                @if ($producto->precio !== null)
                    <p class="text-xs text-slate-500">IVA incluido</p>
                @endif
            </div>
            @unless ($producto->disponible)
                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">Por encargo</span>
            @endunless
        </div>
    </div>
</a>
