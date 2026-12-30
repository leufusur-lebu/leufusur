<?php

use App\Enums\EstadoPropuesta;
use App\Mcp\Servers\LeufusurServer;
use App\Mcp\Tools\ActualizarPropuesta;
use App\Mcp\Tools\CrearPropuesta;
use App\Mcp\Tools\LeerCotizacion;
use App\Mcp\Tools\LeerPropuesta;
use App\Mcp\Tools\ListarClientes;
use App\Mcp\Tools\ListarCotizaciones;
use App\Mcp\Tools\ListarPropuestas;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\LineaCotizacion;
use App\Models\Propuesta;
use App\Models\User;
use Laravel\Passport\Passport;

/**
 * @return array<string, mixed>
 */
function datosPropuestaPuerto(array $cambios = []): array
{
    return array_replace_recursive([
        'cliente' => [
            'rut' => '65.110.781-4',
            'tipo' => 'empresa',
            'nombre' => 'Federación de Pescadores del Puerto de Lebu',
            'direccion' => 'Rivera Norte #400, Lebu',
        ],
        'titulo' => 'Renovación de hosting y dominio del sitio web institucional',
        'subtitulo' => 'Puerto Pesquero Artesanal de Lebu',
        'atencion' => 'Sr. Lester Chávez C.',
        'fecha_emision' => '2026-12-30',
        'fecha_validez' => '2027-01-09',
        'secciones' => [
            ['titulo' => 'Presentación', 'contenido' => "Leufu Sur SpA administra el sitio desde 2019.\n\n- Plan Base\n- Plan Web+"],
            ['titulo' => 'Condiciones comerciales', 'ubicacion' => 'despues', 'contenido' => "| Forma de pago | 100% contra factura |\n| Validez | 9 de enero de 2027 |"],
        ],
        'planes' => [
            ['nombre' => 'Plan Base', 'total_neto' => 427600, 'lineas' => [
                ['descripcion' => 'Hosting Profesional SSD 20 GB', 'detalle' => '$159.900 anuales', 'cantidad' => 2, 'valor_unitario' => 159900],
                ['descripcion' => 'Renovación del dominio', 'cantidad' => 2, 'valor_unitario' => 17900],
                ['descripcion' => 'Administración y soporte técnico', 'unidad' => 'MES', 'cantidad' => 24, 'valor_unitario' => 3000],
            ]],
            ['nombre' => 'Plan Web+', 'lineas' => [
                ['descripcion' => 'Todo el Plan Base', 'cantidad' => 1, 'valor_unitario' => 427600],
                ['descripcion' => 'Renovación del sitio', 'unidad' => 'GL', 'cantidad' => 1, 'valor_unitario' => 618300],
            ]],
        ],
    ], $cambios);
}

test('the mcp endpoint requires an oauth token', function () {
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['Accept' => 'application/json, text/event-stream'])
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate');
});

test('the oauth metadata points to the portal authorization endpoints', function () {
    $this->getJson('/.well-known/oauth-authorization-server')
        ->assertOk()
        ->assertJsonPath('authorization_endpoint', route('passport.authorizations.authorize'))
        ->assertJsonPath('token_endpoint', route('passport.token'))
        ->assertJsonPath('registration_endpoint', url('/oauth/register'));

    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk();
});

test('only claude can register as an oauth client', function () {
    $this->postJson('/oauth/register', [
        'client_name' => 'Claude',
        'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
    ])->assertSuccessful();

    $this->postJson('/oauth/register', [
        'client_name' => 'Otro',
        'redirect_uris' => ['https://malicioso.example/callback'],
    ])->assertStatus(400);
});

test('jonathan sees the authorization screen after signing in to the portal', function () {
    // Claves RSA solo para esta prueba, en memoria (en producción vienen de entorno o de storage/).
    $clave = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($clave, $privada);
    config([
        'passport.private_key' => $privada,
        'passport.public_key' => openssl_pkey_get_details($clave)['key'],
    ]);

    $clientId = $this->postJson('/oauth/register', [
        'client_name' => 'Claude',
        'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
    ])->json('client_id');

    $consulta = [
        'response_type' => 'code',
        'client_id' => $clientId,
        'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
        'scope' => 'mcp:use',
        'state' => 'abc',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('a', 64), true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ];

    $this->get('/oauth/authorize?'.http_build_query($consulta))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get('/oauth/authorize?'.http_build_query($consulta))
        ->assertOk()
        ->assertSee('Claude');
});

test('the server offers the seven tools', function () {
    Passport::actingAs(User::factory()->create(), ['mcp:use']);

    $respuesta = $this->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'tools/list',
    ], ['Accept' => 'application/json, text/event-stream']);

    $respuesta->assertOk();

    expect(collect($respuesta->json('result.tools'))->pluck('name')->all())->toEqualCanonicalizing([
        'listar-propuestas', 'leer-propuesta', 'crear-propuesta', 'actualizar-propuesta',
        'listar-cotizaciones', 'leer-cotizacion', 'listar-clientes',
    ]);
});

