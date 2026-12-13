<?php

namespace Tests\Feature\Publico;

use App\Models\PlanSuscripcion;
use App\Services\Distribuidora\CupoRevendedoresDistribuidora;
use App\Support\DocumentosLegales;
use Database\Seeders\PlanSuscripcionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TG-412 (K47) — Términos 1.5: clientes mayoristas incluidos por plan y el
 * cargo de cada uno de más.
 *
 * Los números salen del seeder de planes y de CupoRevendedoresDistribuidora:
 * si cambian, estas pruebas piden corregir los términos (y subir su versión).
 */
class TerminosTG412Test extends TestCase
{
    use RefreshDatabase;

    /** El texto como lo lee la persona: sin etiquetas y con espacios simples. */
    private function texto(): string
    {
        $html = $this->get(route('terminos'))->assertOk()->getContent();
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }

    private function assertDice(string ...$frases): void
    {
        $texto = $this->texto();

        foreach ($frases as $frase) {
            $this->assertStringContainsString($frase, $texto, "Los términos deberían decir «{$frase}»");
        }
    }

    /**
     * La 1.5 trajo este contenido y las versiones que siguen lo conservan: la
     * evaluación de Sprint 5 reescribió el resto del documento y la revisión
     * de Ailton movió el deber de exportar al punto 8, sin tocar estas reglas.
     */
    public function test_es_la_version_vigente(): void
    {
        // 1.9: tipo de licencia y menos definiciones; estas reglas no cambian.
        $this->assertSame('1.10', DocumentosLegales::version(DocumentosLegales::TERMINOS));
        $this->assertDice(
            'Versión '.DocumentosLegales::version(DocumentosLegales::TERMINOS),
            DocumentosLegales::fecha(DocumentosLegales::TERMINOS),
        );
    }

    /** Cada fila de la tabla dice lo mismo que el plan: precio, líneas y mayoristas. */
    public function test_la_tabla_trae_los_mayoristas_de_cada_plan(): void
    {
        $this->seed(PlanSuscripcionSeeder::class);

        $this->assertDice('Clientes mayoristas activos incluidos');

        // Las celdas, sin sus clases: <td>Básico</td><td>$299 MXN</td>…
        $html = $this->get(route('terminos'))->assertOk()->getContent();
        $filas = (string) preg_replace(['/<td[^>]*>/', '/\s+/u'], ['<td>', ' '], $html);

        foreach (PlanSuscripcion::query()->orderBy('precio_base_mensual')->get() as $plan) {
            $this->assertStringContainsString(sprintf(
                '<td>%s</td><td>$%s MXN</td><td>%d</td><td>%d</td>',
                $plan->nombre,
                number_format((float) $plan->precio_base_mensual, 0),
                $plan->lineas_incluidas,
                $plan->revendedores_incluidos,
            ), $filas, "La fila de {$plan->nombre} no coincide con el plan");
        }
    }

    public function test_el_cargo_extra_es_el_del_plan_y_se_acepta_antes(): void
    {
        $this->seed(PlanSuscripcionSeeder::class);

        $precios = PlanSuscripcion::query()->pluck('precio_revendedor_extra')->map(fn ($p) => (float) $p)->unique();
        $this->assertSame([CupoRevendedoresDistribuidora::PRECIO_EXTRA_POR_DEFECTO], $precios->values()->all());

        $this->assertDice(
            'Cada cliente mayorista activo adicional a los incluidos cuesta $10 MXN al mes.',
            'la plataforma avisa el costo y solo lo agrega si la distribuidora acepta el cargo; desde ahí se suma a su mensualidad.',
            'Si después lo desactiva, deja de pagarlo a partir de la siguiente mensualidad.',
            'se conservan sin costo.',
        );
    }

    /** El plan de prueba de cobros no se ofrece a las distribuidoras. */
    public function test_no_menciona_el_plan_de_prueba(): void
    {
        $this->assertStringNotContainsString('prueba 5', mb_strtolower($this->texto()));
    }
}
