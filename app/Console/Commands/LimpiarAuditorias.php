<?php

namespace App\Console\Commands;

use App\Models\Auditoria;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * php artisan auditorias:limpiar — TG-274.
 *
 * Borra las filas de auditoría de más de 12 meses. Hasta ahora no las borraba
 * nadie: la dirección IP de cada acción se guardaba para siempre y el aviso de
 * privacidad no le ponía plazo. Los 12 meses son los que declara el punto 4 del
 * aviso, y AvisoPrivacidadTG322Test amarra los dos números.
 *
 * DEJA DOS COSAS EN PIE. El registro de pagos de una distribuidora ya borrada,
 * que vive dentro de una fila de auditoría (ver ACCION_QUE_NO_SE_BORRA) y se
 * conserva por obligación fiscal. Y la tabla aceptaciones_legales, que no toca:
 * esa IP es la prueba de que una persona aceptó una versión concreta, y
 * borrarla deja a FootwearPoint sin con qué demostrarlo.
 *
 * SE PUEDE REPETIR. Correrlo dos veces el mismo día borra lo mismo la primera
 * vez y nada la segunda, que es lo que hace falta en un cron que se reintenta.
 *
 * SI FALLA, AVISA (log y correo). Un fallo en silencio significa guardar las IP
 * más tiempo del que dice el aviso, y nadie se entera.
 */
class LimpiarAuditorias extends Command
{
    /** Los mismos que dice el punto 4 del aviso de privacidad. */
    public const MESES_DE_CONSERVACION = 12;

    /**
     * La unica fila de auditoria que NO se borra con el plazo general.
     *
     * EliminarDistribuidoraAction guarda dentro de ella, en
     * datos_nuevos.pagos_mensualidad, el registro de los pagos de la
     * mensualidad de una distribuidora ya borrada. Es el unico sitio donde
     * queda, se conserva por obligacion fiscal, y el punto 4 del aviso promete
     * conservarlo: borrarlo a los 12 meses incumpliria las dos cosas.
     */
    public const ACCION_QUE_NO_SE_BORRA = 'distribuidora.borrada_definitivamente';

    /** Por tandas para no pedirle a la base un DELETE enorme de un golpe. */
    private const TANDA = 1000;

    protected $signature = 'auditorias:limpiar';

    protected $description = 'Borra los registros de auditoría de más de 12 meses';

    public function handle(): int
    {
        $corte = now()->subMonths(self::MESES_DE_CONSERVACION);

        try {
            $borradas = 0;

            do {
                // Sin el filtro por distribuidora: la purga es de toda la
                // plataforma, y no puede depender de quien tenga sesion.
                $tanda = Auditoria::withoutGlobalScopes()
                    ->where('created_at', '<', $corte)
                    ->where('accion', '!=', self::ACCION_QUE_NO_SE_BORRA)
                    ->limit(self::TANDA)
                    ->delete();

                $borradas += $tanda;
            } while ($tanda > 0);
        } catch (Throwable $e) {
            // Sin el mensaje crudo: podría traer datos de la base.
            Log::error('Falló la limpieza de auditorías.', ['error' => class_basename($e)]);
            $this->avisarPorCorreo($e);
            $this->error('La limpieza falló ('.class_basename($e).'). Revisa el log.');

            return self::FAILURE;
        }

        $this->info("Registros de auditoría borrados: {$borradas}.");

        return self::SUCCESS;
    }

    /**
     * El aviso de que falló.
     *
     * Dentro de su propio try: si el correo tampoco sale, eso no puede
     * convertir un fallo en una excepción sin manejar que esconda el original.
     */
    private function avisarPorCorreo(Throwable $e): void
    {
        $para = config('footwearpoint.redes.correo');

        if (! $para) {
            return;
        }

        try {
            Mail::raw(
                "La limpieza diaria de los registros de auditoría falló.\n\n"
                .'Error: '.class_basename($e)."\n"
                .'Fecha: '.now('America/Mexico_City')->format('d/m/Y H:i')." (CDMX)\n\n"
                .'Mientras no corra, las direcciones IP se conservan más de los '
                .self::MESES_DE_CONSERVACION.' meses que declara el aviso de privacidad. '
                .'Revisa el log del servicio en Railway.',
                fn ($m) => $m->to($para)->subject('FootwearPoint: falló la limpieza de auditorías')
            );
        } catch (Throwable $correo) {
            Log::error('Tampoco se pudo avisar por correo de la limpieza fallida.', [
                'error' => class_basename($correo),
            ]);
        }
    }
}
