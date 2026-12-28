<?php

namespace App\Models;

use App\Enums\CategoriaProducto;
use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'nombre',
    'slug',
    'marca',
    'modelo',
    'categoria',
    'resumen',
    'descripcion',
    'caracteristicas',
    'precio',
    'disponible',
    'destacado',
    'publicado',
    'foto',
])]
class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use HasFactory;

    protected $table = 'productos';

    protected $attributes = [
        'disponible' => true,
        'destacado' => false,
        'publicado' => false,
    ];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaProducto::class,
            'caracteristicas' => 'array',
            'precio' => 'integer',
            'disponible' => 'boolean',
            'destacado' => 'boolean',
            'publicado' => 'boolean',
        ];
    }

    public function scopePublicado(Builder $query): void
    {
        $query->where('publicado', true);
    }

    /**
     * Orden del catálogo público: disponibles primero, luego destacados y por nombre.
     */
    public function scopeOrdenTienda(Builder $query): void
    {
        $query->orderByDesc('disponible')->orderByDesc('destacado')->orderBy('nombre');
    }

    /**
     * Precio en pesos chilenos con IVA incluido, o "Consultar precio" si no está definido.
     */
    public function precioFormateado(): string
    {
        return $this->precio === null
            ? 'Consultar precio'
            : '$'.number_format($this->precio, 0, ',', '.');
    }

    /**
     * Genera un slug único a partir del nombre (agrega -2, -3… si ya existe).
     */
    public static function generarSlug(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'producto';
        $slug = $base;
        $numero = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$numero++;
        }

        return $slug;
    }

    /**
     * Enlace a WhatsApp con el pedido ya redactado.
     */
    public function enlaceWhatsapp(int $cantidad = 1, bool $conInstalacion = false): string
    {
        $lineas = [
            $this->disponible ? 'Hola Leufu Sur, quiero hacer este pedido:' : 'Hola Leufu Sur, quiero encargar este producto:',
            "{$cantidad} x {$this->nombre}",
        ];

        if ($this->precio === null) {
            $lineas[] = 'Precio: por consultar';
        } else {
            $total = number_format($this->precio * $cantidad, 0, ',', '.');
            $lineas[] = "Total productos: \${$total} (IVA incluido)";
        }

        if ($conInstalacion) {
            $lineas[] = 'Con instalación (por favor cotizar)';
        }

        $lineas[] = route('tienda.show', $this);

        return 'https://wa.me/'.config('services.whatsapp.numero').'?text='.rawurlencode(implode("\n", $lineas));
    }
}
