@extends('layouts.app')

@php
    $cotizar = fn (string $mensaje): string => config('empresa.whatsapp') . '?text=' . rawurlencode($mensaje);

    $serviciosPrincipales = [
        [
            'nombre' => 'Cámaras de seguridad y alarmas',
            'detalle' => 'Instalación, renovación y mantención de videovigilancia, control de acceso y alarmas para casas, negocios e instituciones.',
            'accion' => 'Cotizar cámaras o alarmas',
            'mensaje' => 'Hola, quiero cotizar cámaras de seguridad o alarmas.',
        ],
        [
            'nombre' => 'Redes de datos y fibra óptica',
            'detalle' => 'WiFi que llega donde lo necesitas, cableado estructurado y enlaces de fibra entre edificios.',
            'accion' => 'Cotizar una red',
            'mensaje' => 'Hola, quiero cotizar una red de datos o fibra óptica.',
        ],
        [
            'nombre' => 'Portones automáticos y videoporteros',
            'detalle' => 'Motores para portón, videoporteros y cerraduras electrónicas, instalados y configurados.',
            'accion' => 'Cotizar un portón',
            'mensaje' => 'Hola, quiero cotizar un portón automático o videoportero.',
        ],
    ];

    $otrosServicios = [
        [
            'nombre' => 'Desarrollo web',
            'detalle' => 'Sitios y sistemas a medida, fáciles de administrar.',
            'mensaje' => 'Hola, quiero cotizar un sitio o sistema web.',
        ],
        [
            'nombre' => 'Soporte y mantención TI',
            'detalle' => 'Asistencia y mantención preventiva para tus equipos y sistemas.',
            'mensaje' => 'Hola, necesito soporte o mantención informática.',
        ],
        [
            'nombre' => 'Productos tecnológicos',
            'detalle' => 'Venta de equipos e insumos, con asesoría para elegir bien.',
            'mensaje' => 'Hola, quiero cotizar un equipo o producto tecnológico.',
        ],
    ];
@endphp

