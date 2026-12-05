{{-- Aviso al buzón de FootwearPoint de una solicitud de alta nueva (TG-220 / E2-08). El texto es la plantilla «alta_nueva» de /admin/correos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>FootwearPoint</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.5;">
    <p>Hola{{ $nombreDestinatario ? ' ' . $nombreDestinatario : '' }}:</p>

    {{ $cuerpo }}

    <p style="color:#6b7280; font-size:12px;">FootwearPoint</p>
</body>
</html>
