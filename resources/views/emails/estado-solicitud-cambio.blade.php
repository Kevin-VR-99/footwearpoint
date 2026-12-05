{{-- Aviso de un paso de la solicitud de cambio. El texto es la plantilla «estado_solicitud_cambio» de /admin/correos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>FootwearPoint</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.5;">
    <p>Hola{{ $nombre ? ' ' . $nombre : '' }}:</p>

    {{ $cuerpo }}
</body>
</html>
