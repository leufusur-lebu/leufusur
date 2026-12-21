@props(['texto'])

<span x-data="{ copiado: false }" {{ $attributes->merge(['class' => 'inline-flex items-center']) }}>
    <button type="button" title="Copiar ID"
        x-on:click="
            const t = @js($texto);
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(t);
            } else {
                const e = document.createElement('textarea');
                e.value = t; e.style.position = 'fixed'; e.style.opacity = '0';
                document.body.appendChild(e); e.select();
                try { document.execCommand('copy'); } catch (_) {}
                e.remove();
            }
            copiado = true; setTimeout(() => copiado = false, 1500);
        "
        class="inline-flex items-center gap-1 text-gray-400 transition hover:text-teal-600">
        <svg x-show="!copiado" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
        </svg>
        <span x-show="copiado" style="display: none" class="text-[10px] font-medium text-green-600">¡copiado!</span>
    </button>
</span>
