<?php

namespace App\Models;

use App\Enums\UbicacionSeccion;
use Database\Factories\PropuestaSeccionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['propuesta_id', 'titulo', 'contenido', 'ubicacion', 'orden'])]
class PropuestaSeccion extends Model
{
    /** @use HasFactory<PropuestaSeccionFactory> */
    use HasFactory;

    /**
     * Plural en español; Laravel no lo infiere.
     */
    protected $table = 'propuesta_secciones';

    protected function casts(): array
    {
        return [
            'ubicacion' => UbicacionSeccion::class,
        ];
    }

    public function propuesta(): BelongsTo
    {
        return $this->belongsTo(Propuesta::class);
    }

    /**
     * Convierte el texto plano de la sección en HTML seguro: los párrafos se separan con
     * una línea en blanco y las líneas que empiezan con "-" o "•" se muestran como viñetas.
     */
    public function contenidoHtml(): string
    {
        $html = '';
        $parrafo = [];
        $vinetas = [];

        $cerrarParrafo = function () use (&$html, &$parrafo) {
            if ($parrafo !== []) {
                $html .= '<p>'.implode('<br>', $parrafo).'</p>';
                $parrafo = [];
            }
        };

        $cerrarVinetas = function () use (&$html, &$vinetas) {
            if ($vinetas !== []) {
                $html .= '<ul>'.implode('', array_map(fn ($item) => '<li>'.$item.'</li>', $vinetas)).'</ul>';
                $vinetas = [];
            }
        };

        foreach (preg_split('/\R/', (string) $this->contenido) as $linea) {
            $linea = trim($linea);

            if ($linea === '') {
                $cerrarParrafo();
                $cerrarVinetas();

                continue;
            }

            if (preg_match('/^[-•*]\s+(.*)$/u', $linea, $coincidencia)) {
                $cerrarParrafo();
                $vinetas[] = e($coincidencia[1]);

                continue;
            }

            $cerrarVinetas();
            $parrafo[] = e($linea);
        }

        $cerrarParrafo();
        $cerrarVinetas();

        return $html;
    }
}
