<?php

namespace App\Models;

use Database\Factories\CompraAgilSeguimientoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompraAgilSeguimiento extends Model
{
    /** @use HasFactory<CompraAgilSeguimientoFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'codigo',
        'nombre',
        'organismo',
        'nombre_region',
        'monto_disponible',
        'estado',
        'fecha_cierre',
        'notas',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
