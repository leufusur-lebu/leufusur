<?php

use App\Enums\EstadoPropuesta;
use App\Models\Cotizacion;
use App\Models\Propuesta;
use App\Models\User;
use Livewire\Volt\Volt;

test('guests are redirected to login', function () {
    $this->get(route('gestion.propuestas.index'))->assertRedirect(route('login'));
});

test('lists propuestas and links them in the navigation', function () {
    $propuesta = Propuesta::factory()->create(['titulo' => 'Hosting del puerto']);

    $this->actingAs(User::factory()->create())
        ->get(route('gestion.propuestas.index'))
        ->assertOk()
        ->assertSee('Propuestas comerciales')
        ->assertSee($propuesta->numero_propuesta)
        ->assertSee('Hosting del puerto')
        ->assertSee(route('gestion.propuestas.index'));
});

test('filters by search and estado', function () {
    $this->actingAs(User::factory()->create());
    Propuesta::factory()->create(['titulo' => 'Cámaras Contulmo', 'estado' => EstadoPropuesta::Enviada]);
    Propuesta::factory()->create(['titulo' => 'Hosting puerto', 'estado' => EstadoPropuesta::Borrador]);

    Volt::test('gestion.propuestas.index')
        ->set('search', 'Contulmo')
        ->assertSee('Cámaras Contulmo')
        ->assertDontSee('Hosting puerto')
        ->set('search', '')
        ->set('estado', 'borrador')
        ->assertSee('Hosting puerto')
        ->assertDontSee('Cámaras Contulmo');
});

test('the cotizacion page offers to create a propuesta from it', function () {
    $cotizacion = Cotizacion::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('gestion.cotizaciones.show', $cotizacion))
        ->assertSee('Crear propuesta')
        ->assertSee(route('gestion.propuestas.create', ['cotizacion' => $cotizacion->id]), false);
});
