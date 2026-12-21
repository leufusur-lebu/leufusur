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
        Schema::create('compra_agil_seguimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('codigo');
            $table->string('nombre')->nullable();
            $table->string('organismo')->nullable();
            $table->string('nombre_region')->nullable();
            $table->unsignedBigInteger('monto_disponible')->nullable();
            $table->string('estado')->nullable();
            $table->string('fecha_cierre')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'codigo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compra_agil_seguimientos');
    }
};
