<?php

namespace App\Services\Correo;

use App\Models\AjustePlataforma;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * Asunto y texto de los correos del sistema.
 *
 * El original vive en config/correos.php; lo que el admin general cambia se
 * guarda en ajustes_plataforma («correo.<clave>.asunto» y «.cuerpo»). Las
 * reglas del texto ({variable}, {bloque}, **negritas**) están explicadas en
 * ese archivo de configuración.
 */
class PlantillasCorreo
{
    public const MAX_ASUNTO = 200;

    public const MAX_CUERPO = 5000;

    /** @return array<string, array> */
    public function catalogo(): array
    {
        return config('correos.plantillas');
    }

    public function definicion(string $clave): array
    {
        return $this->catalogo()[$clave] ?? throw new InvalidArgumentException("Correo desconocido: {$clave}");
    }

    /** @return array{asunto: string, cuerpo: string, editado: bool} */
    public function texto(string $clave): array
    {
        $original = $this->definicion($clave);
        $asunto = AjustePlataforma::valor("correo.{$clave}.asunto");
        $cuerpo = AjustePlataforma::valor("correo.{$clave}.cuerpo");

        return [
            'asunto' => $asunto ?? $original['asunto'],
            'cuerpo' => $cuerpo ?? $original['cuerpo'],
            'editado' => $asunto !== null || $cuerpo !== null,
        ];
    }

    public function asunto(string $clave, array $variables): string
    {
        return self::asuntoCon($this->texto($clave)['asunto'], $variables);
    }

    /** @param array<string, mixed> $bloques HTML que arma el sistema (vistas o HtmlString) */
    public function cuerpo(string $clave, array $variables, array $bloques = []): HtmlString
    {
        return self::cuerpoCon($this->texto($clave)['cuerpo'], $variables, $bloques);
    }

    public static function asuntoCon(string $plantilla, array $variables): string
    {
        $asunto = preg_replace_callback('/\{(\w+)\}/', fn ($m) => array_key_exists($m[1], $variables)
            ? (string) $variables[$m[1]]
            : $m[0], $plantilla);

        return trim(preg_replace('/\s+/u', ' ', $asunto));
    }

    public static function cuerpoCon(string $plantilla, array $variables, array $bloques = []): HtmlString
    {
        $html = '';

        foreach (self::parrafos($plantilla) as $parrafo) {
            if (preg_match('/^\{(\w+)\}$/', $parrafo, $m) && array_key_exists($m[1], $bloques)) {
                $html .= trim((string) $bloques[$m[1]]);

                continue;
            }

            // Un dato que no aplica (null) se lleva su párrafo: así no queda «hasta el ».
            preg_match_all('/\{(\w+)\}/', $parrafo, $usadas);
            foreach ($usadas[1] as $nombre) {
                if (array_key_exists($nombre, $variables) && $variables[$nombre] === null) {
                    continue 2;
                }
            }

            // Primero se escapa la plantilla y luego cada dato: ni el texto ni los datos meten HTML.
            $linea = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', e($parrafo));
            $linea = preg_replace_callback('/\{(\w+)\}/', fn ($m) => array_key_exists($m[1], $variables)
                ? e((string) $variables[$m[1]])
                : $m[0], $linea);

            $html .= '<p>'.nl2br($linea, false).'</p>';
        }

        return new HtmlString($html);
    }

    /**
     * Problemas del texto antes de guardarlo, por campo. Vacío si está bien.
     *
     * @return array<string, string>
     */
    public function errores(string $clave, string $asunto, string $cuerpo): array
    {
        $definicion = $this->definicion($clave);
        $variables = array_keys($definicion['variables'] ?? []);
        $bloques = array_keys($definicion['bloques'] ?? []);
        $errores = [];

        $asunto = trim($asunto);
        $cuerpo = trim($cuerpo);

        if ($asunto === '') {
            $errores['asunto'] = 'Escribe el asunto.';
        } elseif (mb_strlen($asunto) > self::MAX_ASUNTO) {
            $errores['asunto'] = 'El asunto no puede tener más de '.self::MAX_ASUNTO.' caracteres.';
        } elseif (preg_match('/[\r\n]/', $asunto)) {
            $errores['asunto'] = 'El asunto va en un solo renglón.';
        } elseif ($desconocidas = array_diff(self::marcadores($asunto), $variables)) {
            $errores['asunto'] = 'Este correo no tiene el dato {'.reset($desconocidas).'}.';
        }

        if ($cuerpo === '') {
            $errores['cuerpo'] = 'Escribe el texto del correo.';
        } elseif (mb_strlen($cuerpo) > self::MAX_CUERPO) {
            $errores['cuerpo'] = 'El texto no puede tener más de '.self::MAX_CUERPO.' caracteres.';
        } elseif (preg_match('/<\s*\/?\s*[a-z!]/i', $cuerpo)) {
            $errores['cuerpo'] = 'No se acepta HTML. Para negritas usa **texto**.';
        } elseif ($desconocidas = array_diff(self::marcadores($cuerpo), $variables, $bloques)) {
            $errores['cuerpo'] = 'Este correo no tiene el dato {'.reset($desconocidas).'}.';
        } else {
            $sueltos = array_count_values(self::parrafos($cuerpo));

            foreach ($bloques as $bloque) {
                $veces = substr_count($cuerpo, '{'.$bloque.'}');

                if ($veces !== 1 || ($sueltos['{'.$bloque.'}'] ?? 0) !== 1) {
                    $errores['cuerpo'] = 'Deja {'.$bloque.'} una sola vez y en su propio párrafo (con una línea en blanco antes y después): ahí va '.mb_strtolower($definicion['bloques'][$bloque]).'.';

                    break;
                }
            }
        }

        return $errores;
    }

    public function guardar(string $clave, string $asunto, string $cuerpo): void
    {
        $this->definicion($clave);
        AjustePlataforma::guardar("correo.{$clave}.asunto", trim($asunto));
        AjustePlataforma::guardar("correo.{$clave}.cuerpo", self::normalizar($cuerpo));
    }

    public function restaurar(string $clave): void
    {
        $this->definicion($clave);
        AjustePlataforma::olvidar("correo.{$clave}.asunto", "correo.{$clave}.cuerpo");
    }

    /** Lo que se muestra en la vista previa: los datos de ejemplo y cada bloque como un recuadro. */
    public function vistaPrevia(string $clave, string $asunto, string $cuerpo): array
    {
        $definicion = $this->definicion($clave);
        $ejemplos = array_map(fn ($v) => $v[1], $definicion['variables'] ?? []);
        $bloques = array_map(
            fn ($descripcion) => new HtmlString('<p style="border:1px dashed #94a3b8; border-radius:6px; padding:8px 12px; color:#475569; background:#f8fafc; font-size:13px;">'.e($descripcion).'</p>'),
            $definicion['bloques'] ?? []
        );

        return [
            'asunto' => self::asuntoCon($asunto, $ejemplos),
            'cuerpo' => self::cuerpoCon(self::normalizar($cuerpo), $ejemplos, $bloques),
        ];
    }

    /** @return list<string> */
    private static function parrafos(string $texto): array
    {
        $partes = preg_split('/\n[ \t]*\n/', self::normalizar($texto));

        return array_values(array_filter(array_map('trim', $partes), fn ($p) => $p !== ''));
    }

    /** @return list<string> */
    private static function marcadores(string $texto): array
    {
        preg_match_all('/\{(\w+)\}/', $texto, $m);

        return array_values(array_unique($m[1]));
    }

    private static function normalizar(string $texto): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $texto));
    }
}
