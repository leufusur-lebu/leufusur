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
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->string('marca');
            $table->string('modelo')->nullable();
            $table->string('categoria');
            $table->string('resumen');
            $table->text('descripcion')->nullable();
            $table->json('caracteristicas')->nullable();
            $table->unsignedInteger('precio')->nullable()->comment('CLP con IVA incluido; null = consultar');
            $table->boolean('disponible')->default(true);
            $table->boolean('destacado')->default(false);
            $table->boolean('publicado')->default(false);
            $table->string('foto')->nullable();
            $table->timestamps();

            $table->index(['publicado', 'categoria']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
