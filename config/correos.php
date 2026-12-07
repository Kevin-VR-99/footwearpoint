<?php

/*
|--------------------------------------------------------------------------
| Correos que manda FootwearPoint
|--------------------------------------------------------------------------
|
| El texto original de cada correo. El admin general lo puede cambiar en
| /admin/correos; lo que guarde vive en ajustes_plataforma y, si lo
| restaura, se vuelve a usar este.
|
| En el texto:
| - {variable} se cambia por el dato al enviar. Si el dato no aplica
|   (por ejemplo, no hay fecha), el párrafo que lo usa no se manda.
| - {bloque} solo en su propio párrafo: lo arma el sistema (botones,
|   tablas, datos de contacto) y no se puede quitar.
| - **texto** sale en negritas. No se acepta HTML.
| - Una línea en blanco separa párrafos.
|
*/

$distribuidora = ['distribuidora' => ['Nombre comercial de la distribuidora', 'Calzados Ramírez']];
$minutos = ['minutos' => ['Minutos que dura el enlace', '60']];
$boton = ['boton' => 'Botón con el enlace'];

$vencimiento = $distribuidora + [
    'fecha_vencimiento' => ['Último día pagado (dd/mm/aaaa)', '15/12/2026'],
    'dias_gracia' => ['Días de gracia configurados', '5'],
];

$borrado = $distribuidora + [
    'fecha_borrado' => ['Día en que se borra la información (dd/mm/aaaa)', '04/02/2027'],
];

$pieVencimiento ="\n\nPuedes pagarla desde el panel, en Configuración, pestaña Suscripción.";

