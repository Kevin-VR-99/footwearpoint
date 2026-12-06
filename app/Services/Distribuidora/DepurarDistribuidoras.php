<?php

namespace App\Services\Distribuidora;

use App\Mail\AvisoBorradoDistribuidoraMail;
use App\Models\Distribuidora;
use App\Services\Suscripcion\CalendarioVencimiento;
use App\Services\Suscripcion\VencerSuscripciones;
use App\Support\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Borra sola la información de una distribuidora (términos, punto 8):
 *   - 60 días después de registrar su baja, con aviso 7 días antes;
 *   - 12 meses después de su último día pagado, con aviso 30 y 7 días antes.
 * Al borrarla avisa a sus administradores. Corrido dos veces el mismo día no
 * repite avisos (tabla avisos_borrado).
 */
class DepurarDistribuidoras
{
    public const DIAS_TRAS_BAJA = 60;

    public const MESES_SIN_PAGO = 12;

    public function __construct(private readonly EliminarDistribuidoraAction $eliminar)
    {
    }

    public static function fechaBorradoPorBaja(Distribuidora $distribuidora): Carbon
    {
        return $distribuidora->baja_solicitada_at->copy()->addDays(self::DIAS_TRAS_BAJA);
    }

    /** @return array{revisadas: int, borradas: int, avisos: int} */
    public function ejecutar(bool $simular = false): array
    {
        $resultado = ['revisadas' => 0, 'borradas' => 0, 'avisos' => 0];

        $distribuidoras = Distribuidora::query()->whereIn('estado', ['activa', 'suspendida'])->orderBy('id')->get();

        foreach ($distribuidoras as $distribuidora) {
            $resultado['revisadas']++;

            try {
                $hecho = $this->una($distribuidora, $simular);
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            if ($hecho !== null) {
                $resultado[$hecho]++;
            }
        }

        return $resultado;
    }

    /** @return 'borradas'|'avisos'|null */
    private function una(Distribuidora $distribuidora, bool $simular): ?string
    {
        if ($distribuidora->baja_solicitada_at !== null) {
            $fecha = self::fechaBorradoPorBaja($distribuidora);
            $motivo = 'porque se cumplieron '.self::DIAS_TRAS_BAJA.' días desde que se registró su baja';
            $avisos = [7 => ['baja_7', 'borrado_proximo_baja']];
            $variables = [];
        } else {
            // shortcut: sin ningún mes pagado (nunca pagó) no se borra sola; se borra a mano con su baja.
            $suscripcion = CalendarioVencimiento::suscripcionDe((int) $distribuidora->id);

            if ($suscripcion === null) {
                return null;
            }

            $fecha = $suscripcion->fecha_fin->copy()->addMonthsNoOverflow(self::MESES_SIN_PAGO);
            $motivo = 'porque la mensualidad no se pagó durante '.self::MESES_SIN_PAGO.' meses';
            $avisos = [7 => ['inactiva_7', 'borrado_proximo_inactividad'], 30 => ['inactiva_30', 'borrado_proximo_inactividad']];
            $variables = ['fecha_vencimiento' => $suscripcion->fecha_fin->format('d/m/Y')];
        }

        $quedan = (int) today()->diffInDays($fecha, false);

        if ($quedan <= 0) {
            if (! $simular) {
                // Los destinatarios se leen antes: después de borrar ya no existen.
                $destinatarios = self::destinatarios($distribuidora);
                $this->eliminar->ejecutar($distribuidora, $distribuidora->baja_solicitada_at !== null ? 'baja' : 'sin_pago');
                self::enviar($destinatarios, $distribuidora->nombre_comercial, 'distribuidora_borrada', ['motivo_borrado' => $motivo]);
            }

            return 'borradas';
        }

        // El aviso más cercano que ya toca: con 5 días restantes, el de 7.
        foreach ($avisos as $dias => [$tipo, $clave]) {
            if ($quedan > $dias) {
                continue;
            }

            if ($simular) {
                return 'avisos';
            }

            $nuevo = DB::table('avisos_borrado')->insertOrIgnore([
                'distribuidora_id' => $distribuidora->id,
                'tipo' => $tipo,
                'fecha_borrado' => $fecha->toDateString(),
                'created_at' => now(),
            ]);

            if ($nuevo === 0) {
                return null;
            }

            self::avisar($distribuidora, $clave, $variables + ['fecha_borrado' => $fecha->format('d/m/Y')]);

            return 'avisos';
        }

        return null;
    }

    /** @param  array<string, ?string>  $variables */
    public static function avisar(Distribuidora $distribuidora, string $clave, array $variables): bool
    {
        return self::enviar(self::destinatarios($distribuidora), $distribuidora->nombre_comercial, $clave, $variables);
    }

    /** @return array<string, ?string> */
    private static function destinatarios(Distribuidora $distribuidora): array
    {
        return Tenant::forzar((int) $distribuidora->id, fn () => VencerSuscripciones::destinatarios($distribuidora));
    }

    /**
     * Un correo por persona. Uno que falla se reporta y no detiene nada.
     *
     * @param  array<string, ?string>  $destinatarios
     */
    private static function enviar(array $destinatarios, string $nombre, string $clave, array $variables): bool
    {
        $enviado = $destinatarios !== [];

        foreach ($destinatarios as $correo => $persona) {
            try {
                Mail::to($correo)->send(new AvisoBorradoDistribuidoraMail($clave, ['distribuidora' => $nombre] + $variables, $persona));
            } catch (Throwable $e) {
                report($e);
                $enviado = false;
            }
        }

        return $enviado;
    }
}
