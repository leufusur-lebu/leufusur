<?php

use App\Enums\CategoriaProducto;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

function fotoPng(string $nombre = 'camara.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nombre, base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
    ));
}

test('guests are redirected to login', function () {
    $this->get(route('gestion.productos.create'))->assertRedirect(route('login'));
});

test('can create a producto with photo and features', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->create());

    Volt::test('gestion.productos.form')
        ->set('nombre', 'IMOU Ranger')
        ->set('categoria', CategoriaProducto::CamaraInterior->value)
        ->set('resumen', 'Cámara giratoria')
        ->set('precio', '39990')
        ->set('caracteristicas', "4 MP\n\n  Visión nocturna  ")
        ->set('publicado', true)
        ->set('foto', fotoPng())
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertRedirect(route('gestion.productos.index'));

    $producto = Producto::sole();

    expect($producto)
        ->slug->toBe('imou-ranger')
        ->precio->toBe(39990)
        ->publicado->toBeTrue()
        ->caracteristicas->toBe(['4 MP', 'Visión nocturna']);
    Storage::disk('local')->assertExists($producto->foto);
});

test('repeated names get a unique slug', function () {
    $this->actingAs(User::factory()->create());
    Producto::factory()->create(['slug' => 'imou-ranger']);

    Volt::test('gestion.productos.form')
        ->set('nombre', 'IMOU Ranger')
        ->set('resumen', 'Otra cámara')
        ->call('guardar')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('productos', ['slug' => 'imou-ranger-2', 'precio' => null]);
});

test('editing keeps the slug and replaces the old photo', function () {
    Storage::fake('local');
    Storage::disk('local')->put('productos/vieja.png', 'contenido');
    $this->actingAs(User::factory()->create());
    $producto = Producto::factory()->create(['slug' => 'original', 'foto' => 'productos/vieja.png']);

    Volt::test('gestion.productos.form', ['producto' => $producto])
        ->assertSet('nombre', $producto->nombre)
        ->set('nombre', 'Nombre nuevo')
        ->set('precio', '')
        ->set('foto', fotoPng())
        ->call('guardar')
        ->assertHasNoErrors();

    expect($producto->refresh())
        ->nombre->toBe('Nombre nuevo')
        ->slug->toBe('original')
        ->precio->toBeNull();
    Storage::disk('local')->assertMissing('productos/vieja.png');
    Storage::disk('local')->assertExists($producto->foto);
});

test('validates required fields, price and photo type', function () {
    $this->actingAs(User::factory()->create());

    Volt::test('gestion.productos.form')
        ->set('precio', '-1')
        ->set('foto', UploadedFile::fake()->create('ficha.pdf', 10, 'application/pdf'))
        ->call('guardar')
        ->assertHasErrors(['nombre', 'resumen', 'precio', 'foto']);

    expect(Producto::count())->toBe(0);
});
