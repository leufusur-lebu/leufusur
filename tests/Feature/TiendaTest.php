<?php

use App\Enums\CategoriaProducto;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\ProductoSeeder;
use Illuminate\Support\Facades\Storage;

test('la tienda muestra solo productos publicados con precio IVA incluido', function () {
    Producto::factory()->create(['nombre' => 'Cámara Visible', 'precio' => 39990]);
    Producto::factory()->borrador()->create(['nombre' => 'Cámara Oculta']);

    $this->get(route('tienda.index'))
        ->assertSuccessful()
        ->assertSee('Cámara Visible')
        ->assertSee('$39.990')
        ->assertSee('IVA incluido')
        ->assertDontSee('Cámara Oculta');
});

test('la tienda filtra por categoría e ignora categorías inválidas', function () {
    Producto::factory()->create(['nombre' => 'Cámara Living']);
    Producto::factory()->create(['nombre' => 'Cámara Patio', 'categoria' => CategoriaProducto::CamaraExterior]);

    $this->get(route('tienda.index', ['categoria' => 'camara-exterior']))
        ->assertSee('Cámara Patio')
        ->assertDontSee('Cámara Living');

    $this->get(route('tienda.index', ['categoria' => 'no-existe']))
        ->assertSuccessful()
        ->assertSee('Cámara Living');
});

test('la tienda vacía invita a escribir por WhatsApp', function () {
    $this->get(route('tienda.index'))
        ->assertSuccessful()
        ->assertSee('Estamos preparando el catálogo');
});

test('la ficha muestra el producto y su estado', function () {
    $producto = Producto::factory()->sinPrecio()->agotado()->create(['caracteristicas' => ['Resolución 4 MP']]);

    $this->get(route('tienda.show', $producto))
        ->assertSuccessful()
        ->assertSee($producto->nombre)
        ->assertSee('Resolución 4 MP')
        ->assertSee('Consultar precio')
        ->assertSee('Por encargo');
});

test('un borrador no tiene ficha, pedido ni foto pública', function (string $ruta) {
    $producto = Producto::factory()->borrador()->create();

    $this->get(route($ruta, $producto))->assertNotFound();
})->with(['tienda.show', 'tienda.pedir', 'tienda.foto']);

test('el pedido abre WhatsApp con cantidad, total e instalación', function () {
    $producto = Producto::factory()->create(['nombre' => 'Cámara Uno', 'precio' => 39990]);

    $respuesta = $this->get(route('tienda.pedir', ['producto' => $producto, 'cantidad' => 2, 'instalacion' => 1]))
        ->assertRedirect();

    $destino = rawurldecode($respuesta->headers->get('Location'));

    expect($destino)
        ->toStartWith('https://wa.me/56964375353?text=')
        ->toContain('2 x Cámara Uno')
        ->toContain('$79.980 (IVA incluido)')
        ->toContain('Con instalación')
        ->toContain(route('tienda.show', $producto));
});

test('el pedido corrige cantidades fuera de rango', function (string $cantidad, string $esperado) {
    $producto = Producto::factory()->create(['nombre' => 'Cámara Uno']);

    $respuesta = $this->get(route('tienda.pedir', ['producto' => $producto, 'cantidad' => $cantidad]));

    expect(rawurldecode($respuesta->headers->get('Location')))->toContain("\n{$esperado} x Cámara Uno");
})->with([
    'negativa' => ['-5', '1'],
    'texto' => ['abc', '1'],
    'excesiva' => ['5000', '99'],
]);

test('la foto se sirve si existe y el borrador solo a usuarios autenticados', function () {
    Storage::fake('local');
    Storage::disk('local')->put('productos/a.png', 'contenido');

    $publicado = Producto::factory()->create(['foto' => 'productos/a.png']);
    $borrador = Producto::factory()->borrador()->create(['foto' => 'productos/a.png']);
    $sinArchivo = Producto::factory()->create(['foto' => 'productos/no-existe.png']);

    $this->get(route('tienda.foto', $publicado))->assertSuccessful();
    $this->get(route('tienda.foto', $sinArchivo))->assertNotFound();
    $this->get(route('tienda.foto', $borrador))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('tienda.foto', $borrador))->assertSuccessful();
});

test('la página de inicio muestra la tienda solo si hay productos publicados', function () {
    $this->get(route('home'))->assertSuccessful()->assertDontSee('Productos de seguridad');

    Producto::factory()->create(['nombre' => 'Cámara Portada']);

    $this->get(route('home'))->assertSee('Productos de seguridad')->assertSee('Cámara Portada');
});

test('el catálogo inicial queda como borrador fuera de local y no se duplica ni sobrescribe', function () {
    $this->seed(ProductoSeeder::class);
    expect(Producto::count())->toBe(3)->and(Producto::publicado()->count())->toBe(0);

    Producto::query()->update(['precio' => 45990]);
    $this->seed(ProductoSeeder::class);

    expect(Producto::count())->toBe(3)->and(Producto::where('precio', 45990)->count())->toBe(3);
});
