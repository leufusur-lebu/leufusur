<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ActualizarPropuesta;
use App\Mcp\Tools\CrearPropuesta;
use App\Mcp\Tools\LeerCotizacion;
use App\Mcp\Tools\LeerPropuesta;
use App\Mcp\Tools\ListarClientes;
use App\Mcp\Tools\ListarCotizaciones;
use App\Mcp\Tools\ListarPropuestas;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Portal Leufusur')]
#[Version('1.0.0')]
#[Instructions(<<<'TXT'
Conector del portal de gestión de Leufu Sur SpA (Lebu, Chile), empresa de servicios tecnológicos:
infraestructura TI, desarrollo de software, sitios web, videovigilancia IP, redes, fibra óptica y
electricidad. Sirve para redactar y mantener propuestas comerciales que Jonathan revisa y envía.

- Toda propuesta se crea como borrador. El conector no envía, no cambia estados y no borra nada.
- Antes de crear, revisa si ya existe (listar-propuestas) y, si nace de una cotización, léela
  (leer-cotizacion) y vincúlala con "cotizacion".
- Valores en pesos chilenos, netos. El portal calcula el IVA (19%) y los totales de cada plan.
- Escribe en español de Chile, en tono profesional. Secciones habituales, en orden: Presentación,
  Situación actual, Alcance, (valores), Beneficios, Servicios opcionales, Condiciones comerciales.
  El PDF agrega solo la portada, la numeración, la sección de aceptación y las firmas.
- Para editar, lee la propuesta completa con leer-propuesta y envía de vuelta todas las secciones
  o todos los planes, porque esas listas se reemplazan completas.
TXT)]
class LeufusurServer extends Server
{
    protected array $tools = [
        ListarPropuestas::class,
        LeerPropuesta::class,
        CrearPropuesta::class,
        ActualizarPropuesta::class,
        ListarCotizaciones::class,
        LeerCotizacion::class,
        ListarClientes::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
