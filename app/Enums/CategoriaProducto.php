<?php

namespace App\Enums;

enum CategoriaProducto: string
{
    case CamaraInterior = 'camara-interior';
    case CamaraExterior = 'camara-exterior';
    case Accesorio = 'accesorio';

    public function label(): string
    {
        return match ($this) {
            self::CamaraInterior => 'Cámaras de interior',
            self::CamaraExterior => 'Cámaras de exterior',
            self::Accesorio => 'Accesorios',
        };
    }
}
