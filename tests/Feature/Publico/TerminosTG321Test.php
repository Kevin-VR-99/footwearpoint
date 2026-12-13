<?php

namespace Tests\Feature\Publico;

use App\Http\Middleware\CobroInicialPendiente;
use App\Models\Usuario;
use App\Models\Vale;
use App\Support\PropietarioActual;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * TG-321 (K22) — Términos y condiciones alineados al sistema.
 *
 * Borrador que pasará por revisión jurídica: estas pruebas cuidan que diga lo
 * que hace el sistema y que no afirme que ya cumple la ley. Vencimiento,
 * gracia y suspensión los cubre TerminosTG339Test (K41).
 */
class TerminosTG321Test extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const SECCIONES = [
        'terminos-que-es', 'terminos-cuentas', 'terminos-mensualidad', 'terminos-pagos',
        'terminos-vencimiento', 'terminos-pedidos', 'terminos-vales', 'terminos-datos', 'terminos-contenido', 'terminos-responsabilidad',
        'terminos-cambios', 'terminos-ley', 'terminos-contacto',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
    }

    private function html(): string
    {
        return $this->get(route('terminos'))->assertOk()->getContent();
    }

    /** El texto como lo lee la persona: sin etiquetas y con espacios simples. */
    private function texto(): string
    {
        $texto = html_entity_decode(strip_tags($this->html()), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }

    private function assertDice(string ...$frases): void
    {
        $texto = $this->texto();

        foreach ($frases as $frase) {
            $this->assertStringContainsString($frase, $texto, "Los términos deberían decir «{$frase}»");
        }
    }

    private function assertNoDice(string ...$frases): void
    {
        $texto = mb_strtolower($this->texto());

        foreach ($frases as $frase) {
            $this->assertStringNotContainsString(mb_strtolower($frase), $texto, "Los términos no deberían decir «{$frase}»");
        }
    }

    public function test_el_indice_enlaza_a_cada_seccion_y_cada_seccion_existe(): void
    {
        $html = $this->html();

        foreach (self::SECCIONES as $id) {
            $this->assertStringContainsString('href="#'.$id.'"', $html, "Falta en el índice: {$id}");
            $this->assertSame(1, substr_count($html, 'id="'.$id.'"'), "La sección {$id} no aparece una sola vez");
        }
    }

    public function test_explica_los_cuatro_roles_y_que_la_plataforma_no_vende(): void
    {
        $this->assertDice(
            'presta el servicio de software',
            'La distribuidora contrata el servicio',
            'El cliente mayorista adquiere calzado de una distribuidora para su reventa',
            'El cliente directo adquiere calzado de una distribuidora para consumo propio',
            'FootwearPoint no interviene en la compraventa del calzado',
        );
        $this->assertNoDice('revendedor');
    }

    public function test_pide_mayoria_de_edad(): void
    {
        $this->assertDice('mayor de edad (18 años o más)');
    }

    /** El primer mes antes del panel: es lo que hace CobroInicialPendiente. */
    public function test_el_primer_mes_se_paga_antes_de_usar_el_panel(): void
    {
        $this->assertTrue(class_exists(CobroInicialPendiente::class));
        $this->assertDice('El primer mes se paga antes de acceder al panel.');
    }

    public function test_renovacion_y_cancelacion_sin_cobros_automaticos(): void
    {
        $this->assertDice(
            'No existen cargos recurrentes automáticos',
            'Para no renovar basta con no cubrir la mensualidad siguiente',
            'Para dar de baja la distribuidora',
        );
    }

    public function test_conserva_los_planes_y_la_linea_extra(): void
    {
        $this->assertDice('$299 MXN', '$599 MXN', '$999 MXN', '$150 MXN');
    }

    public function test_trae_la_clausula_de_facturacion(): void
    {
    $this->assertDice(
        'las obligaciones fiscales y la emisión de comprobantes se sujetan a las disposiciones aplicables',
        'Las solicitudes relacionadas con la facturación deberán dirigirse al correo de contacto'
    );

    $this->assertNoDice(
        'no emite comprobante fiscal digital',
        'ni traslada IVA'
    );
    }

    public function test_formas_de_pago_y_que_la_plataforma_no_recibe_el_dinero(): void
    {
        $this->assertDice('Mercado Pago:', 'Transferencia:', 'En sucursal:', 'FootwearPoint no recibe, custodia ni administra el importe');
    }

    public function test_licencia_coherente_con_el_archivo_license(): void
    {
        $licencia = (string) preg_replace('/\s+/u', ' ', (string) file_get_contents(base_path('LICENSE')));
        $this->assertStringContainsString('limitada, no exclusiva, intransferible y revocable', $licencia);

        $this->assertDice(
            'todos los derechos reservados',
            'limitada, no exclusiva, intransferible y revocable',
            'manifiesta contar con los derechos necesarios',
            // Lo que pidió el comité: el tipo de licencia con su nombre.
            'Tipo de licencia: FootwearPoint es software propietario',
            'servicio por suscripción mensual (SaaS)',
            'sin costo (freeware)',
            'contrato de licencia de usuario final',
        );

        // LICENSE remite a la sección por su nombre; si se renombra, que se note.
        $this->assertStringContainsString('"Software, contenido y fotografías"', $licencia);
        $this->assertDice('Software, contenido y fotografías');
    }

    public function test_reglas_de_la_nota_de_cambio(): void
    {
        $this->assertDice(
            'Su importe corresponde a lo efectivamente pagado por el producto devuelto.',
            'La devolución puede ser parcial, por productos o por piezas',
            'Solo puede aplicarse con la distribuidora que la emitió, en un pedido del mismo titular, de forma íntegra y en una sola operación.',
            'No es aplicable en las ventas registradas directamente en sucursal.',
        );
    }

    /** La vigencia de la nota la define cada distribuidora; el texto no fija un número. */
    public function test_la_vigencia_de_la_nota_la_define_la_distribuidora(): void
    {
        $this->assertDice('La vigencia la determina la distribuidora y se indica en cada nota.');
        // 1.7 usa «60 días» para la baja (punto 8); aquí solo importa la nota.
        $this->assertNoDice('vigencia de 60 días');
    }

    /** El vale de sobrante es fijo: el número sale de la misma constante que usa el sistema. */
    public function test_el_sobrante_dice_los_dias_con_que_lo_genera_el_sistema(): void
    {
        $this->assertDice(
            'Si el pedido es de menor importe que la nota, esta se aplica en su totalidad y la diferencia se emite como vale nuevo, con vigencia de '
            .Vale::DIAS_VIGENCIA_TIPIFICADO.' días contados desde su generación.'
        );
    }

    /**
     * La prueba de arriba compara el documento contra la constante, así que si
     * la constante cambia las dos cosas se mueven juntas y sigue pasando. Pero
     * el texto PUBLICADO cambiaría sin que cambie el archivo, y la huella de la
     * versión se calcula sobre el archivo: no lo notaría. Quien aceptó esta
     * versión leyó estos días.
     *
     * Si hay que cambiar la vigencia: cámbiala, sube la versión de los términos
     * en config/legal.php, registra la huella nueva en
     * tests/Feature/Legales/huellas.php y actualiza este número.
     */
    public function test_la_vigencia_del_vale_es_la_de_la_version_publicada(): void
    {
        $this->assertSame(90, Vale::DIAS_VIGENCIA_TIPIFICADO);
    }

    public function test_no_afirma_que_cumple_la_ley(): void
    {
        $this->assertNoDice('en cumplimiento', 'cumple con', 'certificad', '76 Bis');
    }

    public function test_la_pantalla_de_aceptar_muestra_los_dos_documentos_sin_ids_repetidos(): void
    {
        $this->actingAs(Usuario::where('email', 'empleado@calzadosramirez.test')->firstOrFail());

        $html = Livewire::test('auth.aceptar-legales')->html();

        foreach (self::SECCIONES as $id) {
            $this->assertSame(1, substr_count($html, 'id="'.$id.'"'), "La sección {$id} no aparece una sola vez");
        }
    }
}
