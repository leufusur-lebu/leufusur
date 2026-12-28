<?php

namespace App\Http\Controllers;

use App\Enums\CategoriaProducto;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TiendaController extends Controller
{
    /**
     * Catálogo público, con filtro opcional por categoría.
     */
    public function index(Request $request): View
    {
        $categoria = $request->enum('categoria', CategoriaProducto::class);

        return view('tienda.index', [
            'categoriaActual' => $categoria,
            'categorias' => Producto::query()->publicado()->distinct()->pluck('categoria')->sortBy(
                fn (CategoriaProducto $opcion) => array_search($opcion, CategoriaProducto::cases(), true)
            ),
            'productos' => Producto::query()
                ->publicado()
                ->when($categoria, fn ($query) => $query->where('categoria', $categoria))
                ->ordenTienda()
                ->get(),
        ]);
    }

    public function show(Producto $producto): View
    {
        abort_unless($producto->publicado, 404);

        return view('tienda.show', ['producto' => $producto]);
    }

    /**
     * Arma el pedido con los datos del servidor y lo abre en WhatsApp.
     */
    public function pedir(Request $request, Producto $producto): RedirectResponse
    {
        abort_unless($producto->publicado, 404);

        $cantidad = min(max($request->integer('cantidad', 1), 1), 99);

        return redirect()->away($producto->enlaceWhatsapp($cantidad, $request->boolean('instalacion')));
    }

    /**
     * Sirve la foto. Los borradores solo la muestran a usuarios autenticados.
     */
    public function foto(Request $request, Producto $producto): StreamedResponse
    {
        abort_unless($producto->publicado || $request->user(), 404);
        abort_unless($producto->foto && Storage::disk('local')->exists($producto->foto), 404);

        return Storage::disk('local')->response($producto->foto);
    }
}
