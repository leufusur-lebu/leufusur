@php
    use App\Enums\UbicacionSeccion;

    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $fechaLarga = fn ($fecha) => $fecha->day.' de '.$meses[$fecha->month - 1].' de '.$fecha->year;
    $pesos = fn ($monto) => '$'.number_format((float) $monto, 0, ',', '.');
    $cliente = $propuesta->cliente;
    $antes = $propuesta->seccionesUbicadas(UbicacionSeccion::Antes);
    $despues = $propuesta->seccionesUbicadas(UbicacionSeccion::Despues);
    $numeroSeccion = 0;
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Propuesta comercial {{ $propuesta->numeroDocumento() }}</title>
    <style>
        @page {
            margin: 36px 42px 56px 42px;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.45;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #1e3a5f;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }

        .logo {
            width: 200px;
        }

        .doc-tipo {
            font-size: 18px;
            font-weight: bold;
            text-align: right;
            color: #1e3a5f;
            letter-spacing: 0.5px;
        }

        .doc-id {
            text-align: right;
            color: #6b7280;
            font-size: 10px;
        }

        .titulo {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a5f;
            margin: 0 0 2px 0;
        }

        .subtitulo {
            font-size: 11px;
            color: #6b7280;
            margin: 0 0 14px 0;
        }

        table.partes {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 8px;
        }

        table.partes td.caja {
            width: 50%;
            vertical-align: top;
            border: 1px solid #e5e7eb;
            padding: 0;
        }

        .caja-header {
            background-color: #1e3a5f;
            color: #ffffff;
            padding: 4px 8px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .caja-cuerpo {
            padding: 6px 8px;
        }

        table.datos {
            width: 100%;
        }

        table.datos td {
            padding: 1px 0;
            vertical-align: top;
        }

        .datos-label {
            color: #6b7280;
            width: 72px;
        }

        .meta {
            color: #6b7280;
            font-size: 9.5px;
            margin-bottom: 16px;
        }

        h2 {
            font-size: 12px;
            color: #1e3a5f;
            border-bottom: 1px solid #f59e0b;
            padding-bottom: 3px;
            margin: 18px 0 8px 0;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        h3 {
            font-size: 11px;
            color: #1e3a5f;
            margin: 12px 0 4px 0;
        }

        h4 {
            font-size: 11px;
            color: #1e3a5f;
            margin: 10px 0 4px 0;
        }

        table.tabla-seccion {
            width: 100%;
            border-collapse: collapse;
            margin: 2px 0 8px 0;
        }

        table.tabla-seccion td {
            border: 1px solid #e5e7eb;
            padding: 4px 6px;
            vertical-align: top;
        }

        table.tabla-seccion td:first-child {
            background-color: #f3f4f6;
            font-weight: bold;
            color: #1e3a5f;
            width: 28%;
        }

        p {
            margin: 0 0 6px 0;
            text-align: justify;
        }

        ul {
            margin: 0 0 6px 0;
            padding-left: 16px;
        }

        li {
            margin-bottom: 2px;
        }

        .plan-descripcion {
            color: #4b5563;
            margin-bottom: 6px;
        }

        table.lineas {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        table.lineas th {
            background-color: #1e3a5f;
            color: #ffffff;
            text-align: left;
            padding: 5px 7px;
            font-size: 9px;
            text-transform: uppercase;
        }

        table.lineas td {
            padding: 5px 7px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }

        .num {
            text-align: right;
        }

        .nota {
            font-size: 9px;
            color: #6b7280;
        }

        table.lineas tr.resumen td {
            border-bottom: none;
            padding: 3px 7px;
        }

        table.lineas tr.total td {
            background-color: #f59e0b;
            color: #1f2937;
            font-weight: bold;
            font-size: 12px;
            padding: 6px 7px;
        }

        table.comparacion {
            width: 100%;
            border-collapse: collapse;
        }

        table.comparacion th {
            background-color: #f3f4f6;
            padding: 5px 7px;
            font-size: 9px;
            text-transform: uppercase;
            color: #374151;
            text-align: left;
        }

        table.comparacion th.num {
            text-align: right;
        }

        .bloque {
            page-break-inside: avoid;
        }

        table.comparacion td {
            padding: 5px 7px;
            border-bottom: 1px solid #e5e7eb;
        }

        .casilla {
            display: inline-block;
            width: 9px;
            height: 9px;
            border: 1px solid #1f2937;
            vertical-align: middle;
        }

        .firma {
            margin-top: 40px;
            width: 100%;
        }

        .firma td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 20px;
        }

        .firma-linea {
            border-top: 1px solid #1f2937;
            padding-top: 4px;
            font-size: 10px;
        }

        .pie {
            position: fixed;
            bottom: -36px;
            left: 0;
            right: 0;
            font-size: 8.5px;
            color: #6b7280;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            padding-top: 4px;
        }
    </style>
</head>

<body>
    <div class="pie">
        Leufu Sur SpA · RUT 77.004.815-K · Luis Sagardia #66, Lebu · {{ config('empresa.correo') }} · {{ config('empresa.telefono_visible') }}
    </div>

    <table class="header-table">
        <tr>
            <td width="55%">
                <img class="logo" src="{{ public_path('images/leufusur-documentos.jpg') }}" alt="LeufuSur, tecnología y seguridad">
            </td>
            <td width="45%">
                <div class="doc-tipo">PROPUESTA COMERCIAL</div>
                <div class="doc-id">Documento: {{ $propuesta->numeroDocumento() }}</div>
            </td>
        </tr>
    </table>

    <div class="titulo">{{ $propuesta->titulo }}</div>
    @if ($propuesta->subtitulo)
        <div class="subtitulo">{{ $propuesta->subtitulo }}</div>
    @else
        <div class="subtitulo"></div>
    @endif

    <table class="partes">
        <tr>
            <td class="caja">
                <div class="caja-header">Cliente</div>
                <div class="caja-cuerpo"><table class="datos">
                    <tr><td class="datos-label">Razón Social</td><td>{{ $cliente->nombre_empresa ?: $cliente->nombre }}</td></tr>
                    <tr><td class="datos-label">RUT</td><td>{{ $cliente->rut_run }}</td></tr>
                    @if ($cliente->direccion)
                        <tr><td class="datos-label">Dirección</td><td>{{ $cliente->direccion }}</td></tr>
                    @endif
                    @if ($propuesta->atencion)
                        <tr><td class="datos-label">Atención</td><td>{{ $propuesta->atencion }}</td></tr>
                    @endif
                </table></div>
            </td>
            <td class="caja">
                <div class="caja-header">Oferente</div>
                <div class="caja-cuerpo"><table class="datos">
                    <tr><td class="datos-label">Razón Social</td><td>Leufu Sur SpA</td></tr>
                    <tr><td class="datos-label">RUT</td><td>77.004.815-K</td></tr>
                    <tr><td class="datos-label">Giro</td><td>Servicios y Soluciones Tecnológicas</td></tr>
                    <tr><td class="datos-label">Dirección</td><td>Luis Sagardia #66, Lebu</td></tr>
                </table></div>
            </td>
        </tr>
    </table>

    <div class="meta">
        Documento: {{ $propuesta->numeroDocumento() }} &nbsp;|&nbsp;
        Fecha de emisión: {{ $fechaLarga($propuesta->fecha_emision) }} &nbsp;|&nbsp;
        Validez: {{ $fechaLarga($propuesta->fecha_validez) }}
        @if ($propuesta->cotizacion?->id_mercado_publico)
            &nbsp;|&nbsp; ID Mercado Público: {{ $propuesta->cotizacion->id_mercado_publico }}
        @endif
    </div>

    @foreach ($antes as $seccion)
        <h2>{{ ++$numeroSeccion }}. {{ $seccion->titulo }}</h2>
        {!! $seccion->contenidoHtml() !!}
    @endforeach

    <h2>{{ ++$numeroSeccion }}. Propuesta económica</h2>

    @foreach ($propuesta->planes as $plan)
        <div @class(['bloque' => $plan->lineas->count() <= 12])>
        @if ($propuesta->planes->count() > 1)
            <h3>{{ $numeroSeccion }}.{{ $loop->iteration }} {{ $plan->nombre }}</h3>
        @endif
        @if ($plan->descripcion)
            <div class="plan-descripcion">{{ $plan->descripcion }}</div>
        @endif

        <table class="lineas">
            <thead>
                <tr>
                    <th width="6%">Ítem</th>
                    <th>Detalle</th>
                    <th width="14%" class="num">Cantidad</th>
                    <th width="16%" class="num">Valor unitario</th>
                    <th width="16%" class="num">Valor neto</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($plan->lineas as $linea)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            {{ $linea->descripcion }}
                            @if ($linea->detalle)
                                <div class="nota">{{ $linea->detalle }}</div>
                            @endif
                        </td>
                        <td class="num">{{ rtrim(rtrim($linea->cantidad, '0'), '.') }} {{ $linea->unidad }}</td>
                        <td class="num">{{ $pesos($linea->valor_unitario) }}</td>
                        <td class="num">{{ $pesos($linea->subtotal_calculado) }}</td>
                    </tr>
                @endforeach
                <tr class="resumen">
                    <td colspan="4" class="num">Total neto</td>
                    <td class="num">{{ $pesos($plan->subtotal_calculado) }}</td>
                </tr>
                <tr class="resumen">
                    <td colspan="4" class="num">IVA (19%)</td>
                    <td class="num">{{ $pesos($plan->iva_calculado) }}</td>
                </tr>
                <tr class="total">
                    <td colspan="4" class="num">TOTAL {{ $propuesta->planes->count() > 1 ? mb_strtoupper($plan->nombre) : '' }}</td>
                    <td class="num">{{ $pesos($plan->total_calculado) }}</td>
                </tr>
            </tbody>
        </table>
        </div>
    @endforeach

    @if ($propuesta->planes->count() > 1)
        <div class="bloque">
        <h3>{{ $numeroSeccion }}.{{ $propuesta->planes->count() + 1 }} Comparación de planes</h3>
        <table class="comparacion">
            <thead>
                <tr>
                    <th>Plan</th>
                    <th class="num">Valor neto</th>
                    <th class="num">IVA</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($propuesta->planes as $plan)
                    <tr>
                        <td>{{ $plan->nombre }}</td>
                        <td class="num">{{ $pesos($plan->subtotal_calculado) }}</td>
                        <td class="num">{{ $pesos($plan->iva_calculado) }}</td>
                        <td class="num"><strong>{{ $pesos($plan->total_calculado) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @endif

    @foreach ($despues as $seccion)
        <h2>{{ ++$numeroSeccion }}. {{ $seccion->titulo }}</h2>
        {!! $seccion->contenidoHtml() !!}
    @endforeach

    <div class="bloque">
    <h2>{{ ++$numeroSeccion }}. Aceptación de la propuesta</h2>
    <p>
        Para aceptar esta propuesta{{ $propuesta->planes->count() > 1 ? ', indique el plan elegido y' : ',' }}
        devuelva este documento firmado o confirme por correo a {{ config('empresa.correo') }}
        o por WhatsApp al {{ config('empresa.telefono_visible') }}, antes del {{ $fechaLarga($propuesta->fecha_validez) }}.
    </p>

    @if ($propuesta->planes->count() > 1)
        <p>
            Plan elegido:
            @foreach ($propuesta->planes as $plan)
                &nbsp;&nbsp;<span class="casilla"></span> {{ $plan->nombre }}
            @endforeach
        </p>
    @endif

    <table class="firma">
        <tr>
            <td>
                <div class="firma-linea">
                    Jonathan Rodríguez Muñoz<br>
                    Representante Legal · Leufu Sur SpA
                </div>
            </td>
            <td>
                <div class="firma-linea">
                    {{ $propuesta->atencion ?: 'Nombre y firma' }}<br>
                    {{ $cliente->nombre_empresa ?: $cliente->nombre }}
                </div>
            </td>
        </tr>
    </table>
    </div>
</body>

</html>
