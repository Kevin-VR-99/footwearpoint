<?php

namespace App\Services\Distribuidora;

use App\Models\Distribuidora;
use App\Models\DistribuidoraStaff;
use App\Support\Tenant;

/**
 * TG-195 (G4) — Los datos de una distribuidora para revisarla antes de
 * aprobarla o rechazarla (E2-01: "Puedo revisar los datos de una
 * distribuidora antes de aprobarla").
 *
 * La usan el panel "Ver datos" del admin general y
 * GET /api/admin/distribuidoras/{id}, para que los dos muestren lo mismo.
 */
class DatosSolicitudDistribuidoraAction
{
    public function ejecutar(Distribuidora $distribuidora): array
    {
        // Mismo criterio que AprobarDistribuidoraAction: el staff se consulta
        // dentro del contexto de esa distribuidora.
        $administradores = Tenant::forzar($distribuidora->id, fn () => DistribuidoraStaff::with('usuario')
            ->where('distribuidora_id', $distribuidora->id)
            ->where('tipo', 'administrador')
            ->orderBy('id')
            ->get());

        return [
            'id'                  => $distribuidora->id,
            'nombre_comercial'    => $distribuidora->nombre_comercial,
            'logotipo_url'        => $distribuidora->logotipo_url,
            'razon_social'        => $distribuidora->razon_social,
            'rfc'                 => $distribuidora->rfc,
            'slug'                => $distribuidora->slug,
            'subdominio'          => $distribuidora->subdominio,
            'descripcion_publica' => $distribuidora->descripcion_publica,
            'direccion_publica'   => $distribuidora->direccion_publica,
            'telefono_publico'    => $distribuidora->telefono_publico,
            'email_publico'       => $distribuidora->email_publico,
            'horario_publico'     => $distribuidora->horario_publico,
            'marketplace_visible' => (bool) $distribuidora->marketplace_visible,
            'estado'              => $distribuidora->estado,
            // TG-220: qué plan pidió, para revisarlo antes de aprobar.
            'plan_solicitado'     => $distribuidora->planSolicitado?->nombre,
            'fecha_solicitud'     => $distribuidora->fecha_solicitud?->toIso8601String(),
            'fecha_aprobacion'    => $distribuidora->fecha_aprobacion?->toIso8601String(),
            'motivo_rechazo'      => $distribuidora->motivo_rechazo,
            // Términos 1.7: con baja registrada, el día en que se borra sola.
            'baja_solicitada_at'  => $distribuidora->baja_solicitada_at?->toDateString(),
            'fecha_borrado'       => $distribuidora->baja_solicitada_at
                ? DepurarDistribuidoras::fechaBorradoPorBaja($distribuidora)->toDateString()
                : null,
            'administradores'     => $administradores->map(fn (DistribuidoraStaff $staff) => [
                'nombre' => $staff->usuario?->nombre,
                'email'  => $staff->usuario?->email,
                'estado' => $staff->estado,
                // TG-220 (A11): si no confirmó su correo, el admin general
                // tiene que verlo antes de aprobar. No lo bloquea.
                'correo_confirmado' => $staff->usuario?->hasVerifiedEmail() ?? false,
            ])->values()->all(),
            // Las distribuidoras ya no llevan etiquetas del directorio.
            // La clave queda vacía para no romper a quien todavía la lee.
            'categorias_directorio' => [],
        ];
    }
}
