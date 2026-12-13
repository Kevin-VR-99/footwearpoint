<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Temporadas globales del catálogo.
 *
 * Las fechas almacenadas determinan la vigencia.
 * Si una temporada todavía no existe, se crea con
 * las fechas semestrales predeterminadas.
 */
class Temporada extends Model
{
    public const ZONA = 'America/Mexico_City';

    public const PRIMAVERA_VERANO = 'Primavera-Verano';

    public const OTONO_INVIERNO = 'Otoño-Invierno';

    protected $table = 'temporadas';

    protected $fillable = [
        'nombre',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    public function scopeVigente($consulta)
    {
        $hoy = self::hoy()->toDateString();

        return $consulta
            ->whereDate('temporadas.fecha_inicio', '<=', $hoy)
            ->whereDate('temporadas.fecha_fin', '>=', $hoy);
    }

    public function campanas()
    {
        return $this->hasMany(Campana::class, 'temporada_id');
    }

    public static function hoy(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONA)->startOfDay();
    }

    public static function datosParaFecha(
        CarbonInterface|string $fecha
    ): array {
        $dia = is_string($fecha)
            ? CarbonImmutable::parse($fecha, self::ZONA)
            : CarbonImmutable::instance($fecha);

        $dia = $dia->setTimezone(self::ZONA);

        $anio = (int) $dia->format('Y');

        return (int) $dia->format('n') <= 6
            ? [
                'nombre' => self::PRIMAVERA_VERANO.' '.$anio,
                'fecha_inicio' => "{$anio}-01-01",
                'fecha_fin' => "{$anio}-06-30",
            ]
            : [
                'nombre' => self::OTONO_INVIERNO.' '.$anio,
                'fecha_inicio' => "{$anio}-07-01",
                'fecha_fin' => "{$anio}-12-31",
            ];
    }

    public static function paraFecha(
        CarbonInterface|string $fecha
    ): self {
        $dia = is_string($fecha)
            ? CarbonImmutable::parse($fecha, self::ZONA)
            : CarbonImmutable::instance($fecha);

        $dia = $dia->setTimezone(self::ZONA);

        $buscar = fn () => static::query()
            ->whereDate('fecha_inicio', '<=', $dia->toDateString())
            ->whereDate('fecha_fin', '>=', $dia->toDateString());

        // Priorizar las fechas configuradas.
        $temporada = $buscar()->first();

        if ($temporada) {
            return $temporada;
        }

        // Si no existe, utilizar el calendario predeterminado.
        $datos = self::datosParaFecha($dia);

        // Evitar crear periodos superpuestos.
        $superpuesta = static::query()
            ->whereDate('fecha_inicio', '<=', $datos['fecha_fin'])
            ->whereDate('fecha_fin', '>=', $datos['fecha_inicio'])
            ->exists();

        if ($superpuesta) {
            $temporada = $buscar()->first();

            if ($temporada) {
                return $temporada;
            }

            throw new \LogicException(
                'El calendario de temporadas contiene fechas incompatibles.'
            );
        }

        try {
            $temporada = static::query()->create($datos);
        } catch (QueryException $e) {
            // Otra petición pudo haber creado la temporada.
            $temporada = $buscar()->first();

            if (!$temporada) {
                throw $e;
            }

            return $temporada;
        }

        app(\App\Services\Auditoria\AuditarCambios::class)
            ->creado(
                $temporada,
                'catalogo.temporada_global.creada',
                'temporada'
            );

        return $temporada;
    }

    public static function actual(): self
    {
        return self::paraFecha(self::hoy());
    }

    public static function siguiente(): self
    {
        return self::actual()->posterior();
    }

    public function posterior(): self
    {
        return self::paraFecha(
            CarbonImmutable::parse(
                $this->fecha_fin->toDateString(),
                self::ZONA
            )->addDay()
        );
    }

    public function anterior(): self
    {
        return self::paraFecha(
            CarbonImmutable::parse(
                $this->fecha_inicio->toDateString(),
                self::ZONA
            )->subDay()
        );
    }

    public function esActual(): bool
    {
        $hoy = self::hoy()->toDateString();

        return $this->fecha_inicio->toDateString() <= $hoy
            && $this->fecha_fin->toDateString() >= $hoy;
    }

    public function esFutura(): bool
    {
        return $this->fecha_inicio->toDateString()
            > self::hoy()->toDateString();
    }

    public function vigencia(): string
    {
        return match (true) {
            $this->esActual() => 'actual',
            $this->esFutura() => 'proxima',
            default => 'pasada',
        };
    }

    public function etiquetaVigencia(): string
    {
        return [
            'actual' => 'Actual',
            'proxima' => 'Próxima',
            'pasada' => 'Terminada',
        ][$this->vigencia()];
    }
}
