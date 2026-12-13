<?php

namespace App\Services\Catalogo;

use App\Models\Temporada;
use App\Services\Auditoria\AuditarCambios;
use App\Support\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReprogramarTemporadaAction
{
    public function __construct(
        private AuditarCambios $auditar
    ) {
    }

    public function ejecutar(
        int $actualId,
        int $siguienteId,
        string $fechaOriginal,
        string $fechaCambio
    ): void {
        abort_unless(Tenant::esAdminGeneral(), 403);

        validator(
            ['fechaCambio' => $fechaCambio],
            ['fechaCambio' => ['required', 'date_format:Y-m-d']]
        )->validate();

        DB::transaction(function () use (
            $actualId,
            $siguienteId,
            $fechaOriginal,
            $fechaCambio
        ) {
            $temporadas = Temporada::query()
                ->whereIn('id', [$actualId, $siguienteId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $actual = $temporadas->get($actualId);
            $siguiente = $temporadas->get($siguienteId);

            if (
                !$actual ||
                !$siguiente ||
                !$actual->esActual() ||
                !$siguiente->esFutura() ||
                $siguiente->fecha_inicio->toDateString() !== $fechaOriginal ||
                $actual->fecha_fin->copy()->addDay()->toDateString() !== $fechaOriginal
            ) {
                throw ValidationException::withMessages([
                    'fechaCambio' => 'Las temporadas han cambiado. Actualiza el formulario.',
                ]);
            }

            $fecha = CarbonImmutable::parse(
                $fechaCambio,
                Temporada::ZONA
            );

            if (
                $fecha->toDateString() <= Temporada::hoy()->toDateString() ||
                $fecha->toDateString() > $siguiente->fecha_fin->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'fechaCambio' => 'Selecciona una fecha futura dentro del periodo permitido.',
                ]);
            }

            $conflicto = Temporada::query()
                ->whereNotIn('id', [$actualId, $siguienteId])
                ->whereDate(
                    'fecha_inicio',
                    '<=',
                    $siguiente->fecha_fin->toDateString()
                )
                ->whereDate(
                    'fecha_fin',
                    '>=',
                    $actual->fecha_inicio->toDateString()
                )
                ->exists();

            if ($conflicto) {
                throw ValidationException::withMessages([
                    'fechaCambio' => 'Existen temporadas con fechas incompatibles.',
                ]);
            }

            if ($fechaCambio === $fechaOriginal) {
                return;
            }

            $actual->fecha_fin = $fecha->subDay()->toDateString();

            $siguiente->fecha_inicio = $fecha->toDateString();

            // Ampliar primero el periodo correspondiente.
            $orden = $fechaCambio > $fechaOriginal
                ? [$actual, $siguiente]
                : [$siguiente, $actual];

            foreach ($orden as $temporada) {
                $this->auditar->guardar(
                    $temporada,
                    'catalogo.temporada_global.reprogramada',
                    'temporada'
                );

                foreach (
                    $temporada->campanas()
                        ->lockForUpdate()
                        ->get() as $campana
                ) {
                    $campana->fecha_inicio = $temporada->fecha_inicio;
                    $campana->fecha_fin = $temporada->fecha_fin;

                    $this->auditar->guardar(
                        $campana,
                        'catalogo.temporada.reprogramada',
                        'campana'
                    );
                }
            }
        }, 3);
    }
}
