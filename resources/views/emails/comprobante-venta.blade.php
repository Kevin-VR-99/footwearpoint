{{-- Correo del comprobante de venta directa (E7-02 / TG-115). El comprobante completo va en el PDF adjunto. El texto es la plantilla «comprobante_venta» de /admin/correos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante de venta {{ $c['folio'] }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.5;">
    <p>Hola{{ $c['cliente'] ? ' ' . $c['cliente']['nombre'] : '' }}:</p>

    {{ $cuerpo }}

    <p style="color: #6b7280; font-size: 12px;">Este documento no es un comprobante fiscal (CFDI).</p>
</body>
</html>
