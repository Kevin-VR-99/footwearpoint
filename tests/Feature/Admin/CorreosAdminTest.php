<?php

namespace Tests\Feature\Admin;

use App\Mail\AvisoVencimientoSuscripcionMail;
use App\Mail\RestablecerPasswordMail;
use App\Mail\SolicitudAltaRecibidaMail;
use App\Models\AjustePlataforma;
use App\Models\Auditoria;
use App\Models\Distribuidora;
use App\Models\DistribuidoraStaff;
use App\Models\Suscripcion;
use App\Models\SuscripcionAviso;
use App\Models\Usuario;
use App\Services\Correo\PlantillasCorreo;
use App\Services\Suscripcion\CalendarioVencimiento;
use App\Support\PropietarioActual;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\Concerns\CreaAdminGeneral;
use Tests\TestCase;

/**
 * Página Correos del admin general: el texto de cada correo y los días de
 * los avisos de la mensualidad. Reemplaza a Métricas en el menú.
 */
class CorreosAdminTest extends TestCase
{
    use CreaAdminGeneral;
    use RefreshDatabase;

    protected bool $seed = true;

    private const ADMIN_DISTRIBUIDORA = 'admin@calzadosramirez.test';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function comoAdminGeneral(): Usuario
    {
        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
        $admin = $this->adminGeneral();
        $this->actingAs($admin);
        Tenant::olvidarCache();

        return $admin;
    }

    public function test_el_admin_general_ve_todos_los_correos_y_los_tiempos(): void
    {
        $this->comoAdminGeneral();

        $respuesta = $this->get('/admin/correos')
            ->assertOk()
            ->assertSee('Tiempos de los avisos de la mensualidad')
            ->assertSee('data-enlace-lateral', false)
            ->assertSee('Correos');

        foreach (config('correos.plantillas') as $clave => $correo) {
            $respuesta->assertSee('data-correo="'.$clave.'"', false)->assertSee($correo['nombre']);
        }
    }

    public function test_solo_el_admin_general_entra(): void
    {
        $this->get('/admin/correos')->assertRedirect(route('login'));

        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
        $this->actingAs(Usuario::where('email', self::ADMIN_DISTRIBUIDORA)->firstOrFail());

        $this->get('/admin/correos')->assertForbidden();
    }

    public function test_metricas_ya_no_existe(): void
    {
        $this->comoAdminGeneral();

        $this->assertFalse(Route::has('admin.metricas'));
        $this->get('/admin/metricas')->assertNotFound();
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('>Métricas<', false);
    }

    public function test_guardar_un_correo_se_usa_al_enviarlo_y_restaurar_vuelve_al_original(): void
    {
        $this->comoAdminGeneral();

        Livewire::test('admin.correos')
            ->call('editar', 'alta_recibida')
            ->assertSet('asunto', 'Recibimos tu solicitud de alta en FootwearPoint')
            ->set('asunto', 'Ya tenemos tu solicitud, {distribuidora}')
            ->set('cuerpo', "Hola de nuevo, **{distribuidora}**.\n\nTe escribimos pronto.")
            ->assertSee('Ya tenemos tu solicitud, Calzados Ramírez')
            ->call('guardarCorreo')
            ->assertHasNoErrors()
            ->assertSet('clave', null);

        $this->assertSame('Ya tenemos tu solicitud, {distribuidora}', AjustePlataforma::valor('correo.alta_recibida.asunto'));
        $this->assertSame(1, Auditoria::withoutGlobalScopes()->where('accion', 'correo.plantilla_actualizada')->count());

        // Lo que escribe una distribuidora en su nombre no mete HTML.
        $correo = new SolicitudAltaRecibidaMail('Zapatos <b>Pepe</b>', 'Ana');
        $correo->assertHasSubject('Ya tenemos tu solicitud, Zapatos <b>Pepe</b>');
        $html = $correo->render();
        $this->assertStringContainsString('<p>Hola de nuevo, <strong>Zapatos &lt;b&gt;Pepe&lt;/b&gt;</strong>.</p>', $html);
        $this->assertStringContainsString('<p>Te escribimos pronto.</p>', $html);
        $this->assertStringNotContainsString('La revisaremos pronto', $html);

        Livewire::test('admin.correos')->call('editar', 'alta_recibida')->call('restaurarCorreo');

        $this->assertNull(AjustePlataforma::valor('correo.alta_recibida.asunto'));
        $original = new SolicitudAltaRecibidaMail('Zapatos Pepe');
        $original->assertHasSubject('Recibimos tu solicitud de alta en FootwearPoint');
        $this->assertStringContainsString('La revisaremos pronto.', $original->render());
    }

