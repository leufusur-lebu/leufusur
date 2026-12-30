<?php

namespace App\Models;

use Database\Factories\LineaPropuestaPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['propuesta_plan_id', 'descripcion', 'detalle', 'unidad', 'cantidad', 'valor_unitario', 'subtotal_calculado', 'orden'])]
class LineaPropuestaPlan extends Model
{
    /** @use HasFactory<LineaPropuestaPlanFactory> */
    use HasFactory;

    /**
     * Tabla real es "lineas_propuesta_plan"; no se puede inferir.
     */
    protected $table = 'lineas_propuesta_plan';

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'valor_unitario' => 'decimal:2',
            'subtotal_calculado' => 'decimal:2',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PropuestaPlan::class, 'propuesta_plan_id');
    }
}
