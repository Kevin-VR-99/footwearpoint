<?php

namespace App\Console\Commands;

use App\Services\Distribuidora\DepurarDistribuidoras;
use Illuminate\Console\Command;

/**
 * Borra la información de las distribuidoras con baja de hace 60 días o con
 * 12 meses sin pagar, y manda los avisos previos. Lo corre el cron de
 * Railway footwearpoint-depurar-distribuidoras (docs/railway-produccion.md).
 */
class DepurarDistribuidorasCommand extends Command
{
    protected $signature = 'distribuidoras:depurar
        {--dry-run : Solo cuenta qué borraría o avisaría, sin cambiar nada}';

    protected $description = 'Borra distribuidoras con baja vencida o 12 meses sin pagar, con aviso previo';

    public function handle(DepurarDistribuidoras $accion): int
    {
        $simular = (bool) $this->option('dry-run');
        $resultado = $accion->ejecutar($simular);

        $this->info(sprintf(
            '%s. Revisadas: %d. Borradas: %d. Avisos nuevos: %d.',
            $simular ? 'Simulación' : 'Listo',
            $resultado['revisadas'],
            $resultado['borradas'],
            $resultado['avisos'],
        ));

        return self::SUCCESS;
    }
}
