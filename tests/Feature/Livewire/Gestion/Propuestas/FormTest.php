<?php

use App\Enums\EstadoPropuesta;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\LineaCotizacion;
use App\Models\LineaPropuestaPlan;
use App\Models\Propuesta;
use App\Models\PropuestaPlan;
use App\Models\User;
use Livewire\Volt\Volt;

test('guests are redirected to login', function () {
    $this->get(route('gestion.propuestas.create'))->assertRedirect(route('login'));
});

test('the create page renders with the default sections', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('gestion.propuestas.create'))
        ->assertOk()
        ->assertSee('Nueva propuesta comercial')
        ->assertSee('Propuesta económica');

    $componente = Volt::test('gestion.propuestas.form');

    expect(array_column($componente->get('secciones'), 'titulo'))->toBe(['Presentación', 'Alcance', 'Condiciones comerciales']);
    expect($componente->get('planes'))->toHaveCount(1);
});

test('can create a propuesta with two planes and computed totals', function () {
    $this->actingAs(User::factory()->create());
    $cliente = Cliente::factory()->create();

    Volt::test('gestion.propuestas.form')
        ->call('seleccionarCliente', $cliente->id)
        ->set('titulo', 'Renovación de hosting y dominio')
        ->set('atencion', 'Sr. Lester Chávez')
        ->set('secciones', [
            'a' => ['titulo' => 'Presentación', 'contenido' => 'Texto de presentación', 'ubicacion' => 'antes'],
            'b' => ['titulo' => 'Condiciones', 'contenido' => "- Pago contra factura\n- Validez 10 días", 'ubicacion' => 'despues'],
        ])
        ->set('planes', [
            'p1' => ['nombre' => 'Plan Base', 'descripcion' => '', 'lineas' => [
                'l1' => ['descripcion' => 'Hosting 24 meses', 'detalle' => '$159.900 anuales', 'unidad' => 'UN', 'cantidad' => 2, 'valor_unitario' => 159900],
                'l2' => ['descripcion' => 'Dominio', 'detalle' => '', 'unidad' => 'UN', 'cantidad' => 2, 'valor_unitario' => 17900],
            ]],
            'p2' => ['nombre' => 'Plan Web+', 'descripcion' => 'Incluye renovación del sitio', 'lineas' => [
                'l3' => ['descripcion' => 'Renovación del sitio', 'detalle' => '', 'unidad' => 'GL', 'cantidad' => 1, 'valor_unitario' => 500000],
            ]],
        ])
        ->call('guardar')
        ->assertHasNoErrors();

    $propuesta = Propuesta::with('planes.lineas', 'secciones')->first();

    expect($propuesta)->not->toBeNull();
    expect($propuesta->numero_propuesta)->toStartWith('PRP-'.now()->format('Ymd'));
    expect($propuesta->estado)->toBe(EstadoPropuesta::Borrador);
    expect($propuesta->secciones)->toHaveCount(2);
    expect($propuesta->planes)->toHaveCount(2);

    $base = $propuesta->planes[0];
    expect($base->nombre)->toBe('Plan Base');
    expect($base->lineas)->toHaveCount(2);
    expect((float) $base->subtotal_calculado)->toBe(355600.0);
    expect((float) $base->iva_calculado)->toBe(67564.0);
    expect((float) $base->total_calculado)->toBe(423164.0);

    expect((float) $propuesta->planes[1]->total_calculado)->toBe(595000.0);
});

test('requires a cliente, a title and at least one plan with lines', function () {
    $this->actingAs(User::factory()->create());

    Volt::test('gestion.propuestas.form')
        ->set('titulo', '')
        ->set('planes', [])
        ->call('guardar')
        ->assertHasErrors(['cliente_id', 'titulo', 'planes']);

    expect(Propuesta::count())->toBe(0);
});

