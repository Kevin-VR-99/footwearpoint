{{-- Aviso de cobro de la mensualidad o de una línea extra. Sin datos de tarjeta. El texto es la plantilla «pago_*» de /admin/correos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>FootwearPoint</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.5;">
    <p>Hola{{ $nombreDestinatario ? ' ' . $nombreDestinatario : '' }}:</p>

    {{ $cuerpo }}

    <p style="color: #6b7280; font-size: 12px;">Este es un aviso automático de FootwearPoint. No guardamos los datos de tu tarjeta.</p>
</body>
</html>
