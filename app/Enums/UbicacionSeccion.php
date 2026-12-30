<?php

namespace App\Enums;

/**
 * Dónde va una sección de la propuesta respecto de la propuesta económica (los planes).
 */
enum UbicacionSeccion: string
{
    case Antes = 'antes';
    case Despues = 'despues';

    public function label(): string
    {
        return match ($this) {
            self::Antes => 'Antes de los valores',
            self::Despues => 'Después de los valores',
        };
    }
}
