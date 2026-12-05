<p>
    @if ($lineasExtra > 0)
        La siguiente factura cobra el plan con el que iniciaste más {{ $lineasExtra }} {{ $lineasExtra === 1 ? 'línea extra activa' : 'líneas extra activas' }} por encima de las incluidas.
    @else
        La siguiente factura cobra el plan con el que iniciaste. Las líneas extra se suman solo mientras estén activas por encima de las incluidas.
    @endif
    Si cambias de plan, el precio final y el conteo de líneas extra se recalculan.
</p>
