<?php

namespace App\Models;

use App\Enums\EstadoPropuesta;
use App\Enums\UbicacionSeccion;
use Database\Factories\PropuestaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

#[Fillable([
    'cliente_id',
    'cotizacion_id',
    'numero_propuesta',
    'titulo',
    'subtitulo',
    'atencion',
    'fecha_emision',
    'fecha_validez',
    'estado',
])]
class Propuesta extends Model
{
    /** @use HasFactory<PropuestaFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'fecha_validez' => 'date',
            'estado' => EstadoPropuesta::class,
            'enviada_en' => 'datetime',
            'aceptada_en' => 'datetime',
            'rechazada_en' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class);
    }

    public function secciones(): HasMany
    {
        return $this->hasMany(PropuestaSeccion::class)->orderBy('orden');
    }

    public function planes(): HasMany
    {
        return $this->hasMany(PropuestaPlan::class)->orderBy('orden');
    }

    /**
     * Secciones que van antes o después de la propuesta económica.
     *
     * @return Collection<int, PropuestaSeccion>
     */
    public function seccionesUbicadas(UbicacionSeccion $ubicacion): Collection
    {
        return $this->secciones->filter(fn (PropuestaSeccion $seccion) => $seccion->ubicacion === $ubicacion)->values();
    }

    /**
     * Número que se muestra en el documento: el de la cotización vinculada (como en las
     * propuestas hechas a mano, que llevan el CTZ) o, si no hay, el propio de la propuesta.
     */
    public function numeroDocumento(): string
    {
        return $this->cotizacion?->numero_cotizacion ?? $this->numero_propuesta;
    }

    /**
     * Genera el siguiente número correlativo del día: PRP-YYYYMMDD-XXX.
     */
    public static function generarNumero(): string
    {
        $consecutivo = static::whereDate('created_at', today())->count() + 1;

        do {
            $numero = sprintf('PRP-%s-%03d', now()->format('Ymd'), $consecutivo++);
        } while (static::where('numero_propuesta', $numero)->exists());

        return $numero;
    }

    public function marcarEnviada(): void
    {
        $this->transicionar(EstadoPropuesta::Borrador, EstadoPropuesta::Enviada, 'enviada_en');
    }

    public function marcarAceptada(): void
    {
        $this->transicionar(EstadoPropuesta::Enviada, EstadoPropuesta::Aceptada, 'aceptada_en');
    }

    public function marcarRechazada(): void
    {
        $this->transicionar(EstadoPropuesta::Enviada, EstadoPropuesta::Rechazada, 'rechazada_en');
    }

    /**
     * Vuelve una propuesta enviada a borrador, para corregirla y reenviarla.
     */
    public function volverABorrador(): void
    {
        $this->transicionar(EstadoPropuesta::Enviada, EstadoPropuesta::Borrador, 'enviada_en', null);
    }

    private function transicionar(EstadoPropuesta $desde, EstadoPropuesta $hacia, string $columnaFecha, mixed $valorFecha = 'ahora'): void
    {
        if ($this->estado !== $desde) {
            throw new RuntimeException(
                "No se puede pasar de \"{$this->estado->label()}\" a \"{$hacia->label()}\"."
            );
        }

        $this->forceFill([
            'estado' => $hacia,
            $columnaFecha => $valorFecha === 'ahora' ? now() : $valorFecha,
        ])->save();
    }

    /**
     * Duplica la propuesta con sus secciones, planes y líneas como un nuevo borrador.
     * Las fechas se re-anclan a hoy conservando los mismos días de validez.
     */
    public function duplicar(): self
    {
        $diasValidez = $this->fecha_emision->diffInDays($this->fecha_validez);

        $nueva = self::create([
            'cliente_id' => $this->cliente_id,
            'cotizacion_id' => $this->cotizacion_id,
            'numero_propuesta' => self::generarNumero(),
            'titulo' => $this->titulo,
            'subtitulo' => $this->subtitulo,
            'atencion' => $this->atencion,
            'fecha_emision' => today(),
            'fecha_validez' => today()->addDays($diasValidez),
            'estado' => EstadoPropuesta::Borrador,
        ]);

        foreach ($this->secciones as $seccion) {
            $nueva->secciones()->create($seccion->only(['titulo', 'contenido', 'ubicacion', 'orden']));
        }

        foreach ($this->planes()->with('lineas')->get() as $plan) {
            $nuevoPlan = $nueva->planes()->create($plan->only(['nombre', 'descripcion', 'orden']));

            foreach ($plan->lineas as $linea) {
                $nuevoPlan->lineas()->create($linea->only([
                    'descripcion', 'detalle', 'unidad', 'cantidad', 'valor_unitario', 'subtotal_calculado', 'orden',
                ]));
            }

            $nuevoPlan->recalcularTotales();
        }

        return $nueva;
    }
}
