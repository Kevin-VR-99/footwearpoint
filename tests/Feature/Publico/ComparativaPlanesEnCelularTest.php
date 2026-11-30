<?php

namespace Tests\Feature\Publico;

use App\Support\PropietarioActual;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TG-413 (K48) — La comparativa de planes en el celular.
 *
 * La tabla ensanchaba el inicio a 620 px en un celular de 375: el menú y
 * «Iniciar sesión» quedaban fuera de la pantalla y, al tocar donde iba el
 * menú, se abría el marketplace (el enlace del logo ocupaba ese lugar).
 * Además, la columna «Qué incluye» no partía sus textos y tapaba casi toda la
 * tabla. Lo que se mide a 375 px se comprobó en el navegador; aquí se cuida
 * que no se pierdan las clases que lo arreglan.
 */
class ComparativaPlanesEnCelularTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
    }

    private function comparativa(): string
    {
        $html = $this->get(route('inicio'))->assertOk()->getContent();
        $inicio = strpos($html, 'data-comparativa-planes');
        $this->assertNotFalse($inicio, 'El inicio debería mostrar la comparativa de planes');

        return substr($html, $inicio, strpos($html, '</table>', $inicio) - $inicio);
    }

    /** w-0 min-w-full: el contenedor no le suma su ancho a la página, solo se desliza. */
    public function test_el_contenedor_se_desliza_sin_ensanchar_la_pagina(): void
    {
        $tabla = $this->comparativa();

        $this->assertMatchesRegularExpression('/class="[^"]*\bw-0 min-w-full overflow-x-auto[^"]*" data-comparativa-desliza/', $tabla);
        $this->assertStringNotContainsString('min-w-[32rem]', $tabla);
    }

    /** La primera columna es angosta y parte sus textos en el celular. */
    public function test_la_columna_que_incluye_es_angosta_y_parte_sus_textos(): void
    {
        $tabla = $this->comparativa();

        preg_match_all('/<th scope="(?:col|row)" class="sticky left-0[^"]*"/', $tabla, $columnaFija);
        $this->assertNotEmpty($columnaFija[0]);

        foreach ($columnaFija[0] as $celda) {
            // !whitespace-normal: la regla general .fp-tabla th { white-space: nowrap } le ganaba.
            $this->assertStringContainsString(' w-32 ', $celda);
            $this->assertStringContainsString('!whitespace-normal', $celda);
            $this->assertStringContainsString('sm:w-auto', $celda);
        }
    }
}