test('crear-propuesta creates a borrador with its client, sections and plans', function () {
    $response = LeufusurServer::actingAs(User::factory()->create())
        ->tool(CrearPropuesta::class, datosPropuestaPuerto());

    $response->assertOk()->assertSee('creada como borrador');

    $propuesta = Propuesta::with('cliente', 'secciones', 'planes.lineas')->sole();
    expect($propuesta->estado)->toBe(EstadoPropuesta::Borrador);
    expect($propuesta->cliente->rut_run)->toBe('65.110.781-4');
    expect($propuesta->secciones)->toHaveCount(2);
    expect($propuesta->planes)->toHaveCount(2);
    expect((float) $propuesta->planes[0]->subtotal_calculado)->toBe(427600.0);
    expect((float) $propuesta->planes[0]->total_calculado)->toBe(508844.0);
    expect((float) $propuesta->planes[1]->total_calculado)->toBe(1244621.0);
});

test('crear-propuesta reuses an existing client and links its quotation', function () {
    $cliente = Cliente::factory()->create(['rut_run' => '65.110.781-4', 'nombre' => 'Federación']);
    $cotizacion = Cotizacion::factory()->for($cliente)->create();

    LeufusurServer::actingAs(User::factory()->create())
        ->tool(CrearPropuesta::class, datosPropuestaPuerto(['cotizacion' => $cotizacion->numero_cotizacion]))
        ->assertOk();

    expect(Cliente::count())->toBe(1);
    expect(Propuesta::sole()->cotizacion_id)->toBe($cotizacion->id);
});

test('crear-propuesta warns when the stated net total does not match the lines', function () {
    $datos = datosPropuestaPuerto();
    $datos['planes'][0]['total_neto'] = 400000;

    LeufusurServer::actingAs(User::factory()->create())
        ->tool(CrearPropuesta::class, $datos)
        ->assertOk()
        ->assertSee('no $400.000');
});

test('crear-propuesta rejects invalid data and saves nothing', function () {
    LeufusurServer::actingAs(User::factory()->create())
        ->tool(CrearPropuesta::class, datosPropuestaPuerto(['cliente' => ['rut' => '11.111.111-2']]))
        ->assertHasErrors();

    expect(Propuesta::count())->toBe(0);
});

test('actualizar-propuesta replaces plans and keeps the rest', function () {
    $usuario = User::factory()->create();
    LeufusurServer::actingAs($usuario)->tool(CrearPropuesta::class, datosPropuestaPuerto());
    $propuesta = Propuesta::sole();

    LeufusurServer::actingAs($usuario)
        ->tool(ActualizarPropuesta::class, [
            'propuesta' => $propuesta->numero_propuesta,
            'titulo' => 'Título nuevo',
            'planes' => [['nombre' => 'Único', 'lineas' => [['descripcion' => 'Servicio', 'cantidad' => 1, 'valor_unitario' => 1000]]]],
        ])
        ->assertOk();

    $propuesta->refresh()->load('secciones', 'planes');
    expect($propuesta->titulo)->toBe('Título nuevo');
    expect($propuesta->secciones)->toHaveCount(2);
    expect($propuesta->planes)->toHaveCount(1);
    expect((float) $propuesta->planes[0]->total_calculado)->toBe(1190.0);
});

test('actualizar-propuesta refuses a propuesta that is no longer a borrador', function () {
    $propuesta = Propuesta::factory()->create(['estado' => EstadoPropuesta::Enviada, 'titulo' => 'Enviada']);

    LeufusurServer::actingAs(User::factory()->create())
        ->tool(ActualizarPropuesta::class, ['propuesta' => (string) $propuesta->id, 'titulo' => 'Cambio'])
        ->assertHasErrors();

    expect($propuesta->refresh()->titulo)->toBe('Enviada');
});

test('listar-propuestas and leer-propuesta return the saved data', function () {
    $usuario = User::factory()->create();
    LeufusurServer::actingAs($usuario)->tool(CrearPropuesta::class, datosPropuestaPuerto());
    $propuesta = Propuesta::sole();

    LeufusurServer::actingAs($usuario)
        ->tool(ListarPropuestas::class, ['buscar' => 'hosting'])
        ->assertOk()
        ->assertSee($propuesta->numero_propuesta);

    LeufusurServer::actingAs($usuario)
        ->tool(LeerPropuesta::class, ['propuesta' => $propuesta->numero_propuesta])
        ->assertOk()
        ->assertSee(['Plan Web+', 'Forma de pago', 'Renovación del dominio']);
});

test('the quotation and client tools read the portal data', function () {
    $usuario = User::factory()->create();
    $cotizacion = Cotizacion::factory()->create(['descripcion' => 'Cámaras del puerto']);
    LineaCotizacion::factory()->for($cotizacion)->create(['descripcion' => 'Cámara IP domo']);

    LeufusurServer::actingAs($usuario)
        ->tool(ListarCotizaciones::class, ['buscar' => 'puerto'])
        ->assertOk()
        ->assertSee($cotizacion->numero_cotizacion);

    LeufusurServer::actingAs($usuario)
        ->tool(LeerCotizacion::class, ['numero_cotizacion' => $cotizacion->numero_cotizacion])
        ->assertOk()
        ->assertSee('Cámara IP domo');

    LeufusurServer::actingAs($usuario)
        ->tool(ListarClientes::class, ['buscar' => $cotizacion->cliente->rut_run])
        ->assertOk()
        ->assertSee($cotizacion->cliente->nombre);
});
