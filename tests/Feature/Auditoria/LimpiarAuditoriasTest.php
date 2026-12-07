<?php

namespace Tests\Feature\Auditoria;

use App\Console\Commands\LimpiarAuditorias;
use App\Models\AceptacionLegal;
use App\Models\Auditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * TG-274 — las direcciones IP de auditoría se borran a los 12 meses.
 *
 * Antes no las borraba nadie. Lo que prueba este archivo es el plazo, que no
 * se lleve por delante la prueba de las aceptaciones legales, y que se pueda
 * correr dos veces, porque un cron se reintenta.
 */
class LimpiarAuditoriasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Sin el scope de distribuidora: la purga es de toda la plataforma. */
    private function auditorias(): int
    {
        return Auditoria::withoutGlobalScopes()->count();
    }

    private function auditoriaDeHace(int $meses, string $accion): void
    {
        DB::table('auditorias')->insert([
            'usuario_id' => null,
            'distribuidora_id' => null,
            'accion' => $accion,
            'entidad_tipo' => 'usuario',
            'entidad_id' => 1,
            'ip_origen' => '203.0.113.7',
            'created_at' => now()->subMonths($meses)->subDay(),
        ]);
    }

    public function test_borra_lo_de_mas_de_doce_meses_y_conserva_el_resto(): void
    {
        DB::table('auditorias')->delete();

        $this->auditoriaDeHace(13, 'vieja.trece_meses');
        $this->auditoriaDeHace(24, 'vieja.dos_anios');
        $this->auditoriaDeHace(11, 'reciente.once_meses');
        $this->auditoriaDeHace(1, 'reciente.un_mes');

        $this->artisan('auditorias:limpiar')->assertSuccessful();

        $quedan = Auditoria::withoutGlobalScopes()->pluck('accion')->all();

        sort($quedan);
        $this->assertSame(['reciente.once_meses', 'reciente.un_mes'], $quedan);
    }

    /**
     * La IP de una aceptación es la prueba de que alguien aceptó esa versión.
     *
     * Vive en otra tabla a propósito. Si la purga la alcanzara, FootwearPoint
     * se quedaría sin con qué demostrar una aceptación justo cuando la
     * discutan, que es lo único para lo que sirve ese dato.
     */
    public function test_no_toca_la_prueba_de_las_aceptaciones_legales(): void
    {
        $antes = AceptacionLegal::withoutGlobalScopes()->count();

        $this->travel(13)->months();
        $this->artisan('auditorias:limpiar')->assertSuccessful();
        $this->travelBack();

        $this->assertSame($antes, AceptacionLegal::withoutGlobalScopes()->count());
        $this->assertGreaterThan(0, $antes, 'El seeder debería dejar aceptaciones; si no, la prueba no prueba nada.');
    }

    /** Un cron se reintenta: la segunda corrida no puede romper ni borrar de más. */
    public function test_correrlo_dos_veces_deja_lo_mismo(): void
    {
        $this->auditoriaDeHace(13, 'vieja.trece_meses');

        $this->artisan('auditorias:limpiar')->assertSuccessful();
        $despuesDeLaPrimera = $this->auditorias();

        $this->artisan('auditorias:limpiar')->assertSuccessful();

        $this->assertSame($despuesDeLaPrimera, $this->auditorias());
    }

    /**
     * El registro fiscal de los pagos vive dentro de una fila de auditoría.
     *
     * EliminarDistribuidoraAction guarda en esa fila los pagos de la
     * mensualidad de una distribuidora ya borrada, y es el único sitio donde
     * quedan. El punto 4 del aviso promete conservarlos; la purga general los
     * borraría a los 12 meses junto con todo lo demás.
     */
    public function test_no_borra_el_registro_de_pagos_de_una_distribuidora_borrada(): void
    {
        DB::table('auditorias')->delete();

        $this->auditoriaDeHace(36, LimpiarAuditorias::ACCION_QUE_NO_SE_BORRA);
        $this->auditoriaDeHace(36, 'otra.cosa_vieja');

        $this->artisan('auditorias:limpiar')->assertSuccessful();

        $this->assertSame(
            [LimpiarAuditorias::ACCION_QUE_NO_SE_BORRA],
            Auditoria::withoutGlobalScopes()->pluck('accion')->all()
        );
    }

    /** El plazo del comando es el que declara el punto 4 del aviso. */
    public function test_el_plazo_es_de_doce_meses(): void
    {
        $this->assertSame(12, LimpiarAuditorias::MESES_DE_CONSERVACION);
    }
}
