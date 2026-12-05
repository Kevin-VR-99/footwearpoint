<p style="margin: 0;">
    <strong>{{ $d['distribuidora']['nombre'] }}</strong><br>
    @if (filled($d['distribuidora']['telefono'])) Teléfono: {{ $d['distribuidora']['telefono'] }}<br> @endif
    @if (filled($d['distribuidora']['email'])) Correo: {{ $d['distribuidora']['email'] }}<br> @endif
    @if (filled($d['distribuidora']['direccion'])) {{ $d['distribuidora']['direccion'] }} @endif
</p>
