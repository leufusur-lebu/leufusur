<?php

use App\Models\CompraAgilSeguimiento;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Volt\Volt;

beforeEach(function () {
    config()->set('services.mercadopublico.ticket', 'TEST-TICKET');
    config()->set('cache.default', 'array');
});

function fakeListado(): array
{
    return [
        'success' => 'OK',
        'trace' => null,
        'errors' => [],
        'payload' => [
            'items' => [
                [
                    'codigo' => '1234-56-COT26',
                    'nombre' => 'Servicio de soporte TI',
                    'estado' => ['id_estado' => 2, 'codigo' => 'publicada', 'glosa' => 'Publicada'],
                    'fechas' => ['fecha_publicacion' => '2026-12-20 10:00', 'fecha_cierre' => '2026-12-24 16:00'],
                    'montos' => ['moneda' => 'CLP', 'monto_disponible_clp' => 2500000],
                    'institucion' => ['organismo_comprador' => 'Municipalidad de Lebu', 'nombre_region' => 'Región del Biobío ', 'region' => 8],
                    'resumen' => ['total_ofertas_recibidas' => 42],
                    'links' => ['detalle' => '/v2/compra-agil/1234-56-COT26'],
                ],
            ],
            'paginacion' => ['total_paginas' => 1, 'numero_pagina' => 1, 'tamano_pagina' => 20, 'total_resultados' => 1],
        ],
    ];
}

function fakeDetalle(): array
{
    return [
        'success' => 'OK',
        'trace' => null,
        'errors' => [],
        'payload' => [
            'codigo' => '1234-56-COT26',
            'nombre' => 'Servicio de soporte TI',
            'descripcion' => 'Soporte técnico mensual para la municipalidad.',
            'estado' => ['codigo' => 'publicada', 'glosa' => 'Publicada'],
            'fechas' => ['fecha_publicacion' => '2026-12-20 10:00', 'fecha_cierre' => '2026-12-24 16:00'],
            'entrega' => ['direccion_entrega' => 'Av. Principal 123', 'plazo_entrega_dias' => 5],
            'presupuesto' => ['tipo_presupuesto' => 'Estimado', 'moneda' => 'CLP', 'monto_disponible_clp' => 2500000],
            'institucion' => ['organismo_comprador' => 'Municipalidad de Lebu', 'nombre_region' => 'Región del Biobío ', 'rut' => '69.150.100-5', 'region' => 8],
            'productos_solicitados' => [
                ['codigo_producto' => 81111800, 'nombre' => 'Servicios de soporte técnico', 'descripcion' => 'Mesa de ayuda', 'cantidad' => 1, 'unidad_medida' => 'EA'],
            ],
            'resumen' => ['total_ofertas_recibidas' => 42, 'total_demandas' => 0],
            'documentos' => [['id' => 1, 'nombre' => 'bases-soporte.pdf']],
        ],
    ];
}

function fakeRegion(): array
{
    $item = fn (string $codigo, string $nombre, string $organismo) => [
        'codigo' => $codigo,
        'nombre' => $nombre,
        'estado' => ['codigo' => 'publicada', 'glosa' => 'Publicada'],
        'fechas' => ['fecha_publicacion' => '2026-12-20 10:00', 'fecha_cierre' => '2026-12-28 16:00'],
        'montos' => ['moneda' => 'CLP', 'monto_disponible_clp' => 1500000],
        'institucion' => ['organismo_comprador' => $organismo, 'nombre_region' => 'Región del Biobío', 'region' => 8],
        'resumen' => ['total_ofertas_recibidas' => 0],
    ];

    return [
        'success' => 'OK',
        'trace' => null,
        'errors' => [],
        'payload' => [
            'items' => [
                $item('111-1-COT26', 'Reparación de luminarias en Lebu', 'I MUNICIPALIDAD DE LEBU'),
                $item('222-2-COT26', 'Aseo de oficinas en Concepción', 'I MUNICIPALIDAD DE CONCEPCION'),
                $item('333-3-COT26', 'Insumos clínicos para pabellón', 'SERVICIO NACIONAL DE SALUD HOSPITAL DE CORONEL'),
                $item('444-4-COT26', 'Equipos de laboratorio', 'UNIVERSIDAD DEL BIO BIO'),
            ],
            'paginacion' => ['total_paginas' => 1, 'numero_pagina' => 1, 'tamano_pagina' => 50, 'total_resultados' => 4],
        ],
    ];
}

