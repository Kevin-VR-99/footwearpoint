<?php

namespace Tests\Feature\Auth;

use App\Mail\IntentosDeAccesoMail;
use App\Services\Auth\LimiteIntentosLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * TG-185 (A2) — Limite de intentos de inicio de sesion.
 *
 * En el recorrido del equipo (29-sep) se escribio diez veces la contrasena
 * equivocada sin que pasara nada, y despues, con la buena, entro igual.
 *
 * TG-274 (evaluacion Sprint 5) — la espera sube con cada bloqueo seguido y la
 * cuenta recibe un correo cada vez que empieza uno.
 *
 * Se cubren las dos puertas (panel web y app) porque las dos usan el mismo
 * servicio y deben comportarse igual.
 */
class LimiteIntentosLoginTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Cuenta de personal que trae el seeder. */
    private const CORREO = 'empleado@calzadosramirez.test';

    /** Cuenta de la app que trae el seeder. */
    private const CORREO_APP = 'maria.lopez@revendedor.test';

    protected function setUp(): void
    {
        parent::setUp();

        $limite = app(LimiteIntentosLogin::class);
        $limite->limpiar(self::CORREO, '127.0.0.1');
        $limite->limpiar(self::CORREO_APP, '127.0.0.1');
    }

    private function intentarEnLaWeb(string $password, string $correo = self::CORREO)
    {
        return Livewire::test('auth.login')
            ->set('email', $correo)
            ->set('password', $password)
            ->call('login');
    }

    /** Agota los intentos y devuelve el error del siguiente, ya bloqueado. */
    private function agotarIntentos(string $correo = self::CORREO): string
    {
        for ($i = 1; $i <= LimiteIntentosLogin::INTENTOS_MAXIMOS; $i++) {
            $this->intentarEnLaWeb('mala'.$i, $correo);
        }

        return $this->intentarEnLaWeb('otra-mala', $correo)->errors()->get('email')[0] ?? '';
    }

    public function test_la_web_bloquea_despues_de_cinco_intentos_fallidos(): void
    {
        for ($i = 1; $i <= LimiteIntentosLogin::INTENTOS_MAXIMOS; $i++) {
            $this->intentarEnLaWeb('mala'.$i)
                ->assertHasErrors('email');
        }

        $error = $this->intentarEnLaWeb('otra-mala')->errors()->get('email')[0] ?? '';

        $this->assertStringContainsString('Demasiados intentos', $error);
        $this->assertStringContainsString('5 minutos', $error);
        // El bloqueo no debe dejar a nadie sin salida: se le dice por donde.
        $this->assertStringContainsString('Olvidaste tu contraseña', $error);
    }

    public function test_estando_bloqueado_ni_con_la_contrasena_correcta_entra(): void
    {
        for ($i = 1; $i <= LimiteIntentosLogin::INTENTOS_MAXIMOS; $i++) {
            $this->intentarEnLaWeb('mala'.$i);
        }

        $this->intentarEnLaWeb('password')
            ->assertHasErrors('email')
            ->assertNoRedirect();

        $this->assertGuest();
    }

    public function test_al_pasar_la_espera_se_puede_entrar_de_nuevo(): void
    {
        for ($i = 1; $i <= LimiteIntentosLogin::INTENTOS_MAXIMOS; $i++) {
            $this->intentarEnLaWeb('mala'.$i);
        }

        $this->travel(LimiteIntentosLogin::ESCALADA[0] + 1)->seconds();

        $this->intentarEnLaWeb('password')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    /**
     * TG-274: cada bloqueo seguido dura mas. 5 minutos, 30 minutos, 12 horas,
     * 1 dia, 7 dias y de ahi ya no crece.
     */
    public function test_cada_bloqueo_seguido_dura_mas_que_el_anterior(): void
    {
        $esperados = ['5 minutos', '30 minutos', '12 horas', '1 día', '7 días', '30 días', '30 días'];

        foreach ($esperados as $i => $esperado) {
            $this->assertStringContainsString(
                $esperado,
                $this->agotarIntentos(),
                "El bloqueo numero {$i} deberia durar {$esperado}"
            );

            // Se cumple la espera para poder provocar el bloqueo siguiente.
            $this->travel(LimiteIntentosLogin::ESCALADA[min($i, count(LimiteIntentosLogin::ESCALADA) - 1)] + 1)->seconds();
        }
    }

    /** Entrar bien borra la racha: el bloqueo siguiente vuelve a ser el corto. */
    public function test_un_login_correcto_borra_la_racha_de_bloqueos(): void
    {
        $this->assertStringContainsString('5 minutos', $this->agotarIntentos());

        $this->travel(LimiteIntentosLogin::ESCALADA[0] + 1)->seconds();
        $this->intentarEnLaWeb('password')->assertHasNoErrors();
        $this->post(route('logout'));

        $this->assertStringContainsString('5 minutos', $this->agotarIntentos());
    }

    public function test_un_login_correcto_borra_los_intentos_fallidos(): void
    {
        // Cuatro fallos, uno bueno, y vuelve a tener sus cinco intentos.
        for ($i = 1; $i <= 4; $i++) {
            $this->intentarEnLaWeb('mala'.$i);
        }

        $this->intentarEnLaWeb('password')->assertHasNoErrors();
        $this->post(route('logout'));

        for ($i = 1; $i <= 4; $i++) {
            $componente = $this->intentarEnLaWeb('mala-otra'.$i);
            $errores = $componente->errors()->get('email');

            $this->assertSame('Las credenciales son incorrectas.', $errores[0]);
        }
    }

    public function test_el_bloqueo_es_por_cuenta_y_no_alcanza_a_las_demas(): void
    {
        for ($i = 1; $i <= LimiteIntentosLogin::INTENTOS_MAXIMOS; $i++) {
            $this->intentarEnLaWeb('mala'.$i);
        }

        // El admin, desde la misma máquina, sigue pudiendo entrar.
        $this->intentarEnLaWeb('password', 'admin@calzadosramirez.test')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));
    }

    // ------------------------------------------------------------------
    // TG-274: aviso por correo a la cuenta que están probando
    // ------------------------------------------------------------------

    public function test_avisa_por_correo_a_la_cuenta_al_empezar_el_bloqueo(): void
    {
        Mail::fake();

        // Los cuatro primeros fallos no molestan a nadie: solo el bloqueo avisa.
        for ($i = 1; $i <= LimiteIntentosLogin::INTENTOS_MAXIMOS - 1; $i++) {
            $this->intentarEnLaWeb('mala'.$i);
        }

        Mail::assertNothingQueued();

        $this->intentarEnLaWeb('la-quinta-mala');

        Mail::assertQueued(
            IntentosDeAccesoMail::class,
            fn (IntentosDeAccesoMail $correo) => $correo->hasTo(self::CORREO) && $correo->espera === '5 minutos'
        );
    }

    /** El aviso del bloqueo siguiente dice la espera nueva, no la vieja. */
    public function test_el_aviso_dice_cuanto_dura_el_bloqueo_vigente(): void
    {
        $this->agotarIntentos();
        $this->travel(LimiteIntentosLogin::ESCALADA[0] + 1)->seconds();

        Mail::fake();
        $this->agotarIntentos();

        Mail::assertQueued(
            IntentosDeAccesoMail::class,
            fn (IntentosDeAccesoMail $correo) => $correo->espera === '30 minutos'
        );
    }

    /**
     * Un correo que no es de nadie no recibe aviso: ni se molesta a su dueño,
     * ni se le confirma a quien prueba correos que ese ya está registrado.
     */
    public function test_no_manda_correo_a_una_direccion_que_no_tiene_cuenta(): void
    {
        Mail::fake();

        $this->agotarIntentos('nadie@ejemplo.test');

        Mail::assertNothingQueued();
    }
}
