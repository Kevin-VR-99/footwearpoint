{{-- El texto es la plantilla «recordatorio_cobro» (/admin/correos). También es la vista previa de Reportes. --}}
<p>Hola {{ $d['nombre'] }}:</p>
{{ app(\App\Services\Correo\PlantillasCorreo::class)->cuerpo('recordatorio_cobro', [
    'distribuidora' => $d['distribuidora']['nombre'],
    'saldo' => number_format($d['saldo'], 2),
], [
    'tabla_pedidos' => view('emails.bloques.tabla-pedidos', ['d' => $d]),
    'datos_contacto' => view('emails.bloques.datos-contacto', ['d' => $d]),
]) }}
<p style="color: #64748b; font-size: 12px;">Gracias por tu preferencia.</p>
