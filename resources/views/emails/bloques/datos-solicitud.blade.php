<p>
    <strong>{{ $nombreDistribuidora }}</strong><br>
    Administrador: {{ $nombreAdministrador }} ({{ $emailAdministrador }})
    @if ($planSolicitado)
        <br>Plan que pidió: {{ $planSolicitado }}
    @endif
</p>
