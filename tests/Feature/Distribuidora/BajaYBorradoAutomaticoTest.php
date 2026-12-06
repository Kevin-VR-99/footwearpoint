<?php

namespace Tests\Feature\Distribuidora;

use App\Mail\AvisoBorradoDistribuidoraMail;
use App\Models\Auditoria;
use App\Models\Distribuidora;
use App\Models\Suscripcion;
use App\Services\Distribuidora\DepurarDistribuidoras;
use App\Services\Distribuidora\ReactivarDistribuidoraAction;
use App\Services\Distribuidora\RegistrarBajaDistribuidoraAction;
use App\Services\Suscripcion\CrearPagoSuscripcionMercadoPagoAction;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Términos 1.7, punto 8: la baja se borra sola a los 60 días y quien deja de
 * pagar 12 meses también, con avisos por correo antes y al borrar.
 */
class BajaYBorradoAutomaticoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Tenant::olvidarCache();
        Mail::fake();
        Carbon::setTestNow('2026-12-06 09:00:00');
        // Todas al corriente: así solo cuenta lo que cada prueba cambia.
        Suscripcion::withoutGlobalScopes()->update(['estado' => 'activa', 'fecha_fin' => '2027-01-31']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function ramirez(): Distribuidora
    {
        return Distribuidora::where('slug', 'calzados-ramirez')->firstOrFail();
    }

    private function enviados(string $clave): int
    {
        // Uno por destinatario: se cuentan los del administrador.
        return Mail::sent(AvisoBorradoDistribuidoraMail::class, fn ($m) => $m->clave === $clave
            && $m->hasTo('admin@calzadosramirez.test'))->count();
    }

    /** Los términos dicen los mismos plazos que usa el comando. */
    public function test_los_terminos_dicen_los_plazos_del_comando(): void
    {
        $texto = preg_replace('/\s+/u', ' ', strip_tags($this->get(route('terminos'))->assertOk()->getContent()));

        $this->assertStringContainsString('se conserva durante '.DepurarDistribuidoras::DIAS_TRAS_BAJA.' días naturales', $texto);
        $this->assertStringContainsString('no se cubre durante '.DepurarDistribuidoras::MESES_SIN_PAGO.' meses', $texto);
        $this->assertStringContainsString('Se avisa por correo 30 y 7 días antes', $texto);
    }

    public function test_registrar_la_baja_suspende_avisa_y_no_deja_pagar(): void
    {
        app(RegistrarBajaDistribuidoraAction::class)->ejecutar($this->ramirez());

        $ramirez = $this->ramirez();
        $this->assertSame('suspendida', $ramirez->estado);
        $this->assertSame(Distribuidora::MOTIVO_BAJA, $ramirez->motivo_suspension);
        $this->assertSame('2026-12-06', $ramirez->baja_solicitada_at->toDateString());
        $this->assertFalse($ramirez->suspendidaPorFaltaDePago());
        $this->assertSame(1, Auditoria::withoutGlobalScopes()->where('accion', 'distribuidora.baja_registrada')->count());

        Mail::assertSent(AvisoBorradoDistribuidoraMail::class, fn ($m) => $m->clave === 'baja_registrada'
            && $m->variables['fecha_borrado'] === '04/02/2027'
            && $m->hasTo('admin@calzadosramirez.test'));

        // Con la baja registrada no se puede pagar: el pago no la cancela.
        $this->expectException(\App\Services\MercadoPago\MercadoPagoException::class);
        app(CrearPagoSuscripcionMercadoPagoAction::class)->ejecutar($ramirez->id);
    }

    public function test_reactivar_cancela_la_baja(): void
    {
        app(RegistrarBajaDistribuidoraAction::class)->ejecutar($this->ramirez());
        app(ReactivarDistribuidoraAction::class)->ejecutar($this->ramirez());

        $ramirez = $this->ramirez();
        $this->assertSame('activa', $ramirez->estado);
        $this->assertNull($ramirez->baja_solicitada_at);

        Carbon::setTestNow('2027-03-01 09:00:00');
        Suscripcion::withoutGlobalScopes()->update(['fecha_fin' => '2027-03-31']);
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->assertNotNull(Distribuidora::find($ramirez->id));
    }

    public function test_la_baja_avisa_7_dias_antes_y_se_borra_a_los_60(): void
    {
        $id = $this->ramirez()->id;
        app(RegistrarBajaDistribuidoraAction::class)->ejecutar($this->ramirez());

        Carbon::setTestNow('2027-01-27 09:00:00');
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->assertSame(0, $this->enviados('borrado_proximo_baja'));

        Carbon::setTestNow('2027-01-28 09:00:00');
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->assertSame(1, $this->enviados('borrado_proximo_baja'));
        $this->assertNotNull(Distribuidora::find($id));

        Carbon::setTestNow('2027-02-04 09:00:00');
        $this->artisan('distribuidoras:depurar --dry-run')->assertSuccessful();
        $this->assertNotNull(Distribuidora::find($id));

        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->assertNull(Distribuidora::find($id));
        Mail::assertSent(AvisoBorradoDistribuidoraMail::class, fn ($m) => $m->clave === 'distribuidora_borrada'
            && str_contains($m->variables['motivo_borrado'], '60 días')
            && $m->hasTo('admin@calzadosramirez.test'));

        $registro = Auditoria::withoutGlobalScopes()->where('accion', 'distribuidora.borrada_definitivamente')->sole();
        $this->assertSame('baja', $registro->datos_previos['motivo']);
        $this->assertNull($registro->usuario_id);
    }

    public function test_12_meses_sin_pagar_avisa_a_los_30_y_7_dias_y_borra(): void
    {
        $ramirez = $this->ramirez();
        Suscripcion::withoutGlobalScopes()->where('distribuidora_id', $ramirez->id)->update(['estado' => 'vencida', 'fecha_fin' => '2026-01-05']);

        // Se borraría el 05/01/2027: faltan 30 días el 06/12/2026.
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->assertSame(1, $this->enviados('borrado_proximo_inactividad'));
        Mail::assertSent(AvisoBorradoDistribuidoraMail::class, fn ($m) => $m->variables['fecha_borrado'] === '05/01/2027'
            && $m->variables['fecha_vencimiento'] === '05/01/2026');

        Carbon::setTestNow('2026-12-29 09:00:00');
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->assertSame(2, $this->enviados('borrado_proximo_inactividad'));

        Carbon::setTestNow('2027-01-05 09:00:00');
        $this->artisan('distribuidoras:depurar')->assertSuccessful();
        $this->assertNull(Distribuidora::find($ramirez->id));
        $this->assertSame(1, $this->enviados('distribuidora_borrada'));
        $this->assertSame('sin_pago', Auditoria::withoutGlobalScopes()
            ->where('accion', 'distribuidora.borrada_definitivamente')->sole()->datos_previos['motivo']);

        // Las demás están al corriente y siguen ahí.
        $this->assertDatabaseHas('distribuidoras', ['slug' => 'boutique-del-calzado']);
    }
}
