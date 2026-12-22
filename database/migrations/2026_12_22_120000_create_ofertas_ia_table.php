<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ofertas_ia', function (Blueprint $table) {
            $table->id();
            $table->string('tipo');
            $table->string('codigo');
            $table->string('nombre', 500);
            $table->string('organismo')->nullable();
            $table->string('zona')->nullable();
            $table->unsignedBigInteger('monto')->nullable();
            $table->string('fecha_cierre')->nullable();
            $table->text('motivo')->nullable();
            $table->string('prioridad')->default('media');
            $table->string('estado')->default('nueva');
            $table->timestamp('informada_el')->nullable();
            $table->timestamps();

            $table->unique(['tipo', 'codigo']);
            $table->index(['estado', 'fecha_cierre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ofertas_ia');
    }
};
