<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Elimina la tabla de la pestaña "Ofertas IA", que fue retirada del portal.
     */
    public function up(): void
    {
        Schema::dropIfExists('ofertas_ia');
    }

    /**
     * La funcionalidad fue retirada; no se recrea la tabla.
     */
    public function down(): void
    {
        //
    }
};
