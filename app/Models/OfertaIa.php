<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\OfertaIaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Oportunidad de Mercado Público (compra ágil o licitación) que el asistente
 * de IA marcó como interesante para Leufusur en su revisión diaria.
 *
 * fecha_cierre se guarda como texto "Y-m-d H:i" en hora de Chile, igual que
 * lo entrega Mercado Público, para no mezclar zonas horarias.
 */
class OfertaIa extends Model
{
    /** @use HasFactory<OfertaIaFactory> */
    use HasFactory;

    public const TIPOS = ['compra_agil', 'licitacion'];

    public const ZONAS = ['provincia_arauco', 'biobio'];

    public const PRIORIDADES = ['alta', 'media', 'baja'];

    public const ESTADOS = ['nueva', 'revisada', 'postulada', 'descartada'];

    public const ZONA_HORARIA = 'America/Santiago';

    protected $table = 'ofertas_ia';

    protected $fillable = [
        'tipo',
        'codigo',
        'nombre',
        'organismo',
        'zona',
        'monto',
        'fecha_cierre',
        'motivo',
        'prioridad',
        'estado',
        'informada_el',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
            'informada_el' => 'datetime',
        ];
    }

    /**
     * Link a la ficha pública del proceso en Mercado Público.
     */
    public function urlMercadoPublico(): string
    {
        $codigo = rawurlencode($this->codigo);

        return $this->tipo === 'compra_agil'
            ? 'https://buscador.mercadopublico.cl/ficha?code='.$codigo
            : 'https://www.mercadopublico.cl/Procurement/Modules/RFB/DetailsAcquisition.aspx?idlicitacion='.$codigo;
    }

    /**
     * Fecha de cierre interpretada en hora de Chile, o null si no viene o es inválida.
     */
    public function cierre(): ?CarbonImmutable
    {
        if (blank($this->fecha_cierre)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($this->fecha_cierre, self::ZONA_HORARIA);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Urgencia según el cierre: "cerrada", "hoy", "manana", "pronto" (≤ 3 días) o null.
     */
    public function urgencia(?CarbonImmutable $ahora = null): ?string
    {
        $cierre = $this->cierre();

        if (! $cierre) {
            return null;
        }

        $ahora ??= CarbonImmutable::now(self::ZONA_HORARIA);

        if ($cierre->lessThan($ahora)) {
            return 'cerrada';
        }

        $dias = $ahora->startOfDay()->diffInDays($cierre->startOfDay());

        return match (true) {
            $dias < 1 => 'hoy',
            $dias < 2 => 'manana',
            $dias <= 3 => 'pronto',
            default => null,
        };
    }
}
