<?php

namespace App\Http\Controllers\Gestion;

use App\Http\Controllers\Controller;
use App\Models\Propuesta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PropuestaPdfController extends Controller
{
    /**
     * Descarga la propuesta comercial en PDF con el formato corporativo Leufu Sur.
     */
    public function __invoke(Propuesta $propuesta): Response
    {
        $propuesta->load('cliente', 'cotizacion', 'secciones', 'planes.lineas');

        $nombreArchivo = 'Propuesta-Comercial-'.$propuesta->numeroDocumento().'-'.Str::slug(Str::limit($propuesta->titulo, 40, '')).'.pdf';

        return Pdf::loadView('pdf.propuesta', ['propuesta' => $propuesta])
            ->setPaper('letter')
            ->download($nombreArchivo);
    }
}
