{{-- Enlace para restablecer la contraseña (TG-188 / A6). Sin datos técnicos. El texto es la plantilla «restablecer_password» de /admin/correos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>FootwearPoint</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.5;">
    <p>Hola{{ $nombre ? ' ' . $nombre : '' }}:</p>

    {{ $cuerpo }}

    <p style="color: #6b7280; font-size: 12px;">Si el botón no funciona, copia y pega esta dirección en tu
        navegador:<br>{{ $urlEnlace }}</p>

    <p style="color: #6b7280; font-size: 12px;">Este es un aviso automático de FootwearPoint.</p>
</body>
</html>
