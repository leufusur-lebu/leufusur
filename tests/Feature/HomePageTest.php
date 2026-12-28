<?php

test('la página de inicio carga correctamente', function () {
    $this->get('/')
        ->assertStatus(200)
        ->assertSee('Leufu Sur');
});

test('la página de inicio muestra las secciones principales', function () {
    $response = $this->get('/');

    $response->assertSee('Nosotros');
    $response->assertSee('Servicios');
    $response->assertSee('Contacto');
});

test('la página de inicio destaca los servicios clave', function () {
    $response = $this->get('/');

    $response->assertSee('Cámaras de seguridad');
    $response->assertSee('Desarrollo web');
    $response->assertSee('Redes de datos');
    $response->assertSee('Mercado Público');
});

test('la página de inicio enlaza a las redes sociales y WhatsApp', function () {
    $response = $this->get('/');

    $response->assertSee('https://www.facebook.com/profile.php?id=61596128236063');
    $response->assertSee('https://wa.me/56964375353');
});

test('la página de inicio usa el logo de la marca', function () {
    $this->get('/')->assertSee('images/leufusur-horizontal.png');
});

test('la página de inicio muestra el teléfono vigente y no el anterior', function () {
    $response = $this->get('/');

    $response->assertSee(config('empresa.telefono_visible'));
    $response->assertSee('tel:'.config('empresa.telefono'));
    $response->assertDontSee('6247 1305');
    $response->assertDontSee('56962471305');
});

test('la página de inicio muestra trabajos realizados con sus fotos', function () {
    $response = $this->get('/');

    $response->assertSee('Trabajos realizados');

    preg_match_all('#images/[\w/.-]+#', $response->getContent(), $imagenes);

    foreach (array_unique($imagenes[0]) as $imagen) {
        expect(public_path($imagen))->toBeFile();
    }
});
