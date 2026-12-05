<table cellpadding="6" cellspacing="0" style="border-collapse: collapse; width: 100%; max-width: 560px; font-size: 13px;">
    <thead>
        <tr style="background: #f1f5f9; text-align: left;">
            <th style="border-bottom: 1px solid #e2e8f0;">Pedido</th>
            <th style="border-bottom: 1px solid #e2e8f0;">Fecha</th>
            <th style="border-bottom: 1px solid #e2e8f0; text-align: right;">Total</th>
            <th style="border-bottom: 1px solid #e2e8f0; text-align: right;">Pagado</th>
            <th style="border-bottom: 1px solid #e2e8f0; text-align: right;">Pendiente</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($d['pedidos'] as $p)
            <tr>
                <td style="border-bottom: 1px solid #f1f5f9;">{{ $p['folio'] }}</td>
                <td style="border-bottom: 1px solid #f1f5f9;">{{ $p['fecha'] ?? '—' }}</td>
                <td style="border-bottom: 1px solid #f1f5f9; text-align: right;">${{ number_format($p['total'], 2) }}</td>
                <td style="border-bottom: 1px solid #f1f5f9; text-align: right;">${{ number_format($p['pagado'], 2) }}</td>
                <td style="border-bottom: 1px solid #f1f5f9; text-align: right;"><strong>${{ number_format($p['pendiente'], 2) }}</strong></td>
            </tr>
        @endforeach
    </tbody>
</table>