    public function test_editar_plantilla_deja_auditoria_sin_distribuidora_visible_solo_para_admin_general(): void
    {
        $this->comoAdminGeneral();

        Livewire::test('admin.correos')
            ->call('editar', 'alta_recibida')
            ->set('asunto', 'Asunto auditado de alta')
            ->call('guardarCorreo')
            ->assertHasNoErrors();

        $registro = Auditoria::withoutGlobalScopes()
            ->where('accion', 'correo.plantilla_actualizada')
            ->latest('id')
            ->firstOrFail();

        $this->assertNull($registro->distribuidora_id);

        $this->get('/admin/auditoria')
            ->assertOk()
            ->assertSee('Plantilla de correo modificada')
            ->assertSee('Correos')
            ->assertSee('Plantilla de correo');

        Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $registro->id)
            ->assertSee('Asunto auditado de alta')
            ->assertSee('Ver datos técnicos');

        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
        $adminDist = Usuario::where('email', self::ADMIN_DISTRIBUIDORA)->firstOrFail();
        $this->actingAs($adminDist);
        Tenant::olvidarCache();
        setPermissionsTeamId(Tenant::id());

        $this->get('/auditoria')
            ->assertOk()
            ->assertDontSee('Plantilla de correo modificada')
            ->assertDontSee('correo.plantilla_actualizada');
    }

    public function test_el_texto_no_acepta_html_datos_inventados_ni_quitar_el_boton(): void
    {
        $this->comoAdminGeneral();
        $original = config('correos.plantillas.restablecer_password.cuerpo');

        Livewire::test('admin.correos')
            ->call('editar', 'restablecer_password')
            ->set('cuerpo', str_replace("{boton}\n\n", '', $original))
            ->call('guardarCorreo')
            ->assertHasErrors('cuerpo')
            ->set('cuerpo', $original."\n\n<script>alert(1)</script>")
            ->call('guardarCorreo')
            ->assertHasErrors('cuerpo')
            ->set('cuerpo', $original)
            ->set('asunto', 'Hola {contrasena}')
            ->call('guardarCorreo')
            ->assertHasErrors('asunto');

        $this->assertSame(0, AjustePlataforma::query()->count());
    }

    public function test_el_boton_sigue_en_el_correo_editado(): void
    {
        app(PlantillasCorreo::class)->guardar('restablecer_password', 'Nueva contraseña', "Da clic aquí:\n\n{boton}\n\nDura {minutos} minutos.");
        $usuario = Usuario::where('email', self::ADMIN_DISTRIBUIDORA)->firstOrFail();

        $correo = new RestablecerPasswordMail($usuario, 'token-de-prueba');
        $correo->assertHasSubject('Nueva contraseña');
        $html = $correo->render();

        $this->assertStringContainsString('Da clic aquí:', $html);
        $this->assertStringContainsString('token-de-prueba', $html);
        $this->assertStringContainsString('Cambiar mi contraseña</a>', $html);
        $this->assertStringContainsString('Dura '.(int) config('auth.passwords.users.expire').' minutos.', $html);
    }

    public function test_cada_texto_original_es_valido_y_un_dato_que_no_aplica_quita_su_parrafo(): void
    {
        $plantillas = app(PlantillasCorreo::class);

        foreach ($plantillas->catalogo() as $clave => $correo) {
            $this->assertSame([], $plantillas->errores($clave, $correo['asunto'], $correo['cuerpo']), $clave);
        }

        $html = PlantillasCorreo::cuerpoCon("Uno **{a}**.\n\nHasta el {fecha}.\n\nTres", ['a' => '<i>x</i>', 'fecha' => null])->toHtml();
        $this->assertSame('<p>Uno <strong>&lt;i&gt;x&lt;/i&gt;</strong>.</p><p>Tres</p>', $html);
    }

    public function test_guardar_y_restaurar_los_tiempos(): void
    {
        $this->comoAdminGeneral();

        Livewire::test('admin.correos')
            ->assertSet('primer_aviso', '3')
            ->assertSet('segundo_aviso', '1')
            ->assertSet('dias_gracia', '5')
            ->set('primer_aviso', '2')
            ->set('segundo_aviso', '2')
            ->call('guardarTiempos')
            ->assertHasErrors('segundo_aviso')
            ->set('segundo_aviso', '1')
            ->set('dias_gracia', '0')
            ->call('guardarTiempos')
            ->assertHasErrors('dias_gracia')
            ->set('primer_aviso', '7')
            ->set('segundo_aviso', '2')
            ->set('dias_gracia', '3')
            ->call('guardarTiempos')
            ->assertHasNoErrors()
            ->assertSee('data-aviso-terminos', false);

        $this->assertSame([7, 2, 3], [
            CalendarioVencimiento::diasPrimerAviso(),
            CalendarioVencimiento::diasSegundoAviso(),
            CalendarioVencimiento::diasGracia(),
        ]);
        $this->assertSame(1, Auditoria::withoutGlobalScopes()->where('accion', 'suscripcion.tiempos_actualizados')->count());

        Livewire::test('admin.correos')->call('restaurarTiempos')->assertSet('dias_gracia', '5');
        $this->assertSame(CalendarioVencimiento::DIAS_GRACIA, CalendarioVencimiento::diasGracia());
    }

    public function test_el_comando_diario_usa_los_dias_guardados(): void
    {
        Mail::fake();
        config(['suscripcion.vencimiento' => 'suspender']);
        AjustePlataforma::guardar('suscripcion.dias_primer_aviso', '5');
        AjustePlataforma::guardar('suscripcion.dias_segundo_aviso', '2');
        AjustePlataforma::guardar('suscripcion.dias_gracia', '2');

        $usuarioId = Usuario::where('email', self::ADMIN_DISTRIBUIDORA)->value('id');
        $distribuidora = Distribuidora::withoutGlobalScopes()->findOrFail(
            DistribuidoraStaff::withoutGlobalScopes()->where('usuario_id', $usuarioId)->value('distribuidora_id')
        );
        Suscripcion::withoutGlobalScopes()->update(['estado' => 'activa', 'fecha_fin' => '2030-06-15']);
        $suscripcion = Suscripcion::withoutGlobalScopes()->where('distribuidora_id', $distribuidora->id)->latest('id')->firstOrFail();
        $suscripcion->update(['fecha_fin' => '2026-11-10']);

        $avisos = fn (string $tipo) => collect(Mail::sent(AvisoVencimientoSuscripcionMail::class))
            ->filter(fn ($correo) => $correo->hasTo(self::ADMIN_DISTRIBUIDORA) && $correo->tipo === $tipo)->count();

        foreach (['2026-11-03', '2026-11-05', '2026-11-07', '2026-11-08', '2026-11-09'] as $dia) {
            $this->en($dia);
            $this->artisan('suscripciones:vencer')->assertSuccessful();
        }

        // 5 y 2 días antes; 3 y 1 días antes (los originales) ya no avisan.
        $this->assertSame(1, $avisos(SuscripcionAviso::POR_VENCER_3));
        $this->assertSame(1, $avisos(SuscripcionAviso::POR_VENCER_1));
        Mail::assertSent(AvisoVencimientoSuscripcionMail::class, fn ($correo) => $correo->tipo === SuscripcionAviso::POR_VENCER_3
            && str_contains($correo->envelope()->subject, 'vence en 5 días'));
        Mail::assertSent(AvisoVencimientoSuscripcionMail::class, fn ($correo) => $correo->tipo === SuscripcionAviso::POR_VENCER_1
            && str_contains($correo->envelope()->subject, 'vence en 2 días'));

        $this->en('2026-11-10');
        $this->artisan('suscripciones:vencer')->assertSuccessful();
        Mail::assertSent(AvisoVencimientoSuscripcionMail::class, fn ($correo) => $correo->tipo === SuscripcionAviso::VENCE_HOY
            && str_contains($correo->render(), 'empiezan 2 días de gracia'));

        // Gracia de 2 días: el 12 sigue activa y el 13 (día 3) se suspende.
        $this->en('2026-11-12');
        $this->artisan('suscripciones:vencer')->assertSuccessful();
        $this->assertSame('activa', $distribuidora->fresh()->estado);
        Mail::assertSent(AvisoVencimientoSuscripcionMail::class, fn ($correo) => $correo->tipo === SuscripcionAviso::GRACIA
            && str_contains($correo->render(), 'Queda 1 día antes de que se suspenda'));

        $this->en('2026-11-13');
        $this->artisan('suscripciones:vencer')->assertSuccessful();
        $this->assertSame('suspendida', $distribuidora->fresh()->estado);
        $this->assertSame(Distribuidora::MOTIVO_FALTA_PAGO, $distribuidora->fresh()->motivo_suspension);
        $this->assertSame(1, $avisos(SuscripcionAviso::SUSPENDIDA));
    }

    private function en(string $fecha): void
    {
        Carbon::setTestNow(Carbon::parse($fecha.' 12:00:00', 'America/Mexico_City'));
    }
}
