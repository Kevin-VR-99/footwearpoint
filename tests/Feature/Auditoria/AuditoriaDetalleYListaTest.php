<?php

namespace Tests\Feature\Auditoria;

use App\Models\Auditoria;
use App\Models\Usuario;
use App\Support\Auditoria\EtiquetasAuditoria;
use App\Support\PropietarioActual;
use App\Support\Tenant;
use Database\Seeders\DemoDistribuidoraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreaAdminGeneral;
use Tests\TestCase;

class AuditoriaDetalleYListaTest extends TestCase
{
    use CreaAdminGeneral;
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
    }

    private function comoAdminGeneral(): Usuario
    {
        $admin = $this->adminGeneral();
        $this->app['auth']->forgetGuards();
        $this->actingAs($admin);
        Tenant::olvidarCache();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);

        return $admin;
    }

    private function crearRegistro(array $atributos, ?Carbon $fechaCdmx = null): Auditoria
    {
        $registro = new Auditoria(array_merge([
            'usuario_id' => null,
            'distribuidora_id' => null,
            'accion' => 'correo.plantilla_actualizada',
            'entidad_tipo' => 'plantilla_correo',
            'entidad_id' => null,
            'datos_previos' => null,
            'datos_nuevos' => null,
            'ip_origen' => null,
        ], $atributos));

        if ($fechaCdmx !== null) {
            $registro->created_at = $fechaCdmx;
        }

        $registro->save();

        return $registro;
    }

    public function test_la_lista_muestra_solo_fecha_usuario_accion_e_ip_con_sistema_y_sin_ip(): void
    {
        $admin = $this->comoAdminGeneral();

        $conUsuario = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'plan.actualizado',
            'entidad_tipo' => 'plan_suscripcion',
            'entidad_id' => 987,
            'ip_origen' => '189.203.10.20',
        ], Carbon::create(2026, 12, 6, 22, 15, 0, 'America/Mexico_City'));

        $sinUsuarioNiIp = $this->crearRegistro([
            'usuario_id' => null,
            'accion' => 'actividad.limpieza',
            'entidad_tipo' => 'actividad',
            'entidad_id' => 654,
            'ip_origen' => null,
        ], Carbon::create(2026, 12, 6, 9, 5, 0, 'America/Mexico_City'));

        $pantalla = Livewire::test('admin.auditoria')
            ->assertOk()
            ->assertSeeInOrder(['Fecha y hora', 'Usuario', 'Acción', 'IP'])
            ->assertSee('06/12/2026 10:15 p. m.')
            ->assertSee('06/12/2026 9:05 a. m.')
            ->assertSee($admin->nombreVisible())
            ->assertSee('Plan modificado')
            ->assertSee('189.203.10.20')
            ->assertSee('Sistema')
            ->assertSee('Limpieza de registros de actividad')
            ->assertSee('Sin IP')
            ->assertSee('Ver detalle')
            ->assertSee('wire:click="toggleDetalle('.$conUsuario->id.')"', false)
            ->assertSee('wire:click="toggleDetalle('.$sinUsuarioNiIp->id.')"', false)
            ->assertDontSee('#987')
            ->assertDontSee('#654')
            ->assertDontSee($admin->email)
            ->assertDontSee('data-distribuidora-auditoria', false);

        // Solo 4 encabezados de datos visibles (+ columna sr-only de acción)
        $html = $pantalla->html();
        $this->assertSame(5, preg_match_all('/<th\b/', $html));
    }

    public function test_detalle_de_edicion_con_dos_campos_muestra_todas_las_secciones_y_descripcion_natural(): void
    {
        $admin = $this->comoAdminGeneral();

        $registro = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'correo.plantilla_actualizada',
            'entidad_tipo' => 'plantilla_correo',
            'datos_previos' => [
                'clave' => 'alta_recibida',
                'asunto' => 'Asunto anterior',
                'cuerpo' => 'Cuerpo anterior',
                'password' => 'secreto-no-visible',
            ],
            'datos_nuevos' => [
                'clave' => 'alta_recibida',
                'asunto' => 'Asunto nuevo',
                'cuerpo' => 'Cuerpo nuevo',
            ],
            'ip_origen' => '189.203.45.67',
        ], Carbon::create(2026, 12, 6, 22, 15, 0, 'America/Mexico_City'));

        $esperadoDescripcion = $admin->nombreVisible()
            .' (admin general) editó la plantilla de correo «Solicitud de alta recibida»'
            .' el domingo 6 de diciembre de 2026 a las 10:15 p. m. (hora CDMX),'
            .' desde la IP 189.203.45.67.'
            .' Cambió 2 campos: Asunto y Texto del correo.';

        $pantalla = Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $registro->id)
            ->assertSee($esperadoDescripcion)
            ->assertSee('Plataforma')
            ->assertSee('Asunto anterior')
            ->assertSee('Asunto nuevo')
            ->assertSee('Se guarda en la tabla auditorias de la base de datos, como el registro #'.$registro->id.'.')
            ->assertSee('El antes y el después quedan en formato JSON, en las columnas datos_previos y datos_nuevos.')
            ->assertSee('Es la de la petición web, que llega por el proxy de Railway.')
            ->assertDontSee('secreto-no-visible');

        $html = $pantalla->html();
        $secciones = [
            '¿Qué pasó?',
            'Datos del movimiento',
            'Cambios realizados',
            '¿Dónde se guarda?',
            '¿De dónde sale la IP?',
            'Ver JSON técnico',
        ];
        $ultimaPos = -1;
        foreach ($secciones as $titulo) {
            $pos = strpos($html, $titulo);
            $this->assertNotFalse($pos, "Falta la sección: {$titulo}");
            $this->assertGreaterThan($ultimaPos, $pos, "Orden incorrecto para: {$titulo}");
            $ultimaPos = $pos;
        }
    }

    public function test_detalle_sin_usuario_ni_ip_y_para_creacion_y_eliminacion(): void
    {
        $admin = $this->comoAdminGeneral();
        $fecha = Carbon::create(2026, 12, 6, 22, 15, 0, 'America/Mexico_City');

        $creacionSistema = $this->crearRegistro([
            'usuario_id' => null,
            'accion' => 'catalogo.temporada.creada_automaticamente',
            'entidad_tipo' => 'temporada',
            'entidad_id' => 14,
            'datos_previos' => null,
            'datos_nuevos' => ['nombre' => 'Invierno <script>alert(1)</script>'],
            'ip_origen' => '',
        ], $fecha);

        $eliminacion = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'catalogo.producto.eliminado',
            'entidad_tipo' => 'producto',
            'entidad_id' => 33,
            'datos_previos' => ['nombre' => 'Tenis Urbano'],
            'datos_nuevos' => null,
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $creacionSistema->id)
            ->assertSee('El sistema (tarea automática) creó la temporada «Invierno <script>alert(1)</script>» #14 el domingo 6 de diciembre de 2026 a las 10:15 p. m. (hora CDMX), sin IP (proceso interno).')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Cambió')
            ->assertSee('como el registro #'.$creacionSistema->id.'.');

        Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $eliminacion->id)
            ->assertSee($admin->nombreVisible().' (admin general) eliminó el producto «Tenis Urbano» #33 el domingo 6 de diciembre de 2026 a las 10:15 p. m. (hora CDMX), desde la IP 189.203.10.20.')
            ->assertDontSee('Cambió');
    }

    public function test_auditoria_de_distribuidora_oculta_secciones_tecnicas_de_base_e_ip(): void
    {
        $adminDist = Usuario::where('email', DemoDistribuidoraSeeder::ADMIN)->firstOrFail();
        $this->app['auth']->forgetGuards();
        $this->actingAs($adminDist);
        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
        app(PermissionRegistrar::class)->setPermissionsTeamId(Tenant::id());

        $registro = $this->crearRegistro([
            'usuario_id' => $adminDist->id,
            'distribuidora_id' => Tenant::id(),
            'accion' => 'pedido.cambio_estado',
            'entidad_tipo' => 'pedido',
            'entidad_id' => 77,
            'datos_previos' => ['estado' => 'colocado'],
            'datos_nuevos' => ['estado' => 'listo_entrega'],
            'ip_origen' => '189.203.11.22',
        ], Carbon::create(2026, 12, 6, 22, 15, 0, 'America/Mexico_City'));

        Livewire::test('auditoria.index')
            ->call('toggleDetalle', $registro->id)
            ->assertSee('¿Qué pasó?')
            ->assertSee('Datos del movimiento')
            ->assertSee('Cambios realizados')
            ->assertDontSee('¿Dónde se guarda?')
            ->assertDontSee('¿De dónde sale la IP?')
            ->assertDontSee('tabla auditorias')
            ->assertDontSee('Railway')
            ->assertSee('Ver JSON técnico');
    }

    public function test_descripcion_para_acciones_no_edicion_y_sesiones(): void
    {
        $admin = $this->comoAdminGeneral();
        $fecha = Carbon::create(2026, 12, 6, 22, 15, 0, 'America/Mexico_City');

        $aprobada = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'distribuidora.aprobada',
            'entidad_tipo' => 'distribuidora',
            'entidad_id' => 5,
            'datos_previos' => ['estado' => 'pendiente'],
            'datos_nuevos' => ['estado' => 'activa'],
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        $inicio = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'sesion.inicio_panel',
            'entidad_tipo' => 'usuario',
            'entidad_id' => $admin->id,
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        $cierre = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'sesion.cierre_panel',
            'entidad_tipo' => 'usuario',
            'entidad_id' => $admin->id,
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        $descAprobada = EtiquetasAuditoria::descripcion($aprobada);
        $this->assertStringNotContainsString('editó', $descAprobada);
        $this->assertStringContainsString('registró «Distribuidora aprobada» sobre la distribuidora #5', $descAprobada);
        $this->assertStringContainsString('Cambió 1 campo: Estado.', $descAprobada);

        $descInicio = EtiquetasAuditoria::descripcion($inicio);
        $this->assertStringContainsString('inició sesión en el panel', $descInicio);
        $this->assertStringNotContainsString('registró «Inicio de sesión (panel)»', $descInicio);

        $descCierre = EtiquetasAuditoria::descripcion($cierre);
        $this->assertStringContainsString('cerró sesión en el panel', $descCierre);
    }

    public function test_detalle_de_sesion_muestra_canal_y_oculta_cambios(): void
    {
        $admin = $this->comoAdminGeneral();
        $fecha = Carbon::create(2026, 12, 6, 22, 15, 0, 'America/Mexico_City');

        $inicioPanel = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'sesion.inicio_panel',
            'entidad_tipo' => 'usuario',
            'entidad_id' => $admin->id,
            'datos_nuevos' => ['canal' => 'panel'],
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $inicioPanel->id)
            ->assertSee('Canal')
            ->assertSee('Panel web')
            ->assertDontSee('Cambios realizados')
            ->assertDontSee('Sobre qué fue')
            ->assertSee('Ver JSON técnico');

        $inicioApp = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'sesion.inicio_app',
            'entidad_tipo' => 'usuario',
            'entidad_id' => $admin->id,
            'datos_nuevos' => ['canal' => 'app'],
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $inicioApp->id)
            ->assertSee('Canal')
            ->assertSee('App móvil')
            ->assertDontSee('Cambios realizados');

        $edicion = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'correos.plantilla_actualizada',
            'entidad_tipo' => 'plantilla_correo',
            'entidad_id' => 4,
            'datos_previos' => ['asunto' => 'Antes'],
            'datos_nuevos' => ['asunto' => 'Después'],
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $edicion->id)
            ->assertSee('Cambios realizados')
            ->assertSee('Sobre qué fue')
            ->assertDontSee('Canal')
            ->assertDontSee('Panel web')
            ->assertDontSee('App móvil');
    }

    public function test_json_tecnico_muestra_el_registro_completo_sin_secretos_y_escapado(): void
    {
        $admin = $this->comoAdminGeneral();
        $fecha = Carbon::create(2026, 12, 6, 22, 15, 0, 'America/Mexico_City');

        $edicion = $this->crearRegistro([
            'usuario_id' => $admin->id,
            'accion' => 'correos.plantilla_actualizada',
            'entidad_tipo' => 'plantilla_correo',
            'entidad_id' => 4,
            'datos_previos' => [
                'asunto' => 'Antes <script>alert(1)</script>',
                'password' => 'hunter2',
                'token' => 'SECRETO-NO-DEBE-VERSE',
                'mp_access_token' => 'APP_USR-secreto',
                'clabe' => '012180001234567897',
            ],
            'datos_nuevos' => ['asunto' => 'Después'],
            'ip_origen' => '189.203.10.20',
        ], $fecha);

        $pantalla = Livewire::test('admin.auditoria')
            ->call('toggleDetalle', $edicion->id)
            ->assertSee('Ver JSON técnico')
            ->assertSee('"usuario"')
            ->assertSee('"accion"')
            ->assertSee('"ip_origen"')
            ->assertSee('"fecha"')
            ->assertSee('2026-12-06 22:15:00')
            ->assertSee('America/Mexico_City')
            ->assertDontSee('hunter2')
            ->assertDontSee('SECRETO-NO-DEBE-VERSE')
            ->assertDontSee('APP_USR-secreto')
            ->assertDontSee('<script>alert(1)</script>', false);

        $html = $pantalla->html();
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);

        $sistema = $this->crearRegistro([
            'usuario_id' => null,
            'accion' => 'auditoria.registros_limpiados',
            'entidad_tipo' => 'auditoria',
            'entidad_id' => null,
            'ip_origen' => null,
        ], $fecha);

        $json = EtiquetasAuditoria::jsonCompleto($sistema->fresh());
        $datos = json_decode($json, true);
        $this->assertIsArray($datos);
        $this->assertArrayHasKey('usuario', $datos);
        $this->assertArrayHasKey('accion', $datos);
        $this->assertArrayHasKey('ip_origen', $datos);
        $this->assertArrayHasKey('fecha', $datos);
        $this->assertNull($datos['usuario']);
        $this->assertNull($datos['ip_origen']);
        $this->assertSame('2026-12-06 22:15:00', $datos['fecha']);
        $this->assertSame('America/Mexico_City', $datos['zona_horaria']);
    }
}
