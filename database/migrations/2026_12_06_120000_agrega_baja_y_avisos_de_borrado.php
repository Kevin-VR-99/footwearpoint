<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baja y borrado automático de distribuidoras (términos 1.7, punto 8).
 *
 * baja_solicitada_at: el día en que el admin general registró la baja; a los
 * 60 días el comando distribuidoras:depurar la borra. avisos_borrado guarda
 * cada correo previo ya mandado para no repetirlo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distribuidoras', function (Blueprint $tabla) {
            $tabla->date('baja_solicitada_at')->nullable()->after('motivo_suspension');
        });

        Schema::create('avisos_borrado', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('distribuidora_id')->constrained('distribuidoras')->cascadeOnDelete();
            $tabla->string('tipo', 32);
            $tabla->date('fecha_borrado');
            $tabla->timestamp('created_at')->nullable();
            $tabla->unique(['distribuidora_id', 'tipo', 'fecha_borrado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_borrado');

        Schema::table('distribuidoras', function (Blueprint $tabla) {
            $tabla->dropColumn('baja_solicitada_at');
        });
    }
};