@section('content')

    {{-- ===================== Inicio ===================== --}}
    <section id="inicio" class="bg-noche pt-16 text-white sm:pt-[4.25rem]">
        <div class="mx-auto grid max-w-6xl lg:grid-cols-[1fr_minmax(0,30rem)] lg:gap-14 lg:px-6">
            <div class="px-4 py-12 sm:px-6 sm:py-16 lg:self-center lg:px-0 lg:py-20">
                <h1 class="text-[2rem] leading-[1.15] font-bold tracking-tight text-balance sm:text-5xl sm:leading-[1.1]">
                    Cámaras, redes y portones automáticos en Lebu y la Provincia de Arauco
                </h1>
                <p class="mt-6 max-w-lg text-lg leading-relaxed text-slate-300">
                    Instalamos equipos nuevos y renovamos los que ya no dan más, en casas, negocios e instituciones.
                    Tenemos más de 14 años de experiencia.
                </p>
                <div class="mt-9 flex flex-col gap-x-7 gap-y-5 sm:flex-row sm:items-center">
                    <a href="{{ $cotizar('Hola, quiero cotizar un trabajo.') }}" target="_blank" rel="noopener"
                        class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-ambar px-6 py-3.5 font-semibold text-noche transition hover:bg-white focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-white">
                        <x-icono-whatsapp />
                        Cotizar por WhatsApp
                    </a>
                    <a href="#trabajos"
                        class="py-1 text-center font-medium text-white underline decoration-white/40 underline-offset-8 transition hover:decoration-ambar">
                        Ver trabajos realizados
                    </a>
                </div>
            </div>

            {{-- Comparador: el trabajo nuevo queda a la izquierda, donde está la cámara --}}
            <figure class="flex flex-col">
                <div class="comparador relative aspect-square overflow-hidden sm:aspect-[4/3] lg:aspect-[3/4]">
                    <img src="{{ asset('images/trabajos/puerto-loza-antes.webp') }}" width="1080" height="1440"
                        alt="Antes: cámara y gabinete corroídos frente a los botes del puerto de Lebu"
                        class="absolute inset-0 h-full w-full object-cover object-[50%_75%]">
                    <img src="{{ asset('images/trabajos/puerto-loza-despues.webp') }}" width="1080" height="1440"
                        fetchpriority="high"
                        alt="Después: cámara y gabinete nuevos en el mismo poste, con el cableado protegido"
                        class="comparador-despues absolute inset-0 h-full w-full object-cover object-[50%_75%]">
                    <span class="absolute bottom-4 left-4 rounded bg-ambar px-3 py-1 text-sm font-semibold text-noche">Después</span>
                    <span class="absolute right-4 bottom-4 rounded bg-noche/85 px-3 py-1 text-sm font-medium">Antes</span>
                    <div class="comparador-linea pointer-events-none absolute inset-y-0 w-1 -translate-x-1/2 bg-ambar" aria-hidden="true">
                        <span class="absolute top-1/2 left-1/2 flex h-12 w-12 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-ambar text-noche">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6">
                                <path d="m8 7-5 5 5 5M16 7l5 5-5 5" />
                            </svg>
                        </span>
                    </div>
                    <input type="range" min="0" max="100" value="50" aria-label="Comparar el antes y el después"
                        oninput="this.parentElement.style.setProperty('--corte', this.value + '%')"
                        class="absolute inset-0 h-full w-full cursor-ew-resize touch-pan-y opacity-0">
                </div>
                <figcaption class="px-4 py-4 text-sm leading-relaxed text-slate-300 sm:px-6 lg:px-0">
                    Puerto Pesquero de Lebu, septiembre de 2026. Desliza para comparar.
                </figcaption>
            </figure>
        </div>
    </section>

    {{-- ===================== Trabajos ===================== --}}
    <section id="trabajos" class="bg-white py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-3xl font-bold tracking-tight text-noche sm:text-4xl">Trabajos realizados</h2>

            <article class="mt-10 grid gap-8 lg:grid-cols-[minmax(0,4fr)_minmax(0,8fr)] lg:gap-12">
                <div>
                    <h3 class="text-xl font-semibold text-noche sm:text-2xl">
                        Cámaras y fibra óptica para el Puerto Pesquero de Lebu
                    </h3>
                    <p class="mt-4 leading-relaxed text-slate-600">
                        La sal y el viento habían corroído las cámaras y sus gabinetes. Renovamos los tres puntos y
                        cambiamos los enlaces inalámbricos por fibra óptica soterrada.
                    </p>
                    <dl class="mt-7 divide-y divide-slate-200 border-y border-slate-200 text-sm">
                        <div class="flex justify-between gap-6 py-3">
                            <dt class="text-slate-600">Cámaras</dt>
                            <dd class="text-right font-medium text-noche">3 Dahua de 4 MP</dd>
                        </div>
                        <div class="flex justify-between gap-6 py-3">
                            <dt class="text-slate-600">Cámara móvil</dt>
                            <dd class="text-right font-medium text-noche">PTZ con zoom de 25x</dd>
                        </div>
                        <div class="flex justify-between gap-6 py-3">
                            <dt class="text-slate-600">Conexión</dt>
                            <dd class="text-right font-medium text-noche">Fibra óptica en ductos</dd>
                        </div>
                        <div class="flex justify-between gap-6 py-3">
                            <dt class="text-slate-600">Gabinetes</dt>
                            <dd class="text-right font-medium text-noche">Plásticos, protección IP66</dd>
                        </div>
                    </dl>
                </div>

                <div class="grid grid-cols-2 gap-x-3 gap-y-5 sm:grid-cols-3 sm:gap-x-4">
                    <figure>
                        <img src="{{ asset('images/trabajos/puerto-ptz-antes.webp') }}" width="720" height="900" loading="lazy"
                            alt="Cámara móvil antigua, corroída por el ambiente marino" class="w-full rounded-lg">
                        <figcaption class="mt-2 text-sm text-slate-600">Cámara móvil, antes</figcaption>
                    </figure>
                    <figure>
                        <img src="{{ asset('images/trabajos/puerto-ptz-despues.webp') }}" width="720" height="900" loading="lazy"
                            alt="Cámara móvil nueva con gabinete y cableado protegido" class="w-full rounded-lg">
                        <figcaption class="mt-2 text-sm text-slate-600">Cámara móvil, después</figcaption>
                    </figure>
                    <figure class="col-span-2 sm:col-span-1">
                        <img src="{{ asset('images/trabajos/puerto-fibra.webp') }}" width="720" height="900" loading="lazy"
                            alt="Zanja con ductos naranjos para la fibra óptica" class="aspect-video w-full rounded-lg object-cover sm:aspect-auto">
                        <figcaption class="mt-2 text-sm text-slate-600">Ductos para la fibra</figcaption>
                    </figure>
                </div>
            </article>

            <div class="mt-14 grid gap-10 border-t border-slate-200 pt-12 md:grid-cols-2 md:gap-12">
                <article class="grid grid-cols-[2fr_3fr] items-center gap-5 sm:gap-7">
                    <img src="{{ asset('images/trabajos/porton-automatico.webp') }}" width="800" height="1000" loading="lazy"
                        alt="Portón de corredera de madera y fierro con motor instalado" class="w-full rounded-lg">
                    <div>
                        <h3 class="text-lg font-semibold text-noche sm:text-xl">Portón automático y videoportero</h3>
                        <p class="mt-3 text-slate-600">
                            Motorizamos el portón de una casa en Lebu e instalamos videoportero y cerradura eléctrica.
                        </p>
                    </div>
                </article>
                <article class="grid grid-cols-[2fr_3fr] items-center gap-5 sm:gap-7">
                    <img src="{{ asset('images/trabajos/cerradura-electronica.webp') }}" width="800" height="1000" loading="lazy"
                        alt="Cerradura electrónica con teclado y lector de huella en una puerta de madera" class="w-full rounded-lg">
                    <div>
                        <h3 class="text-lg font-semibold text-noche sm:text-xl">Cerradura electrónica recuperada</h3>
                        <p class="mt-3 text-slate-600">
                            Estaba mal instalada y no funcionaba bien. La desmontamos, ajustamos el mecanismo y quedó
                            abriendo con tarjeta.
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ===================== Servicios ===================== --}}
    <section id="servicios" class="bg-slate-100 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-3xl font-bold tracking-tight text-noche sm:text-4xl">Servicios</h2>

            <ul class="mt-8 divide-y divide-slate-300 border-y border-slate-300">
                @foreach ($serviciosPrincipales as $servicio)
                    <li class="grid gap-x-10 gap-y-3 py-7 lg:grid-cols-[minmax(0,5fr)_minmax(0,5fr)_minmax(0,3fr)] lg:items-center">
                        <h3 class="text-xl font-semibold text-balance text-noche sm:text-2xl">{{ $servicio['nombre'] }}</h3>
                        <p class="max-w-xl leading-relaxed text-slate-600">{{ $servicio['detalle'] }}</p>
                        <a href="{{ $cotizar($servicio['mensaje']) }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-2 py-2 font-semibold text-blue-700 underline decoration-blue-300 underline-offset-4 transition hover:decoration-blue-700 lg:justify-self-end lg:text-right">
                            {{ $servicio['accion'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <ul class="mt-10 grid gap-8 md:grid-cols-3">
                @foreach ($otrosServicios as $servicio)
                    <li>
                        <h3 class="text-lg font-semibold text-noche">{{ $servicio['nombre'] }}</h3>
                        <p class="mt-1.5 text-slate-600">{{ $servicio['detalle'] }}</p>
                        <a href="{{ $cotizar($servicio['mensaje']) }}" target="_blank" rel="noopener"
                            aria-label="Consultar por {{ $servicio['nombre'] }}"
                            class="mt-1 inline-block py-2 font-semibold text-blue-700 underline decoration-blue-300 underline-offset-4 transition hover:decoration-blue-700">
                            Consultar
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ===================== Nosotros ===================== --}}
    <section id="nosotros" class="bg-white py-16 sm:py-24">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16">
            <div>
                <h2 class="text-3xl font-bold tracking-tight text-noche sm:text-4xl">Una empresa de Lebu</h2>
                <p class="mt-5 text-lg leading-relaxed text-slate-600">
                    Leufu Sur SpA trabaja con familias, negocios e instituciones públicas de la zona. Te atendemos
                    directamente, te explicamos sin tecnicismos y respetamos los plazos que acordamos.
                </p>
            </div>
            <div class="lg:border-l lg:border-slate-200 lg:pl-16">
                <h3 class="text-xl font-semibold text-noche sm:text-2xl">Proveedor del Estado</h3>
                <p class="mt-4 leading-relaxed text-slate-600">
                    Si compras para una institución pública, atendemos licitaciones, compras ágiles y órdenes de compra
                    a través de Mercado Público.
                </p>
                <a href="{{ $cotizar('Hola, escribo desde una institución pública y necesito una cotización.') }}" target="_blank" rel="noopener"
                    class="mt-3 inline-block py-2 font-semibold text-blue-700 underline decoration-blue-300 underline-offset-4 transition hover:decoration-blue-700">
                    Cotizar para una institución
                </a>
            </div>
        </div>
    </section>

    {{-- ===================== Contacto ===================== --}}
    <section id="contacto" class="bg-noche py-16 text-white sm:py-24">
        <div class="mx-auto grid max-w-6xl gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16">
            <div>
                <h2 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">Cuéntanos qué necesitas</h2>
                <p class="mt-5 max-w-lg text-lg leading-relaxed text-slate-300">
                    Mándanos una foto del lugar o del equipo y te enviamos una propuesta sin compromiso.
                </p>
                <a href="{{ $cotizar('Hola, quiero cotizar un trabajo.') }}" target="_blank" rel="noopener"
                    class="mt-8 flex items-center justify-center gap-2.5 rounded-lg bg-ambar px-6 py-3.5 font-semibold text-noche transition hover:bg-white focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-white sm:inline-flex">
                    <x-icono-whatsapp />
                    Cotizar por WhatsApp
                </a>
            </div>

            <dl class="divide-y divide-white/15 border-y border-white/15">
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 py-4">
                    <dt class="text-slate-300">Teléfono</dt>
                    <dd><a href="tel:{{ config('empresa.telefono') }}" class="inline-block py-1 font-medium transition hover:text-ambar">{{ config('empresa.telefono_visible') }}</a></dd>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 py-4">
                    <dt class="text-slate-300">Correo</dt>
                    <dd><a href="mailto:{{ config('empresa.correo') }}" class="inline-block py-1 font-medium transition hover:text-ambar">{{ config('empresa.correo') }}</a></dd>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 py-4">
                    <dt class="text-slate-300">Facebook</dt>
                    <dd><a href="{{ config('empresa.facebook') }}" target="_blank" rel="noopener" class="inline-block py-1 font-medium transition hover:text-ambar">Leufu Sur SpA</a></dd>
                </div>
                <div class="flex flex-wrap items-baseline justify-between gap-x-6 py-4">
                    <dt class="text-slate-300">Ubicación</dt>
                    <dd class="py-1 font-medium">Lebu, Región del Biobío</dd>
                </div>
            </dl>
        </div>
    </section>

@endsection
