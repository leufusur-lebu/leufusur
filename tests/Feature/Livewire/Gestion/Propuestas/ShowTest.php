<?php

use App\Enums\EstadoPropuesta;
use App\Models\Cotizacion;
use App\Models\LineaPropuestaPlan;
use App\Models\Propuesta;
use App\Models\PropuestaPlan;
use App\Models\PropuestaSeccion;
use App\Models\User;
use Livewire\Volt\Volt;

function propuestaCompleta(array $atributos = []): Propuesta
{
    $propuesta = Propuesta::factory()->create($atributos);
    PropuestaSeccion::factory()->for($propuesta)->create(['titulo' => 'Presentación', 'contenido' => "Intro\n\n- Punto uno\n- Punto dos"]);
    PropuestaSeccion::factory()->for($propuesta)->create(['titulo' => 'Condiciones comerciales', 'ubicacion' => 'despues', 'orden' => 1]);

    foreach (['Plan Base', 'Plan Web+'] as $orden => $nombre) {
        $plan = PropuestaPlan::factory()->for($propuesta)->create(['nombre' => $nombre, 'orden' => $orden]);
        LineaPropuestaPlan::factory()->for($plan, 'plan')->create(['cantidad' => 1, 'valor_unitario' => 100000 * ($orden + 1), 'subtotal_calculado' => 100000 * ($orden + 1)]);
        $plan->recalcularTotales();
    }

    return $propuesta;
}

test('guests are redirected to login', function () {
    $propuesta = Propuesta::factory()->create();

    $this->get(route('gestion.propuestas.show', $propuesta))->assertRedirect(route('login'));
});

test('the show page renders sections and planes', function () {
    $propuesta = propuestaCompleta();

    $this->actingAs(User::factory()->create())
        ->get(route('gestion.propuestas.show', $propuesta))
        ->assertOk()
        ->assertSee($propuesta->numero_propuesta)
        ->assertSee('Presentación')
        ->assertSee('Punto uno')
        ->assertSee('Plan Web+')
        ->assertSee('$238.000');
});

test('the propuesta moves through its states', function () {
    $this->actingAs(User::factory()->create());
    $propuesta = Propuesta::factory()->create();

    Volt::test('gestion.propuestas.show', ['propuesta' => $propuesta])->call('cambiarEstado', 'enviada');
    expect($propuesta->refresh()->estado)->toBe(EstadoPropuesta::Enviada);
    expect($propuesta->enviada_en)->not->toBeNull();

    Volt::test('gestion.propuestas.show', ['propuesta' => $propuesta])->call('cambiarEstado', 'borrador');
    expect($propuesta->refresh()->estado)->toBe(EstadoPropuesta::Borrador);
    expect($propuesta->enviada_en)->toBeNull();

    $propuesta->marcarEnviada();
    Volt::test('gestion.propuestas.show', ['propuesta' => $propuesta])->call('cambiarEstado', 'aceptada');
    expect($propuesta->refresh()->estado)->toBe(EstadoPropuesta::Aceptada);
    expect($propuesta->aceptada_en)->not->toBeNull();
});

test('an invalid transition shows an error and changes nothing', function () {
    $this->actingAs(User::factory()->create());
    $propuesta = Propuesta::factory()->create();

    Volt::test('gestion.propuestas.show', ['propuesta' => $propuesta])->call('cambiarEstado', 'aceptada');

    expect($propuesta->refresh()->estado)->toBe(EstadoPropuesta::Borrador);
});

test('duplicar creates a new borrador with the same sections, planes and lines', function () {
    $this->actingAs(User::factory()->create());
    $propuesta = propuestaCompleta(['estado' => EstadoPropuesta::Aceptada]);

    Volt::test('gestion.propuestas.show', ['propuesta' => $propuesta])->call('duplicar');

    $copia = Propuesta::where('id', '!=', $propuesta->id)->with('secciones', 'planes.lineas')->first();
    expect($copia->estado)->toBe(EstadoPropuesta::Borrador);
    expect($copia->numero_propuesta)->not->toBe($propuesta->numero_propuesta);
    expect($copia->secciones)->toHaveCount(2);
    expect($copia->planes)->toHaveCount(2);
    expect((float) $copia->planes[1]->total_calculado)->toBe(238000.0);
});

test('eliminar deletes the propuesta and its children', function () {
    $this->actingAs(User::factory()->create());
    $propuesta = propuestaCompleta();

    Volt::test('gestion.propuestas.show', ['propuesta' => $propuesta])
        ->call('eliminar')
        ->assertRedirect(route('gestion.propuestas.index'));

    expect(Propuesta::count())->toBe(0);
    expect(PropuestaPlan::count())->toBe(0);
    expect(LineaPropuestaPlan::count())->toBe(0);
});

test('pdf export returns a downloadable pdf', function () {
    $propuesta = propuestaCompleta();

    $response = $this->actingAs(User::factory()->create())->get(route('gestion.propuestas.pdf', $propuesta));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
    expect($response->headers->get('content-disposition'))->toContain($propuesta->numero_propuesta);
});

test('the pdf uses the cotizacion number when one is linked', function () {
    $cotizacion = Cotizacion::factory()->create();
    $propuesta = propuestaCompleta(['cliente_id' => $cotizacion->cliente_id, 'cotizacion_id' => $cotizacion->id]);

    $response = $this->actingAs(User::factory()->create())->get(route('gestion.propuestas.pdf', $propuesta));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain($cotizacion->numero_cotizacion);
});

test('deleting the linked cotizacion keeps the propuesta', function () {
    $cotizacion = Cotizacion::factory()->create();
    $propuesta = Propuesta::factory()->create(['cliente_id' => $cotizacion->cliente_id, 'cotizacion_id' => $cotizacion->id]);

    $cotizacion->delete();

    expect($propuesta->refresh()->cotizacion_id)->toBeNull();
});

test('section text is escaped and turned into paragraphs and bullets', function () {
    $seccion = PropuestaSeccion::factory()->make(['contenido' => "Hola <script>x</script>\n\n- Uno\n• Dos"]);

    expect($seccion->contenidoHtml())->toBe('<p>Hola &lt;script&gt;x&lt;/script&gt;</p><ul><li>Uno</li><li>Dos</li></ul>');
});

test('section text supports subtitles, tables and bold', function () {
    $seccion = PropuestaSeccion::factory()->make(['contenido' => "### Alcance\n| Plazo | **15 días** |\n|---|---|\n| Pago | Contra factura |"]);

    expect($seccion->contenidoHtml())->toBe(
        '<h4>Alcance</h4><table class="tabla-seccion"><tr><td>Plazo</td><td><strong>15 días</strong></td></tr><tr><td>Pago</td><td>Contra factura</td></tr></table>'
    );
});
