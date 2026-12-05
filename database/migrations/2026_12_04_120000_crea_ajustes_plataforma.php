<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes de toda la plataforma que cambia el admin general: el texto de los
 * correos y los días de los avisos de la mensualidad. Sin fila, se usa el
 * valor original del código.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes_plataforma', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('clave', 120)->unique();
            $tabla->text('valor');
            $tabla->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes_plataforma');
    }
};
