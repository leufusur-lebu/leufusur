<?php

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
            'documentos' => [['id' => 1, 'nombre' => 'bases-soporte.pdf']],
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
        ->assertSee('bases-soporte.pdf');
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
