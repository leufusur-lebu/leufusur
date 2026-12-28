<?php

use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

test('guests are redirected to login', function () {
    $this->get(route('gestion.productos.index'))->assertRedirect(route('login'));
});

test('lists published and draft productos', function () {
    $this->actingAs(User::factory()->create());
    Producto::factory()->create(['nombre' => 'Cámara Publicada']);
    Producto::factory()->borrador()->create(['nombre' => 'Cámara Borrador']);

    $this->get(route('gestion.productos.index'))
        ->assertSuccessful()
        ->assertSeeVolt('gestion.productos.index')
        ->assertSee('Cámara Publicada')
        ->assertSee('Cámara Borrador');

    Volt::test('gestion.productos.index')
        ->set('search', 'Publicada')
        ->assertSee('Cámara Publicada')
        ->assertDontSee('Cámara Borrador');
});

test('can toggle publicado and disponible', function () {
    $this->actingAs(User::factory()->create());
    $producto = Producto::factory()->borrador()->create();

    Volt::test('gestion.productos.index')
        ->call('alternarPublicado', $producto->id)
        ->call('alternarDisponible', $producto->id);

    expect($producto->refresh())
        ->publicado->toBeTrue()
        ->disponible->toBeFalse();
});

test('deleting a producto removes its photo', function () {
    Storage::fake('local');
    Storage::disk('local')->put('productos/a.png', 'contenido');
    $this->actingAs(User::factory()->create());
    $producto = Producto::factory()->create(['foto' => 'productos/a.png']);

    Volt::test('gestion.productos.index')->call('eliminar', $producto->id);

    $this->assertModelMissing($producto);
    Storage::disk('local')->assertMissing('productos/a.png');
});
