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
        Schema::create('propuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('cotizacion_id')->nullable()->constrained('cotizaciones')->nullOnDelete();
            $table->string('numero_propuesta')->unique();
            $table->string('titulo');
            $table->string('subtitulo')->nullable();
            $table->string('atencion')->nullable();
            $table->date('fecha_emision');
            $table->date('fecha_validez');
            $table->string('estado')->default('borrador');
            $table->timestamp('enviada_en')->nullable();
            $table->timestamp('aceptada_en')->nullable();
            $table->timestamp('rechazada_en')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('propuestas');
    }
};