test('guests are redirected to login', function () {
    $this->get(route('gestion.compra-agil.index'))
        ->assertRedirect(route('login'));
});

test('authenticated users can view the compra agil page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('gestion.compra-agil.index'))
        ->assertOk()
        ->assertSee('Compra Ágil')
        ->assertSee('Buscar');
});

test('buscar lists compras agiles from the API', function () {
    Http::fake([
        '*/v2/compra-agil/*' => Http::response(fakeDetalle(), 200),
        '*/v2/compra-agil*' => Http::response(fakeListado(), 200),
    ]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->set('q', 'soporte')
        ->call('buscar')
        ->assertSet('buscado', true)
        ->assertSet('error', '')
        ->assertSee('Servicio de soporte TI')
        ->assertSee('Municipalidad de Lebu')
        ->assertSee('$2.500.000')
        ->assertSee('Cotizaciones')
        ->assertSee('42')
        ->assertSee('Copiar ID')
        ->assertSee('1 resultados');

    Http::assertSent(fn ($request) => $request->hasHeader('ticket', 'TEST-TICKET')
        && str_contains($request->url(), '/v2/compra-agil')
        && str_contains(urldecode($request->url()), 'q=soporte'));
});

test('an empty keyword is not sent to the API', function () {
    Http::fake(['*/v2/compra-agil*' => Http::response(fakeListado(), 200)]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->set('q', '')
        ->set('region', '8')
        ->call('buscar');

    Http::assertSent(function ($request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return ! array_key_exists('q', $query) && ($query['region'] ?? null) === '8';
    });
});

test('an API error is shown gracefully', function () {
    Http::fake([
        '*/v2/compra-agil*' => Http::response([
            'success' => 'NOK',
            'errors' => [['codigo' => 'ESTADO_INVALIDO', 'mensaje' => 'Error', 'detalle' => 'Valor de estado inválido']],
            'payload' => null,
        ], 200),
    ]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->set('q', 'algo')
        ->call('buscar')
        ->assertSet('error', 'Valor de estado inválido')
        ->assertSet('resultados', [])
        ->assertSee('Valor de estado inválido');
});

test('verDetalle loads the detail of a compra agil', function () {
    Http::fake([
        '*/v2/compra-agil/*' => Http::response(fakeDetalle(), 200),
        '*/v2/compra-agil*' => Http::response(fakeListado(), 200),
    ]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->call('verDetalle', '1234-56-COT26')
        ->assertSet('detalleCodigo', '1234-56-COT26')
        ->assertSet('detalleError', '')
        ->assertSee('Servicios de soporte técnico')
        ->assertSee('Mesa de ayuda')
        ->assertSee('Cotizaciones recibidas')
        ->assertSee('42')
        ->assertSee('bases-soporte.pdf');
});

test('searching a compra agil code opens the detail directly', function () {
    Http::fake([
        '*/v2/compra-agil/*' => Http::response(fakeDetalle(), 200),
        '*/v2/compra-agil*' => Http::response(fakeListado(), 200),
    ]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->set('q', '1234-56-cot26')
        ->call('buscar')
        ->assertSet('detalleCodigo', '1234-56-COT26')
        ->assertSet('detalleError', '')
        ->assertSee('Servicios de soporte técnico')
        ->assertSee('Cotizaciones recibidas');

    Http::assertSent(fn ($request) => str_contains($request->url(), '/v2/compra-agil/1234-56-COT26'));
});

test('a missing ticket shows a configuration message and calls no API', function () {
    config()->set('services.mercadopublico.ticket', null);
    Http::fake();

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->call('buscar')
        ->assertSee('Falta configurar el ticket');

    Http::assertNothingSent();
});

test('guardar saves a process for follow-up', function () {
    Http::fake([
        '*/v2/compra-agil/*' => Http::response(fakeDetalle(), 200),
        '*/v2/compra-agil*' => Http::response(fakeListado(), 200),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Volt::test('gestion.compra-agil.index')
        ->set('q', 'soporte')
        ->call('buscar')
        ->call('guardar', '1234-56-COT26');

    $this->assertDatabaseHas('compra_agil_seguimientos', [
        'user_id' => $user->id,
        'codigo' => '1234-56-COT26',
        'nombre' => 'Servicio de soporte TI',
        'organismo' => 'Municipalidad de Lebu',
        'monto_disponible' => 2500000,
        'estado' => 'publicada',
    ]);
});

test('quitarGuardado removes a saved process', function () {
    $user = User::factory()->create();
    CompraAgilSeguimiento::factory()->for($user)->create(['codigo' => '9999-9-COT26']);
    $this->actingAs($user);

    Volt::test('gestion.compra-agil.index')
        ->call('quitarGuardado', '9999-9-COT26');

    $this->assertDatabaseMissing('compra_agil_seguimientos', [
        'user_id' => $user->id,
        'codigo' => '9999-9-COT26',
    ]);
});

test('saved processes appear in the guardados view', function () {
    $user = User::factory()->create();
    CompraAgilSeguimiento::factory()->for($user)->create(['nombre' => 'Proceso guardado de prueba']);
    $this->actingAs($user);

    Volt::test('gestion.compra-agil.index')
        ->set('vista', 'guardados')
        ->assertSee('Proceso guardado de prueba')
        ->assertSee('Guardados (1)');
});

test('a note can be saved on a followed process', function () {
    $user = User::factory()->create();
    $registro = CompraAgilSeguimiento::factory()->for($user)->create();
    $this->actingAs($user);

    Volt::test('gestion.compra-agil.index')
        ->set('vista', 'guardados')
        ->call('editarNota', $registro->id)
        ->set('notaEnEdicion', 'Llamar al encargado el lunes')
        ->call('guardarNota');

    expect($registro->refresh()->notas)->toBe('Llamar al encargado el lunes');
});

test('a user cannot remove another users saved process', function () {
    $owner = User::factory()->create();
    $otro = User::factory()->create();
    $registro = CompraAgilSeguimiento::factory()->for($owner)->create(['codigo' => '5555-5-COT26']);

    $this->actingAs($otro);

    Volt::test('gestion.compra-agil.index')
        ->call('quitarGuardado', '5555-5-COT26');

    $this->assertDatabaseHas('compra_agil_seguimientos', ['id' => $registro->id]);
});

test('the Provincia de Arauco quick-filter narrows results by organismo', function () {
    Http::fake(['*/v2/compra-agil*' => Http::response(fakeRegion(), 200)]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->call('filtrarPorInstitucion', 'arauco')
        ->assertSet('filtroInstitucion', 'arauco')
        ->assertSet('region', '8')
        ->assertSee('Reparación de luminarias en Lebu')
        ->assertDontSee('Aseo de oficinas en Concepción')
        ->assertDontSee('Insumos clínicos para pabellón')
        ->assertDontSee('Equipos de laboratorio');
});

test('the Salud quick-filter shows only health organismos', function () {
    Http::fake(['*/v2/compra-agil*' => Http::response(fakeRegion(), 200)]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->call('filtrarPorInstitucion', 'salud')
        ->assertSee('Insumos clínicos para pabellón')
        ->assertDontSee('Reparación de luminarias en Lebu')
        ->assertDontSee('Equipos de laboratorio');
});

test('the Municipalidades quick-filter shows every municipality in the region', function () {
    Http::fake(['*/v2/compra-agil*' => Http::response(fakeRegion(), 200)]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->call('filtrarPorInstitucion', 'municipalidades')
        ->assertSee('Reparación de luminarias en Lebu')
        ->assertSee('Aseo de oficinas en Concepción')
        ->assertDontSee('Insumos clínicos para pabellón')
        ->assertSee('2 resultados');
});

test('toggling an institution filter off clears it', function () {
    Http::fake(['*/v2/compra-agil*' => Http::response(fakeRegion(), 200)]);

    $this->actingAs(User::factory()->create());

    Volt::test('gestion.compra-agil.index')
        ->call('filtrarPorInstitucion', 'arauco')
        ->assertSet('filtroInstitucion', 'arauco')
        ->call('filtrarPorInstitucion', 'arauco')
        ->assertSet('filtroInstitucion', '');
});
