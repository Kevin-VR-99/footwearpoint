<?php

namespace App\Services\Distribuidora;

use App\Exceptions\OperacionInvalidaException;
use App\Models\Distribuidora;
use App\Services\Auditoria\RegistrarAuditoriaAction;
use Illuminate\Support\Facades\DB;

/**
 * Registra la baja que la distribuidora pidió por correo (términos, punto 4).
 *
 * La cuenta queda suspendida desde hoy y su información se borra sola a los
 * 60 días (distribuidoras:depurar). Reactivarla cancela la baja.
 */
class RegistrarBajaDistribuidoraAction
{
    public function __construct(private readonly RegistrarAuditoriaAction $auditoria)
    {
    }

    /** @throws OperacionInvalidaException (422) */
    public function ejecutar(Distribuidora $distribuidora): Distribuidora
    {
        $actual = DB::transaction(function () use ($distribuidora) {
            $actual = Distribuidora::query()->lockForUpdate()->findOrFail($distribuidora->id);

            if ($actual->baja_solicitada_at !== null) {
                throw new OperacionInvalidaException('La baja de esta distribuidora ya está registrada.', 422);
            }

            if (! in_array($actual->estado, ['activa', 'suspendida'], true)) {
                throw new OperacionInvalidaException('Solo se registra la baja de distribuidoras activas o suspendidas.', 422);
            }

            $previos = ['estado' => $actual->estado, 'motivo_suspension' => $actual->motivo_suspension, 'baja_solicitada_at' => null];

            $actual->update([
                'estado' => 'suspendida',
                'motivo_suspension' => Distribuidora::MOTIVO_BAJA,
                'baja_solicitada_at' => today(),
            ]);

            $this->auditoria->ejecutar('distribuidora.baja_registrada', 'distribuidora', (int) $actual->id, $previos, [
                'estado' => 'suspendida',
                'motivo_suspension' => Distribuidora::MOTIVO_BAJA,
                'baja_solicitada_at' => today()->toDateString(),
            ]);

            return $actual;
        });

        // Ya guardado: si el correo falla, la baja se queda.
        DepurarDistribuidoras::avisar($actual, 'baja_registrada', [
            'fecha_borrado' => DepurarDistribuidoras::fechaBorradoPorBaja($actual)->format('d/m/Y'),
        ]);

        return $actual;
    }
}
