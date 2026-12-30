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
     * Convierte el texto de la sección en HTML seguro. Todo el texto se escapa; solo se reconocen:
     * - una línea en blanco separa párrafos;
     * - "- " o "• " al inicio de línea: viñeta;
     * - "### " al inicio de línea: subtítulo;
     * - "| celda | celda |": fila de tabla (líneas seguidas forman una tabla);
     * - **texto**: negrita.
     */
    public function contenidoHtml(): string
    {
        $html = '';
        $bloque = null;
        $items = [];

        $cerrarBloque = function () use (&$html, &$bloque, &$items) {
            if ($items !== []) {
                $html .= match ($bloque) {
                    'parrafo' => '<p>'.implode('<br>', $items).'</p>',
                    'vinetas' => '<ul>'.implode('', array_map(fn ($item) => '<li>'.$item.'</li>', $items)).'</ul>',
                    'tabla' => '<table class="tabla-seccion">'.implode('', array_map(
                        fn ($celdas) => '<tr>'.implode('', array_map(fn ($celda) => '<td>'.$celda.'</td>', $celdas)).'</tr>',
                        $items,
                    )).'</table>',
                };
            }

            $bloque = null;
            $items = [];
        };

        $abrir = function (string $tipo) use (&$bloque, $cerrarBloque) {
            if ($bloque !== $tipo) {
                $cerrarBloque();
                $bloque = $tipo;
            }
        };

        foreach (preg_split('/\R/', (string) $this->contenido) as $linea) {
            $linea = trim($linea);

            if ($linea === '') {
                $cerrarBloque();
            } elseif (preg_match('/^#{2,4}\s+(.*)$/u', $linea, $coincidencia)) {
                $cerrarBloque();
                $html .= '<h4>'.self::enLinea($coincidencia[1]).'</h4>';
            } elseif (preg_match('/^[-•*]\s+(.*)$/u', $linea, $coincidencia)) {
                $abrir('vinetas');
                $items[] = self::enLinea($coincidencia[1]);
            } elseif (str_starts_with($linea, '|')) {
                $celdas = array_map('trim', explode('|', trim($linea, '|')));

                // Una fila separadora de Markdown (|---|---|) no se muestra.
                if (collect($celdas)->every(fn ($celda) => preg_match('/^:?-{2,}:?$/', $celda))) {
                    continue;
                }

                $abrir('tabla');
                $items[] = array_map(fn ($celda) => self::enLinea($celda), $celdas);
            } else {
                $abrir('parrafo');
                $items[] = self::enLinea($linea);
            }
        }

        $cerrarBloque();

        return $html;
    }

    /**
     * Escapa el texto y convierte **negrita**.
     */
    private static function enLinea(string $texto): string
    {
        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e($texto));
    }
}
