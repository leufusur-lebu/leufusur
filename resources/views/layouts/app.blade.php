<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Leufu Sur SpA: cámaras, redes y portones automáticos en Lebu')</title>
    <meta name="description"
        content="@yield('description', 'Instalación de cámaras de seguridad, alarmas, redes, fibra óptica y portones automáticos en Lebu y la Provincia de Arauco. Proveedores del Estado. Cotiza por WhatsApp.')">

    {{-- Vista previa al compartir el enlace --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_CL">
    <meta property="og:site_name" content="Leufu Sur SpA">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="@yield('title', 'Cámaras, redes y portones automáticos en Lebu')">
    <meta property="og:description" content="Instalación y renovación para casas, negocios e instituciones de la Provincia de Arauco.">
    <meta property="og:image" content="{{ asset('images/leufusur-compartir.jpg') }}?v=2">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0d1830">

    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}?v=2">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-white font-marca text-slate-700 antialiased">

    {{-- ===================== Navegación ===================== --}}
    <header class="fixed inset-x-0 top-0 z-50 border-b border-slate-200 bg-white">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:h-[4.25rem] sm:px-6" aria-label="Principal">
            <a href="#inicio" class="shrink-0">
                <img src="{{ asset('images/leufusur-horizontal.png') }}?v=2" alt="Leufu Sur SpA, inicio" width="940" height="189"
                    class="h-8 w-auto sm:h-11">
            </a>

            <div class="flex items-center gap-2 md:gap-8">
                <div class="hidden items-center gap-8 md:flex">
                    <a href="#trabajos" class="text-sm font-medium text-slate-700 transition hover:text-blue-700">Trabajos</a>
                    <a href="#servicios" class="text-sm font-medium text-slate-700 transition hover:text-blue-700">Servicios</a>
                    <a href="#nosotros" class="text-sm font-medium text-slate-700 transition hover:text-blue-700">Nosotros</a>
                    <a href="#contacto" class="text-sm font-medium text-slate-700 transition hover:text-blue-700">Contacto</a>
                </div>

                <a href="{{ config('empresa.whatsapp') }}?text={{ rawurlencode('Hola, quiero cotizar un trabajo.') }}" target="_blank" rel="noopener"
                    class="flex h-11 items-center rounded-lg bg-ambar px-4 text-sm font-semibold text-noche transition hover:bg-noche hover:text-white">
                    Cotizar
                </a>

                {{-- Menú móvil: se cierra al elegir una sección --}}
                <details class="relative md:hidden">
                    <summary aria-label="Menú"
                        class="flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-lg text-noche [&::-webkit-details-marker]:hidden">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-6 w-6" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </summary>
                    <div class="absolute right-0 mt-2 w-52 rounded-lg border border-slate-200 bg-white py-2 shadow-lg"
                        onclick="this.parentElement.open = false">
                        <a href="#trabajos" class="block px-5 py-3 font-medium text-noche hover:bg-slate-100">Trabajos</a>
                        <a href="#servicios" class="block px-5 py-3 font-medium text-noche hover:bg-slate-100">Servicios</a>
                        <a href="#nosotros" class="block px-5 py-3 font-medium text-noche hover:bg-slate-100">Nosotros</a>
                        <a href="#contacto" class="block px-5 py-3 font-medium text-noche hover:bg-slate-100">Contacto</a>
                    </div>
                </details>
            </div>
        </nav>
    </header>

    {{-- ===================== Contenido ===================== --}}
    <main>
        @yield('content')
    </main>

    {{-- ===================== Pie de página ===================== --}}
    <footer class="bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center md:justify-between">
            <img src="{{ asset('images/leufusur-horizontal.png') }}?v=2" alt="LeufuSur, tecnología y seguridad" width="940" height="189"
                loading="lazy" class="h-10 w-auto self-start md:self-auto">
            <p class="text-sm text-slate-600">&copy; {{ date('Y') }} Leufu Sur SpA. Todos los derechos reservados.</p>
        </div>
    </footer>

</body>

</html>
