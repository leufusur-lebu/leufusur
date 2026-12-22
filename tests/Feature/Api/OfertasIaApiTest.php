<?php

use App\Models\OfertaIa;

beforeEach(function () {
    config()->set('services.ofertas_ia.token', 'token-de-prueba');
});

function ofertaIaPayload(array $overrides = []): array
{
    return array_merge([
        'tipo' => 'compra_agil',
        'codigo' => '654-289-COT26',
        'nombre' => 'Enlace provisorio de fibra óptica en Lebu',
        'organismo' => 'SERVIU Región del Biobío',
        'zona' => 'biobio',
        'monto' => 7000000,
        'fecha_cierre' => '2026-12-22 12:00',
        'motivo' => 'Fibra óptica en Lebu, calza con redes.',
        'prioridad' => 'alta',
    ], $overrides);
}

test('rejects requests without a valid token', function () {
    $this->postJson('/api/ofertas-ia', ['ofertas' => [ofertaIaPayload()]])
        ->assertUnauthorized();

    $this->withToken('otro-token')
        ->postJson('/api/ofertas-ia', ['ofertas' => [ofertaIaPayload()]])
        ->assertUnauthorized();

    expect(OfertaIa::count())->toBe(0);
});

test('returns 503 when the token is not configured', function () {
    config()->set('services.ofertas_ia.token', null);

    $this->withToken('cualquiera')
        ->postJson('/api/ofertas-ia', ['ofertas' => [ofertaIaPayload()]])
        ->assertStatus(503);
});

test('creates new offers as nueva', function () {
    $this->withToken('token-de-prueba')
        ->postJson('/api/ofertas-ia', ['ofertas' => [
            ofertaIaPayload(),
            ofertaIaPayload(['tipo' => 'licitacion', 'codigo' => '2078-52-LE26', 'nombre' => 'Alarmas SEREMI', 'monto' => null]),
        ]])
        ->assertCreated()
        ->assertJson(['creadas' => 2, 'actualizadas' => 0]);

    $oferta = OfertaIa::where('codigo', '654-289-COT26')->first();

    expect($oferta->estado)->toBe('nueva')
        ->and($oferta->prioridad)->toBe('alta')
        ->and($oferta->monto)->toBe(7000000)
        ->and($oferta->informada_el)->not->toBeNull();
});

test('updates known offers without changing their estado', function () {
    $existente = OfertaIa::factory()->create([
        'codigo' => '654-289-COT26',
        'estado' => 'descartada',
        'monto' => 100,
    ]);

    $this->withToken('token-de-prueba')
        ->postJson('/api/ofertas-ia', ['ofertas' => [ofertaIaPayload()]])
        ->assertOk()
        ->assertJson(['creadas' => 0, 'actualizadas' => 1]);

    expect($existente->refresh()->estado)->toBe('descartada')
        ->and($existente->monto)->toBe(7000000)
        ->and(OfertaIa::count())->toBe(1);
});

test('validates the payload', function () {
    $this->withToken('token-de-prueba')
        ->postJson('/api/ofertas-ia', ['ofertas' => [ofertaIaPayload([
            'tipo' => 'otro',
            'codigo' => 'abc<script>',
            'fecha_cierre' => 'mañana',
        ])]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['ofertas.0.tipo', 'ofertas.0.codigo', 'ofertas.0.fecha_cierre']);
});