test('rejects a cotizacion that belongs to another cliente', function () {
    $this->actingAs(User::factory()->create());
    $cliente = Cliente::factory()->create();
    $otraCotizacion = Cotizacion::factory()->create();

    Volt::test('gestion.propuestas.form')
        ->call('seleccionarCliente', $cliente->id)
        ->set('cotizacion_id', (string) $otraCotizacion->id)
        ->set('titulo', 'Propuesta')
        ->call('guardar')
        ->assertHasErrors(['cotizacion_id']);
});

test('starting from a cotizacion prefills the cliente, the title and its lines as a plan', function () {
    $this->actingAs(User::factory()->create());
    $cotizacion = Cotizacion::factory()->create(['descripcion' => 'Cámaras para el puerto']);
    LineaCotizacion::factory()->for($cotizacion)->create(['descripcion' => 'Cámara IP', 'cantidad' => 4, 'valor_unitario' => 80000, 'orden' => 0]);
    LineaCotizacion::factory()->for($cotizacion)->create(['descripcion' => 'Instalación', 'cantidad' => 1, 'valor_unitario' => 120000, 'orden' => 1]);

    $this->get(route('gestion.propuestas.create', ['cotizacion' => $cotizacion->id]))
        ->assertOk()
        ->assertSee($cotizacion->numero_cotizacion)
        ->assertSee('$320.000')
        ->assertSee('$440.000');

    Volt::test('gestion.propuestas.form')
        ->call('seleccionarCliente', $cotizacion->cliente_id)
        ->set('cotizacion_id', (string) $cotizacion->id)
        ->set('titulo', 'Cámaras para el puerto')
        ->set('planes', [])
        ->call('agregarPlanDesdeCotizacion')
        ->call('guardar')
        ->assertHasNoErrors();

    $propuesta = Propuesta::with('planes.lineas')->first();
    expect($propuesta->cotizacion_id)->toBe($cotizacion->id);
    expect($propuesta->numeroDocumento())->toBe($cotizacion->numero_cotizacion);
    expect($propuesta->planes->first()->lineas)->toHaveCount(2);
    expect((float) $propuesta->planes->first()->subtotal_calculado)->toBe(440000.0);
});

test('editing replaces sections, planes and lines', function () {
    $this->actingAs(User::factory()->create());
    $propuesta = Propuesta::factory()->create(['titulo' => 'Original']);
    $plan = PropuestaPlan::factory()->for($propuesta)->create();
    LineaPropuestaPlan::factory()->count(3)->for($plan, 'plan')->create();

    Volt::test('gestion.propuestas.form', ['propuesta' => $propuesta])
        ->assertSet('titulo', 'Original')
        ->set('titulo', 'Editada')
        ->set('planes', ['x' => ['nombre' => 'Único', 'descripcion' => '', 'lineas' => [
            'y' => ['descripcion' => 'Servicio', 'detalle' => '', 'unidad' => 'UN', 'cantidad' => 1, 'valor_unitario' => 1000],
        ]]])
        ->call('guardar')
        ->assertHasNoErrors();

    $propuesta->refresh()->load('planes.lineas');
    expect($propuesta->titulo)->toBe('Editada');
    expect($propuesta->planes)->toHaveCount(1);
    expect($propuesta->planes->first()->lineas)->toHaveCount(1);
    expect(LineaPropuestaPlan::count())->toBe(1);
});

test('a propuesta that is no longer a borrador cannot be edited', function () {
    $this->actingAs(User::factory()->create());
    $propuesta = Propuesta::factory()->create(['estado' => EstadoPropuesta::Enviada]);

    Volt::test('gestion.propuestas.form', ['propuesta' => $propuesta])
        ->assertRedirect(route('gestion.propuestas.show', $propuesta));
});

test('can reorder sections', function () {
    $this->actingAs(User::factory()->create());

    $componente = Volt::test('gestion.propuestas.form')
        ->set('secciones', [
            'a' => ['titulo' => 'Primera', 'contenido' => '', 'ubicacion' => 'antes'],
            'b' => ['titulo' => 'Segunda', 'contenido' => '', 'ubicacion' => 'antes'],
        ])
        ->call('moverSeccion', 'b', -1);

    expect(array_column($componente->get('secciones'), 'titulo'))->toBe(['Segunda', 'Primera']);
});