return [

    'plantillas' => [

        // Alta de distribuidoras
        'alta_recibida' => [
            'grupo' => 'Alta de distribuidoras',
            'nombre' => 'Solicitud de alta recibida',
            'cuando' => 'Al administrador que pide el alta de su distribuidora, en cuanto llega la solicitud.',
            'asunto' => 'Recibimos tu solicitud de alta en FootwearPoint',
            'cuerpo' => "Recibimos la solicitud de alta de **{distribuidora}** en FootwearPoint.\n\nLa revisaremos pronto. Te avisaremos por correo cuando sea aprobada o rechazada.\n\nMientras tanto, todavía no podrás entrar al panel.",
            'variables' => $distribuidora,
        ],
        'alta_nueva' => [
            'grupo' => 'Alta de distribuidoras',
            'nombre' => 'Nueva solicitud de alta (para FootwearPoint)',
            'cuando' => 'Al buzón de FootwearPoint y a los admin generales cuando una distribuidora pide su alta.',
            'asunto' => 'Nueva solicitud de alta: «{distribuidora}»',
            'cuerpo' => "Llegó una solicitud de alta en FootwearPoint.\n\n{datos_solicitud}\n\nQueda pendiente hasta que la revises. Mientras tanto, su administrador no puede entrar al panel.\n\n{enlace_panel}",
            'variables' => $distribuidora,
            'bloques' => [
                'datos_solicitud' => 'Distribuidora, administrador y plan que pidió',
                'enlace_panel' => 'Enlace «Revisarla en el panel»',
            ],
        ],
        'distribuidora_aprobada' => [
            'grupo' => 'Alta de distribuidoras',
            'nombre' => 'Distribuidora aprobada',
            'cuando' => 'Cuando el admin general aprueba una solicitud de alta.',
            'asunto' => 'Tu distribuidora «{distribuidora}» fue aprobada en FootwearPoint',
            'cuerpo' => "¡Buenas noticias! Tu distribuidora **{distribuidora}** fue aprobada en FootwearPoint.\n\nPara empezar a usar FootwearPoint, entra al panel con tu correo y contraseña: lo primero que verás es el pago de tu primer mes con Mercado Pago. En cuanto se confirme el pago, tendrás acceso a todo el panel. Tu mes empieza a contar el día en que pagues.\n\n{tabla_planes}\n\n{enlace_entrar}",
            'variables' => $distribuidora,
            'bloques' => [
                'tabla_planes' => 'Tabla con los precios de los planes',
                'enlace_entrar' => 'Enlace «Entrar a FootwearPoint y pagar mi primer mes»',
            ],
        ],
        'distribuidora_rechazada' => [
            'grupo' => 'Alta de distribuidoras',
            'nombre' => 'Solicitud de alta rechazada',
            'cuando' => 'Cuando el admin general rechaza una solicitud de alta.',
            'asunto' => 'La solicitud de «{distribuidora}» en FootwearPoint fue rechazada',
            'cuerpo' => "La solicitud de **{distribuidora}** para usar FootwearPoint fue rechazada.\n\n**Motivo:** {motivo}\n\nSi tienes dudas, comunícate con FootwearPoint.",
            'variables' => $distribuidora + ['motivo' => ['Motivo que escribió el admin general (si no hay, ese párrafo no sale)', 'Faltan datos fiscales']],
        ],

        // Estado de la distribuidora
        'distribuidora_suspendida' => [
            'grupo' => 'Estado de la distribuidora',
            'nombre' => 'Distribuidora suspendida (manual)',
            'cuando' => 'Cuando el admin general suspende una distribuidora a mano.',
            'asunto' => '«{distribuidora}» fue suspendida en FootwearPoint',
            'cuerpo' => "**{distribuidora}** fue suspendida en FootwearPoint.\n\nMientras siga suspendida, ni tu personal ni tus clientes (mayoristas y directos) podrán usar el panel ni la app. Tu información se conserva.\n\nComunícate con FootwearPoint para reactivarla.",
            'variables' => $distribuidora,
        ],
        'distribuidora_reactivada' => [
            'grupo' => 'Estado de la distribuidora',
            'nombre' => 'Distribuidora reactivada',
            'cuando' => 'Cuando el admin general reactiva una distribuidora suspendida.',
            'asunto' => '«{distribuidora}» fue reactivada en FootwearPoint',
            'cuerpo' => "**{distribuidora}** fue reactivada en FootwearPoint.\n\nTu personal y tus clientes (mayoristas y directos) ya pueden volver a usar el panel y la app.\n\n{enlace_entrar}",
            'variables' => $distribuidora,
            'bloques' => ['enlace_entrar' => 'Enlace «Entrar a FootwearPoint»'],
        ],

        // Baja y borrado de la información (términos, punto 8)
        'baja_registrada' => [
            'grupo' => 'Baja y borrado de la información',
            'nombre' => 'Baja registrada',
            'cuando' => 'Cuando el admin general registra la baja de una distribuidora.',
            'asunto' => 'Registramos la baja de «{distribuidora}»',
            'cuerpo' => "Registramos la baja de **{distribuidora}** en FootwearPoint. Desde hoy la cuenta queda suspendida: ni tu personal ni tus clientes pueden usar el panel ni la app.\n\nTu información se conserva hasta el **{fecha_borrado}**. Hasta ese día puedes pedir una copia o cancelar la baja escribiendo a FootwearPoint. Después se borra de forma definitiva.",
            'variables' => $borrado,
        ],
        'borrado_proximo_baja' => [
            'grupo' => 'Baja y borrado de la información',
            'nombre' => 'Aviso antes de borrar por baja',
            'cuando' => '7 días antes de borrar una distribuidora que pidió su baja.',
            'asunto' => 'La información de «{distribuidora}» se borrará el {fecha_borrado}',
            'cuerpo' => "Por la baja que solicitaste, la información de **{distribuidora}** se borrará de forma definitiva el **{fecha_borrado}**.\n\nSi necesitas una copia o quieres cancelar la baja, escribe a FootwearPoint antes de esa fecha.",
            'variables' => $borrado,
        ],
        'borrado_proximo_inactividad' => [
            'grupo' => 'Baja y borrado de la información',
            'nombre' => 'Aviso antes de borrar por falta de pago',
            'cuando' => '30 y 7 días antes de borrar una distribuidora que lleva casi 12 meses sin pagar la mensualidad.',
            'asunto' => 'La información de «{distribuidora}» se borrará el {fecha_borrado}',
            'cuerpo' => "La mensualidad de **{distribuidora}** no se paga desde el {fecha_vencimiento}. Si no se paga antes del **{fecha_borrado}**, ese día su información se borrará de forma definitiva.\n\nPara conservarla, paga la mensualidad desde el panel, en Configuración, pestaña Suscripción, o escribe a FootwearPoint.",
            'variables' => $borrado + ['fecha_vencimiento' => ['Último día pagado (dd/mm/aaaa)', '15/12/2025']],
        ],
        'distribuidora_borrada' => [
            'grupo' => 'Baja y borrado de la información',
            'nombre' => 'Información borrada',
            'cuando' => 'Cuando se borra sola una distribuidora: 60 días después de su baja o tras 12 meses sin pagar.',
            'asunto' => 'La información de «{distribuidora}» fue borrada',
            'cuerpo' => "La información de **{distribuidora}** fue borrada de FootwearPoint {motivo_borrado}. Ya no es posible recuperarla.\n\nLas copias de respaldo se eliminan solas en un plazo de 30 días.",
            'variables' => $distribuidora + ['motivo_borrado' => ['Por qué se borró', 'porque se cumplieron 60 días desde su baja']],
        ],

        // Mensualidad
        'suscripcion_primer_aviso' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Primer aviso: la mensualidad está por vencer',
            'cuando' => 'A los administradores de la distribuidora, los días antes del vencimiento que marque «Primer aviso».',
            'asunto' => 'La mensualidad de «{distribuidora}» vence {dias_para_vencer}',
            'cuerpo' => "La mensualidad de {distribuidora} vence el {fecha_vencimiento}. Entra al panel para pagarla.".$pieVencimiento,
            'variables' => $vencimiento + ['dias_para_vencer' => ['«mañana» o «en N días»', 'en 3 días']],
        ],
        'suscripcion_segundo_aviso' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Segundo aviso: la mensualidad está por vencer',
            'cuando' => 'A los administradores de la distribuidora, los días antes del vencimiento que marque «Segundo aviso».',
            'asunto' => 'La mensualidad de «{distribuidora}» vence {dias_para_vencer}',
            'cuerpo' => "La mensualidad de {distribuidora} vence {dias_para_vencer}, el {fecha_vencimiento}. Entra al panel para pagarla.".$pieVencimiento,
            'variables' => $vencimiento + ['dias_para_vencer' => ['«mañana» o «en N días»', 'mañana']],
        ],
        'suscripcion_vence_hoy' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'La mensualidad vence hoy',
            'cuando' => 'El último día pagado de la mensualidad.',
            'asunto' => 'La mensualidad de «{distribuidora}» vence hoy',
            'cuerpo' => "Hoy, {fecha_vencimiento}, es el último día pagado de la mensualidad de {distribuidora}. Si no se paga, empiezan {dias_gracia} días de gracia.".$pieVencimiento,
            'variables' => $vencimiento,
        ],
        'suscripcion_gracia' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Mensualidad vencida, en días de gracia',
            'cuando' => 'Una vez al día durante los días de gracia, después del vencimiento.',
            'asunto' => 'La mensualidad de «{distribuidora}» está en periodo de gracia',
            'cuerpo' => "La mensualidad de {distribuidora} venció el {fecha_vencimiento}. {dias_restantes} antes de que se suspenda el acceso. Si pagas ahora, la fecha de vencimiento se conserva.".$pieVencimiento,
            'variables' => $vencimiento + ['dias_restantes' => ['«Queda 1 día» o «Quedan N días»', 'Quedan 3 días']],
        ],
        'suscripcion_suspendida' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Suspendida por falta de pago',
            'cuando' => 'El día siguiente al último día de gracia, si el vencimiento está en modo «suspender».',
            'asunto' => '«{distribuidora}» fue suspendida por falta de pago',
            'cuerpo' => "{distribuidora} quedó suspendida por falta de pago. El personal puede entrar al panel solo para pagar. Al confirmarse el pago se reactiva, y el mes cuenta desde ese día.".$pieVencimiento,
            'variables' => $vencimiento,
        ],
        'suscripcion_sigue_vencida' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'La mensualidad sigue sin pagarse',
            'cuando' => 'Una vez al día después de la gracia, si el vencimiento está en modo «solo avisos».',
            'asunto' => 'La mensualidad de «{distribuidora}» sigue sin pagarse',
            'cuerpo' => "La mensualidad de {distribuidora} sigue sin pagarse desde el {fecha_vencimiento}. Páguela desde el panel para regularizarla.".$pieVencimiento,
            'variables' => $vencimiento,
        ],
        'pago_mensualidad' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Pago de la mensualidad recibido',
            'cuando' => 'Cuando Mercado Pago confirma el pago de la mensualidad.',
            'asunto' => 'Recibimos el pago de la mensualidad de «{distribuidora}»',
            'cuerpo' => "Recibimos el pago de **\${monto}** (folio {folio}) de la mensualidad de **{distribuidora}**. {plan}\n\nTu suscripción queda pagada hasta el **{pagado_hasta}**.\n\n{aviso_reactivada}\n\n{detalle_lineas_extra}",
            'variables' => $distribuidora + [
                'monto' => ['Monto cobrado', '499.00'],
                'folio' => ['Folio del pago', 'MP-123456'],
                'plan' => ['«Plan: X.» si se conoce el plan', 'Plan: Básico.'],
                'pagado_hasta' => ['Fecha hasta la que queda pagada (si no se conoce, ese párrafo no sale)', '15/01/2027'],
            ],
            'bloques' => [
                'aviso_reactivada' => 'Aviso de que la distribuidora quedó activa de nuevo (solo si estaba suspendida)',
                'detalle_lineas_extra' => 'Cómo se cobra la siguiente factura con las líneas extra',
            ],
        ],
        'pago_linea_extra' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Pago de una línea extra recibido',
            'cuando' => 'Cuando Mercado Pago confirma el pago inmediato de una línea extra.',
            'asunto' => 'Recibimos el pago de una línea extra de «{distribuidora}»',
            'cuerpo' => "Recibimos **\${monto}** (folio {folio}) por una línea extra de **{distribuidora}**.\n\nEse cobro es solo de esta línea. Tu periodo ya pagado no cambia.\n\nSigue hasta el {pagado_hasta}.\n\nEn la siguiente mensualidad se suma esta línea mientras siga activa por encima de las que incluye tu plan. Si cambias de plan, el precio y el conteo de líneas extra se recalculan.\n\nLíneas extra contratadas ahora: {lineas_extra}.",
            'variables' => $distribuidora + [
                'monto' => ['Monto cobrado', '150.00'],
                'folio' => ['Folio del pago', 'MP-123456'],
                'pagado_hasta' => ['Fecha hasta la que sigue pagado el periodo (si no se conoce, ese párrafo no sale)', '15/01/2027'],
                'lineas_extra' => ['Líneas extra contratadas', '2'],
            ],
        ],
        'reconectar_mercado_pago' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Volver a conectar Mercado Pago',
            'cuando' => 'Cuando la conexión con Mercado Pago de la distribuidora está por vencer o ya no sirve.',
            'asunto' => '{titulo}',
            'cuerpo' => "{mensaje}\n\n— FootwearPoint",
            'variables' => [
                'titulo' => ['Título que arma el sistema según el caso', 'Vuelve a conectar Mercado Pago'],
                'mensaje' => ['Mensaje que arma el sistema según el caso', 'La conexión con Mercado Pago vence en 15 días.'],
            ],
        ],
        'cambio_clabe' => [
            'grupo' => 'Mensualidad y falta de pago',
            'nombre' => 'Cambió la CLABE de la distribuidora',
            'cuando' => 'A los administradores cuando alguien cambia la CLABE donde reciben los pagos.',
            'asunto' => 'Cambió la CLABE de tu distribuidora',
            'cuerpo' => "{mensaje}\n\n— FootwearPoint",
            'variables' => ['mensaje' => ['Mensaje con quién y cuándo la cambió', 'Se cambió la CLABE terminación 1234.']],
        ],

        // Cuentas
        'verificar_correo' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Confirmar correo (cliente de la app)',
            'cuando' => 'Cuando una distribuidora da de alta a un cliente con correo, o el cliente pide que se lo reenvíen.',
            'asunto' => 'Confirma tu correo de FootwearPoint',
            'cuerpo' => "Tu distribuidora te dio una cuenta en FootwearPoint. Confirma que este correo es tuyo para poder hacer pedidos desde la app:\n\n{boton}\n\nEl enlace vence en {minutos} minutos. Si ya venció, pide uno nuevo desde la app o dile a tu distribuidora que te lo reenvíe.\n\nSi no esperabas este correo, ignóralo: sin confirmarlo no pasa nada.",
            'variables' => $minutos,
            'bloques' => $boton,
        ],
        'verificar_correo_solicitud' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Confirmar correo (solicitud de alta)',
            'cuando' => 'Al administrador que pide el alta de su distribuidora, para confirmar su correo.',
            'asunto' => 'Confirma tu correo de FootwearPoint',
            'cuerpo' => "Confirma que este correo es tuyo para tu solicitud de alta de **{distribuidora}** en FootwearPoint:\n\n{boton}\n\nEl enlace vence en {minutos} minutos. Tu solicitud se revisa de todos modos; te avisaremos por correo cuando sea aprobada o rechazada.\n\nSi no esperabas este correo, ignóralo: sin confirmarlo no pasa nada.",
            'variables' => $distribuidora + $minutos,
            'bloques' => $boton,
        ],
        'restablecer_password' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Restablecer contraseña',
            'cuando' => 'Cuando alguien pide cambiar su contraseña desde «¿Olvidaste tu contraseña?».',
            'asunto' => 'Restablece tu contraseña de FootwearPoint',
            'cuerpo' => "Pediste cambiar tu contraseña de FootwearPoint. Usa este botón para elegir una nueva:\n\n{boton}\n\nEl enlace sirve una sola vez y vence en {minutos} minutos. Si ya venció, vuelve a pedir uno nuevo desde «¿Olvidaste tu contraseña?».\n\nSi no lo pediste, ignora este correo: tu contraseña no cambia mientras no uses el enlace.",
            'variables' => $minutos,
            'bloques' => $boton,
        ],
        'intentos_de_acceso' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Intentos fallidos de inicio de sesión',
            'cuando' => 'A la cuenta cuando alguien agota los intentos de su contraseña y el acceso desde ese equipo queda bloqueado.',
            'asunto' => 'Alguien intentó entrar a tu cuenta de FootwearPoint',
            'cuerpo' => "Se escribió mal la contraseña de tu cuenta de FootwearPoint {intentos} veces seguidas. Por seguridad, el acceso desde ese equipo quedó bloqueado durante {espera}.\n\n**¿Eras tú?** Si no recuerdas tu contraseña, usa «¿Olvidaste tu contraseña?» en la pantalla de inicio de sesión y ponte una nueva. El bloqueo no impide restablecerla, y al entrar bien se quita solo.\n\n**¿No eras tú?** Entonces alguien está probando contraseñas en tu cuenta. Cambia la tuya en cuanto puedas y escríbenos a {correo_contacto} para revisarlo. Mientras el bloqueo siga, esa persona no puede seguir intentando, y cada vez que lo vuelva a intentar la espera será más larga.",
            'variables' => [
                'intentos' => ['Intentos permitidos antes de bloquear', '5'],
                'espera' => ['Cuánto dura el bloqueo', '5 minutos'],
                'correo_contacto' => ['Correo de contacto de FootwearPoint', 'footwearpoint.mx@gmail.com'],
            ],
        ],
        'confirmar_correo_nuevo' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Confirmar correo nuevo',
            'cuando' => 'Cuando un usuario pide cambiar su correo desde la app. Llega al correo nuevo.',
            'asunto' => 'Confirma tu correo nuevo de FootwearPoint',
            'cuerpo' => "Pediste usar **{valor}** como tu correo de FootwearPoint. Confírmalo para que el cambio se aplique:\n\n{boton}\n\nEl enlace vence en {minutos} minutos. Si no lo reconoces, ignora este correo: sin confirmarlo no cambia nada.",
            'variables' => ['valor' => ['Correo nuevo', 'cliente@correo.com']] + $minutos,
            'bloques' => $boton,
        ],
        'confirmar_correo_admin' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Confirmar correo nuevo (pedido por un administrador)',
            'cuando' => 'Cuando un administrador cambia el correo de acceso de alguien. Llega al correo nuevo.',
            'asunto' => 'Confirma tu correo nuevo de FootwearPoint',
            'cuerpo' => "Un administrador de FootwearPoint pidió usar **{valor}** como tu correo de acceso. Confírmalo para que el cambio se aplique:\n\n{boton}\n\nEl enlace vence en {minutos} minutos. Si no lo reconoces, ignora este correo: sin confirmarlo no cambia nada.",
            'variables' => ['valor' => ['Correo nuevo', 'cliente@correo.com']] + $minutos,
            'bloques' => $boton,
        ],
        'confirmar_telefono_nuevo' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Confirmar teléfono nuevo',
            'cuando' => 'Cuando un usuario pide cambiar su teléfono desde la app. Llega a su correo.',
            'asunto' => 'Confirma tu teléfono nuevo de FootwearPoint',
            'cuerpo' => "Pediste cambiar tu teléfono de FootwearPoint a **{valor}**. Confírmalo para que el cambio se aplique:\n\n{boton}\n\nEl enlace vence en {minutos} minutos. Si no lo reconoces, ignora este correo: sin confirmarlo no cambia nada.",
            'variables' => ['valor' => ['Teléfono nuevo', '9191234567']] + $minutos,
            'bloques' => $boton,
        ],
        'aviso_cambio_correo' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Aviso al correo anterior',
            'cuando' => 'Cuando un usuario pide cambiar su correo desde la app. Llega al correo de antes.',
            'asunto' => 'Se pidió cambiar el correo de tu cuenta de FootwearPoint',
            'cuerpo' => "Desde la app se pidió cambiar el correo de tu cuenta de FootwearPoint a **{nuevo}**. El cambio solo se aplica cuando se confirma desde ese correo nuevo.\n\nSi no fuiste tú, no abras ningún enlace y cambia tu contraseña desde la app, o avísale a tu distribuidora.",
            'variables' => ['nuevo' => ['Correo nuevo que se pidió', 'nuevo@correo.com']],
        ],
        'aviso_cambio_correo_admin' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Aviso al correo anterior (pedido por un administrador)',
            'cuando' => 'Cuando un administrador cambia el correo de acceso de alguien. Llega al correo de antes.',
            'asunto' => 'Se pidió cambiar el correo de tu cuenta de FootwearPoint',
            'cuerpo' => "Un administrador de FootwearPoint pidió cambiar el correo de tu cuenta a **{nuevo}**. El cambio solo se aplica cuando se confirma desde ese correo nuevo.\n\nSi no lo reconoces, no abras ningún enlace y avísale a tu administrador.",
            'variables' => ['nuevo' => ['Correo nuevo que se pidió', 'nuevo@correo.com']],
        ],
        'cambio_cuenta_personal' => [
            'grupo' => 'Cuentas y acceso',
            'nombre' => 'Cambio en la cuenta del personal',
            'cuando' => 'Cuando un administrador cambia el rol o la contraseña de alguien de su personal.',
            'asunto' => 'Hubo un cambio en tu cuenta de FootwearPoint',
            'cuerpo' => "{mensaje}\n\nSi no lo reconoces, avísale a tu administrador.",
            'variables' => ['mensaje' => ['Qué cambió, lo arma el sistema', 'Tu rol cambió a Vendedor.']],
        ],

        // Ventas y clientes
        'comprobante_venta' => [
            'grupo' => 'Ventas y clientes',
            'nombre' => 'Comprobante de venta',
            'cuando' => 'Cuando la distribuidora envía por correo el comprobante de una venta directa (lleva el PDF adjunto).',
            'asunto' => 'Comprobante de venta {folio} - {distribuidora}',
            'cuerpo' => "Te enviamos el comprobante de tu compra en **{distribuidora}**.\n\n{datos_venta}\n\nEl detalle completo va en el archivo PDF adjunto.",
            'variables' => $distribuidora + ['folio' => ['Folio de la venta', 'V-000123']],
            'bloques' => ['datos_venta' => 'Folio, fecha, total y, si aplica, el aviso de venta anulada'],
        ],
        'recordatorio_cobro' => [
            'grupo' => 'Ventas y clientes',
            'nombre' => 'Recordatorio de pago a un deudor',
            'cuando' => 'Cuando la distribuidora lo manda desde Reportes, pestaña «Por cobrar», a un cliente mayorista o directo con saldo.',
            'asunto' => 'Recordatorio de pago - {distribuidora}',
            'cuerpo' => "Te escribimos de **{distribuidora}** para recordarte que tienes un saldo pendiente de **\${saldo}**.\n\n{tabla_pedidos}\n\nSi ya realizaste tu pago, por favor ignora este mensaje. Si tienes dudas, contáctanos:\n\n{datos_contacto}",
            'variables' => $distribuidora + ['saldo' => ['Saldo pendiente', '1,250.00']],
            'bloques' => [
                'tabla_pedidos' => 'Tabla de pedidos con saldo',
                'datos_contacto' => 'Nombre, teléfono, correo y dirección de la distribuidora',
            ],
        ],
        'estado_solicitud_cambio' => [
            'grupo' => 'Ventas y clientes',
            'nombre' => 'Avance de una solicitud de cambio',
            'cuando' => 'Al cliente cuando su solicitud de cambio de producto avanza (aprobada, rechazada, vale emitido, etc.).',
            'asunto' => '{titulo} - FootwearPoint',
            'cuerpo' => "{mensaje}\n\nPuedes ver el detalle y la línea de tiempo en la app, en Cambios.\n\nRecuerda: los cambios se resuelven con un vale; no hay devoluciones en efectivo.",
            'variables' => [
                'titulo' => ['Título del paso, lo arma el sistema', 'Tu cambio fue aprobado'],
                'mensaje' => ['Mensaje del paso, lo arma el sistema', 'Tu solicitud de cambio del pedido P-0001 fue aprobada.'],
            ],
        ],
    ],
];
