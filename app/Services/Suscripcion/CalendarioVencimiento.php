<?php

namespace App\Services\Suscripcion;

use App\Models\AjustePlataforma;
use App\Models\Suscripcion;
use Illuminate\Support\Carbon;

/**
 * Días de la mensualidad en fecha de calendario (America/Mexico_City).
 *
 * fecha_fin es el último día pagado (día D). Los días siguientes son la
 * gracia (5 si el admin general no los cambia en /admin/correos). Al día
 * siguiente de la gracia ya se puede suspender.
 */
class CalendarioVencimiento
{
    /** Valores originales; el admin general los puede cambiar en /admin/correos. */
    public const DIAS_GRACIA = 5;

    public const PRIMER_AVISO = 3;

    public const SEGUNDO_AVISO = 1;

    public const AJUSTES = [
        'primer_aviso' => 'suscripcion.dias_primer_aviso',
        'segundo_aviso' => 'suscripcion.dias_segundo_aviso',
        'dias_gracia' => 'suscripcion.dias_gracia',
    ];

    /** Días de gracia después del vencimiento, antes de poder suspender. */
    public static function diasGracia(): int
    {
        return (int) AjustePlataforma::valor(self::AJUSTES['dias_gracia'], (string) self::DIAS_GRACIA);
    }

    /** Días antes del vencimiento del primer y del segundo aviso por correo. */
    public static function diasPrimerAviso(): int
    {
        return (int) AjustePlataforma::valor(self::AJUSTES['primer_aviso'], (string) self::PRIMER_AVISO);
    }

    public static function diasSegundoAviso(): int
    {
        return (int) AjustePlataforma::valor(self::AJUSTES['segundo_aviso'], (string) self::SEGUNDO_AVISO);
    }

    /** Suscripción activa o vencida más reciente, la que el comando revisa. */
    public static function suscripcionDe(int $distribuidoraId): ?Suscripcion
    {
        return Suscripcion::withoutGlobalScopes()
            ->where('distribuidora_id', $distribuidoraId)
            ->whereIn('estado', ['activa', 'vencida'])
            ->whereNotNull('fecha_fin')
            ->latest('id')
            ->first();
    }

    /**
     * Días de calendario desde fecha_fin hasta hoy. Negativo si todavía
     * no vence, 0 el día del vencimiento, positivo después.
     */
    public static function diasDesde(?Carbon $fin, ?Carbon $hoy = null): int
    {
        if ($fin === null) {
            return 0;
        }

        $hoy = ($hoy ?? today())->copy()->startOfDay();

        return (int) $fin->copy()->startOfDay()->diffInDays($hoy, false);
    }

    public static function enGracia(int $dias): bool
    {
        return $dias >= 1 && $dias <= self::diasGracia();
    }

    /** Días que faltan para la suspensión, contando el día de hoy. */
    public static function diasAntesDeSuspender(int $dias): int
    {
        return max(0, self::diasGracia() + 1 - $dias);
    }
}
