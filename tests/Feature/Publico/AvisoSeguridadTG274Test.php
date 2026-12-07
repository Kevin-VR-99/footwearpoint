<?php

namespace Tests\Feature\Publico;

use App\Services\Auth\LimiteIntentosLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TG-274 — El punto 10 del aviso describe el limite de intentos de sesion con
 * numeros concretos. Esta prueba ata esos numeros a LimiteIntentosLogin: si
 * alguien cambia la escalada, el aviso se queda mintiendo, y la prueba pide
 * corregirlo (y subir la version del documento). Es la misma idea con la que
 * TerminosTG412Test ata la tabla de planes al seeder.
 */
class AvisoSeguridadTG274Test extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** El texto como lo lee la persona: sin etiquetas y con espacios simples. */
    private function texto(): string
    {
        $html = $this->get(route('aviso-privacidad'))->assertOk()->getContent();
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }

    public function test_la_escalada_del_codigo_es_la_que_describe_el_aviso(): void
    {
        $this->assertSame(5, LimiteIntentosLogin::INTENTOS_MAXIMOS);
        $this->assertSame(
            [5 * 60, 30 * 60, 12 * 3600, 24 * 3600, 7 * 24 * 3600, 30 * 24 * 3600],
            LimiteIntentosLogin::ESCALADA
        );
        $this->assertSame(90 * 24 * 3600, LimiteIntentosLogin::SEGUNDOS_DE_MEMORIA);

        $texto = $this->texto();

        $frases = [
            'cinco intentos fallidos de inicio de sesión por cuenta y origen de conexión',
            'bloqueado cinco minutos',
            'cinco minutos, treinta minutos, doce horas, un día, siete días y treinta días',
            'noventa días sin bloqueos nuevos',
            'No existe bloqueo permanente',
            'se envía un correo a la cuenta afectada',
        ];

        foreach ($frases as $frase) {
            $this->assertStringContainsString($frase, $texto, "El aviso debería decir «{$frase}»");
        }
    }

    /**
     * La memoria de la racha tiene que durar mas que el bloqueo mas largo: si
     * durara lo mismo, al cumplirlo la racha ya habria caducado y el intento
     * siguiente volveria a castigarse con los cinco minutos del principio.
     */
    public function test_la_memoria_dura_mas_que_el_bloqueo_mas_largo(): void
    {
        $this->assertGreaterThan(
            max(LimiteIntentosLogin::ESCALADA),
            LimiteIntentosLogin::SEGUNDOS_DE_MEMORIA
        );
    }
}
