@if (! empty($planes))
    @php($mxn = fn ($n) => '$' . number_format((float) $n, 2) . ' MXN')
    <p style="margin-bottom: 6px;"><strong>Precios de los planes</strong></p>
    <table cellpadding="0" cellspacing="0" style="border-collapse: collapse; width: 100%; max-width: 560px; font-size: 13px;">
        <tr style="background-color: #f3f4f6;">
            <th align="left" style="padding: 6px 8px; border: 1px solid #e5e7eb;">Plan</th>
            <th align="right" style="padding: 6px 8px; border: 1px solid #e5e7eb;">Precio mensual</th>
            <th align="right" style="padding: 6px 8px; border: 1px solid #e5e7eb;">Líneas incluidas</th>
            <th align="right" style="padding: 6px 8px; border: 1px solid #e5e7eb;">Línea extra al mes</th>
        </tr>
        @foreach ($planes as $plan)
            <tr style="{{ $plan['destacado'] ? 'background-color: #ecfdf5; font-weight: bold;' : '' }}">
                <td style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $plan['nombre'] }}@if ($plan['destacado']) (tu plan)@endif</td>
                <td align="right" style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $mxn($plan['precio_base_mensual']) }}</td>
                <td align="right" style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $plan['lineas_incluidas'] }}</td>
                <td align="right" style="padding: 6px 8px; border: 1px solid #e5e7eb;">{{ $mxn($plan['precio_linea_extra']) }}</td>
            </tr>
        @endforeach
    </table>
    <p style="color: #4b5563;">Si tienes más líneas activas de las que incluye tu plan, cada línea extra se cobra aparte al precio indicado.
        Después de tu primer pago podrás ver tu suscripción y sus opciones en Configuración &gt; Suscripción.</p>
@endif
