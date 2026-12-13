<?php

namespace App\Services\Catalogo;

use App\Models\Campana;
use App\Models\Temporada;
use App\Services\Auditoria\AuditarCambios;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CampanaDeTemporada
{
    public function __construct(
        private AuditarCambios $auditar
    ) {
    }

    /** @return Collection<int, Temporada> */
    public function elegibles(): Collection
    {
        $actual = Temporada::actual();

        return collect([
            $actual,
            $actual->posterior(),
        ]);
    }

    public function elegibleOActual(?int $temporadaId): Temporada
    {
        return $this->elegibles()
            ->firstWhere('id', $temporadaId)
            ?? Temporada::actual();
    }

    public function esElegible(?int $temporadaId): bool
    {
        return $temporadaId !== null
            && $this->elegibles()->contains('id', $temporadaId);
    }

    public function paraLinea(
        int $lineaId,
        Temporada $temporada
    ): Campana {
        return DB::transaction(function () use (
            $lineaId,
            $temporada
        ) {
            $temporada = Temporada::query()
                ->lockForUpdate()
                ->findOrFail($temporada->id);

            $existente = Campana::query()
                ->where('linea_id', $lineaId)
                ->where('temporada_id', $temporada->id)
                ->first();

            if ($existente) {
                return $existente;
            }

            $campana = Campana::create([
                'linea_id' => $lineaId,
                'temporada_id' => $temporada->id,
                'nombre' => $temporada->nombre,
                'fecha_inicio' => $temporada->fecha_inicio,
                'fecha_fin' => $temporada->fecha_fin,
                'estado' => 'borrador',
            ]);

            $this->auditar->creado(
                $campana,
                'catalogo.temporada.creada_automaticamente',
                'campana'
            );

            return $campana;
        }, 3);
    }
}
