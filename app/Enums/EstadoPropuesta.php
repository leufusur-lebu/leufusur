<?php

namespace App\Enums;

enum EstadoPropuesta: string
{
    case Borrador = 'borrador';
    case Enviada = 'enviada';
    case Aceptada = 'aceptada';
    case Rechazada = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Enviada => 'Enviada',
            self::Aceptada => 'Aceptada',
            self::Rechazada => 'Rechazada',
        };
    }

    /**
     * Igual que las cotizaciones: solo un borrador se puede editar.
     */
    public function esEditable(): bool
    {
        return $this === self::Borrador;
    }
}
