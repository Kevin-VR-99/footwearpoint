<?php

namespace Tests\Feature\Catalogo;

use App\Models\Usuario;
use App\Support\PropietarioActual;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuCatalogoActivoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Tenant::olvidarCache();
        PropietarioActual::olvidarCache();
        $this->actingAs(Usuario::where('email', 'admin@calzadosramirez.test')->firstOrFail());
        Tenant::olvidarCache();
    }

    public function test_en_precios_y_publicacion_solo_ese_enlace_queda_activo(): void
    {
        $this->assertSoloElEnlaceDeCatalogoActivo(
            $this->get(route('catalogo.precios'))->assertOk()->getContent(),
            'Precios y publicación'
        );
    }

    public function test_en_temporadas_y_productos_solo_ese_enlace_queda_activo(): void
    {
        $this->assertSoloElEnlaceDeCatalogoActivo(
            $this->get(route('distribuidora.catalogo'))->assertOk()->getContent(),
            'Temporadas y productos'
        );
    }

    private function assertSoloElEnlaceDeCatalogoActivo(string $html, string $activo): void
    {
        foreach (['Temporadas y productos', 'Mis líneas', 'Precios y publicación'] as $etiqueta) {
            $this->assertSame(
                1,
                preg_match('/<a\s[^>]*>\s*'.preg_quote($etiqueta, '/').'\s*<\/a>/u', $html, $encontrado),
                "No apareció el enlace «{$etiqueta}» en el menú."
            );

            $enlace = $encontrado[0];
            $estaActivo = str_contains($enlace, 'bg-white/15')
                && str_contains($enlace, 'aria-current="page"');

            if ($etiqueta === $activo) {
                $this->assertTrue($estaActivo, "«{$etiqueta}» debía quedar marcado como la página actual.");
            } else {
                $this->assertFalse($estaActivo, "«{$etiqueta}» no debía quedar marcado como activo.");
            }
        }
    }
}
