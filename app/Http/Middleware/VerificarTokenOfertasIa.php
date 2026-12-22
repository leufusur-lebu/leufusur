<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege la API de Ofertas IA con un token fijo (OFERTAS_IA_TOKEN),
 * enviado como "Authorization: Bearer <token>".
 */
class VerificarTokenOfertasIa
{
    public function handle(Request $request, Closure $next): Response
    {
        $esperado = (string) config('services.ofertas_ia.token');
        $recibido = (string) $request->bearerToken();

        if ($esperado === '') {
            return response()->json(['message' => 'La API de Ofertas IA no está configurada (OFERTAS_IA_TOKEN).'], 503);
        }

        if ($recibido === '' || ! hash_equals($esperado, $recibido)) {
            return response()->json(['message' => 'No autorizado.'], 401);
        }

        return $next($request);
    }
}
