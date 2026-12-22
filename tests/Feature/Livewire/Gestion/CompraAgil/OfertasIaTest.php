<?php

use App\Models\CompraAgilSeguimiento;
use App\Models\OfertaIa;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Volt\Volt;

test('the ofertas ia tab lists pending offers and counts the new ones', function () {
    $this->actingAs(User::factory()->create());

    OfertaIa::factory()->create(['nombre' => 'Internet postas rurales Lebu']);
    OfertaIa::factory()->create(['nombre' => 'Oferta descartada', 'estado' => 'descartada']);
    OfertaIa::factory()->create(['nombre' => 'Oferta ya cerrada', 'fecha_cierre' => '2020-01-01 10:00']);

    Volt::test('gestion.compra-agil.index')
        ->assertSee('Ofertas IA')
        ->set('vista', 'ofertas-ia')
        ->assertSee('Internet postas rurales Lebu')
        ->assertDontSee('Oferta descartada')
        ->assertDontSee('Oferta ya cerrada')
        ->assertSee('Ver en Mercado Público');

    expect(Volt::test('gestion.compra-agil.index')->instance()->ofertasIaNuevas)->toBe(1);
});

test('offers can be filtered by estado', function () {
    $this->actingAs(User::factory()->create());

    OfertaIa::factory()->create(['nombre' => 'Oferta pendiente']);
    OfertaIa::factory()->create(['nombre' => 'Oferta descartada', 'estado' => 'descartada']);

    Volt::test('gestion.compra-agil.index')
        ->set('vista', 'ofertas-ia')
        ->set('filtroOfertasIa', 'descartada')
        ->assertSee('Oferta descartada')
        ->assertDontSee('Oferta pendiente');
});

test('the estado of an offer can be changed', function () {
    $this->actingAs(User::factory()->create());
    $oferta = OfertaIa::factory()->create();

    Volt::test('gestion.compra-agil.index')
        ->call('cambiarEstadoOfertaIa', $oferta->id, 'postulada');

    expect($oferta->refresh()->estado)->toBe('postulada');
});

test('an invalid estado is ignored', function () {
    $this->actingAs(User::factory()->create());
    $oferta = OfertaIa::factory()->create();

    Volt::test('gestion.compra-agil.index')
        ->call('cambiarEstadoOfertaIa', $oferta->id, 'inventado');

    expect($oferta->refresh()->estado)->toBe('nueva');
});

test('a compra agil offer can be saved for follow up', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $oferta = OfertaIa::factory()->create(['codigo' => '3942-502-COT26', 'monto' => 640000]);

    Volt::test('gestion.compra-agil.index')
        ->call('guardarOfertaIa', $oferta->id);

    $this->assertDatabaseHas('compra_agil_seguimientos', [
        'user_id' => $user->id,
        'codigo' => '3942-502-COT26',
        'monto_disponible' => 640000,
    ]);
    expect($oferta->refresh()->estado)->toBe('revisada');
});

test('a licitacion offer is not saved as compra agil', function () {
    $this->actingAs(User::factory()->create());
    $oferta = OfertaIa::factory()->licitacion()->create();

    Volt::test('gestion.compra-agil.index')
        ->call('guardarOfertaIa', $oferta->id);

    expect(CompraAgilSeguimiento::count())->toBe(0);
});

test('urgencia is computed in Chile time', function () {
    $ahora = CarbonImmutable::parse('2026-12-22 09:00', 'America/Santiago');

    expect(OfertaIa::factory()->make(['fecha_cierre' => '2026-12-22 12:00'])->urgencia($ahora))->toBe('hoy')
        ->and(OfertaIa::factory()->make(['fecha_cierre' => '2026-12-23 09:00'])->urgencia($ahora))->toBe('manana')
        ->and(OfertaIa::factory()->make(['fecha_cierre' => '2026-12-25 15:00'])->urgencia($ahora))->toBe('pronto')
        ->and(OfertaIa::factory()->make(['fecha_cierre' => '2026-12-30 15:00'])->urgencia($ahora))->toBeNull()
        ->and(OfertaIa::factory()->make(['fecha_cierre' => '2026-12-22 08:00'])->urgencia($ahora))->toBe('cerrada');
});
