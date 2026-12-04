<table style="border-collapse: collapse; margin: 12px 0;">
    <tr>
        <td style="padding: 2px 12px 2px 0; color: #6b7280;">Folio</td>
        <td style="padding: 2px 0;"><strong>{{ $c['folio'] }}</strong></td>
    </tr>
    <tr>
        <td style="padding: 2px 12px 2px 0; color: #6b7280;">Fecha</td>
        <td style="padding: 2px 0;">{{ $c['fecha']->format('d/m/Y H:i') }}</td>
    </tr>
    <tr>
        <td style="padding: 2px 12px 2px 0; color: #6b7280;">Total</td>
        <td style="padding: 2px 0;"><strong>${{ number_format($c['total'], 2) }}</strong></td>
    </tr>
</table>

@if ($c['anulada'])
    <p style="color: #b91c1c;"><strong>Esta venta está ANULADA.</strong></p>
@endif
