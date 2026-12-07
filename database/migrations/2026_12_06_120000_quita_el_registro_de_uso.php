<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TG-274 — fuera el registro de uso (lo que fue TG-406 / A43).
 *
 * Métricas, la única pantalla que leía estas dos tablas, se eliminó. Un dato
 * que se recoge y que nadie consulta no se sostiene en el aviso de
 * privacidad, así que se deja de recoger y se borra lo ya recogido.
 *
 * LOS DATOS NO VUELVEN. down() recrea las tablas con la misma estructura, y
 * tiene que hacerlo: la migración de índices de TG-397 se revierte después de
 * esta y busca su índice en actividad_diaria. Pero las filas no se recuperan,
 * no hay copia de ellas.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Primero el índice de TG-397: en MySQL el DROP TABLE se lo lleva, pero
        // dejar el orden explícito evita depender de eso.
        Schema::dropIfExists('actividad_mensual');
        Schema::dropIfExists('actividad_diaria');
    }

    /** La estructura tal como la creó TG-406; ver esa migración para el porqué. */
    public function down(): void
    {
        Schema::create('actividad_diaria', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $tabla->date('fecha');
            $tabla->string('canal', 10);
            $tabla->unique(['usuario_id', 'fecha', 'canal'], 'actividad_diaria_unica');
            $tabla->index(['fecha', 'canal'], 'actividad_diaria_fecha_canal');
            $tabla->index(['fecha', 'usuario_id'], 'ix_actividad_diaria_fecha_usuario');
        });

        Schema::create('actividad_mensual', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->char('anio_mes', 7);
            $tabla->string('canal', 10);
            $tabla->unsignedInteger('usuarios_unicos')->default(0);
            $tabla->timestamp('calculado_at')->nullable();
            $tabla->unique(['anio_mes', 'canal'], 'actividad_mensual_unica');
        });
    }
};
