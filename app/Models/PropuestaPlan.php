<?php

namespace App\Models;

use Database\Factories\PropuestaPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['propuesta_id', 'nombre', 'descripcion', 'orden'])]
class PropuestaPlan extends Model
{
    /** @use HasFactory<PropuestaPlanFactory> */
    use HasFactory;

    /**
     * Plural en español; Laravel no lo infiere.
     */
    protected $table = 'propuesta_planes';

    protected function casts(): array
    {
        return [
            'subtotal_calculado' => 'decimal:2',
            'iva_calculado' => 'decimal:2',
            'total_calculado' => 'decimal:2',
        ];
    }

    public function propuesta(): BelongsTo
    {
        return $this->belongsTo(Propuesta::class);
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(LineaPropuestaPlan::class)->orderBy('orden');
    }

    /**
     * Recalcula neto, IVA y total del plan a partir de sus líneas.
     */
    public function recalcularTotales(): void
    {
        $neto = (float) $this->lineas()->sum('subtotal_calculado');
        $iva = round($neto * Cotizacion::IVA);

        $this->forceFill([
            'subtotal_calculado' => $neto,
            'iva_calculado' => $iva,
            'total_calculado' => $neto + $iva,
        ])->save();
    }
}
