{{--
    Términos y condiciones de uso (TG-321, K22; vencimiento y cancelación de
    la mensualidad en TG-339, K41). Borrador alineado al sistema; pasará por
    revisión jurídica antes de darse por definitivo.

    Lo usan la pantalla de aceptar documentos (auth.aceptar-legales) y la
    página pública /terminos. Los datos sin definir (jurisdicción) salen de
    config/legal.php con un texto neutro de respaldo. La licencia («todos los
    derechos reservados») la confirmó el equipo el 25-oct-2026 y es la misma
    del archivo LICENSE.

    Reglas para editarlo:
    - Solo reglas que existen en el código. Lo que el equipo no ha decidido no
      se inventa: va como pendiente en el PR.
    - Vencimiento, gracia y suspensión: la fuente es
      docs/vencimiento-suscripcion.md y suscripciones:vencer (PR #321). La
      suspensión se redacta como algo que puede pasar: el comando solo avisa
      mientras no se active el modo «suspender».
    - Clientes mayoristas por plan (TG-412, K47): la fuente es
      CupoRevendedoresDistribuidora y PlanSuscripcionSeeder. El plan de
      prueba de cobros no se menciona: no se ofrece a las distribuidoras.
    - Referencia: LFPC, art. 76 Bis (última reforma DOF 12/12/2025),
      verificado en diputados.gob.mx el 12/11/2026.
    - Los ids de las secciones llevan el prefijo «terminos-» porque la
      pantalla de aceptar muestra este parcial junto al del aviso.

    v1.9 (revisión antes de volver a presentar el documento):
    - El punto 9 nombra el tipo de licencia: software propietario, la web
      como servicio por suscripción (SaaS), la app sin costo (freeware) y
      estos términos como contrato de licencia de usuario final; las
      bibliotecas de código abierto conservan la suya.
    - Menos definiciones: fuera el cuadro que definía «línea» (queda una
      frase en el punto 3, donde se usa), la definición de vale, el «es
      decir» de la venta local y el ejemplo del año bisiesto.
    - Fuera la repetición de que el importe no se recibe ni custodia en las
      exclusiones (ya lo dice el punto 5) y las negritas dentro de frases.

    v1.8 (revisión de Ailton): se quitó del punto 4 la línea que recomendaba
    exportar antes de cancelar, y el deber de conservar copia propia pasó al
    punto 8, donde se habla de exportar. Tenía que quedar enunciado en alguna
    parte: el límite de responsabilidad del punto 10 se apoya en él. Los
    plazos de borrado de la 1.7 (60 días tras la baja y 12 meses sin pagar)
    se conservan tal cual.

    v1.6 (evaluación Sprint 5): va como 1.6 y no como 1.5 porque la 1.5 ya
    se publicó en main con el texto de TG-412, que aquí se conserva. El
    destinatario principal es el dueño de la
    distribuidora que contrata el servicio. Cambios:
    - Se define qué es una «línea», que es la unidad que vende el plan y antes
      no estaba definida en ninguna parte del documento.
    - Punto 8 nuevo: titularidad de los datos de la distribuidora, exportación
      y qué ocurre con la información al terminar el servicio.
    - Punto 10: garantías, límite de responsabilidad, caso fortuito y soporte.
      Antes eran cuatro líneas sin límite ni alcance.
    - Se enumeran las causas de suspensión distintas de la falta de pago, que
      antes quedaban abiertas.
    - El límite de responsabilidad se acota a la distribuidora: no puede
      oponerse a quien tenga carácter de consumidor (LFPC).
    - Registro: se cambió el tuteo por «usted».
--}}
@php
    $correo = config('legal.correo_contacto');
    $jurisdiccion = config('legal.jurisdiccion');

    $secciones = [
        'terminos-que-es'      => 'Objeto y partes',
        'terminos-cuentas'     => 'Cuentas y uso permitido',
        'terminos-mensualidad' => 'Planes y mensualidad',
        'terminos-vencimiento' => 'Vencimiento, gracia, suspensión y cancelación',
        'terminos-pagos'       => 'Pagos de los pedidos',
        'terminos-pedidos'     => 'Pedidos, anticipos y entregas',
        'terminos-vales'       => 'Vales y notas de cambio',
        'terminos-datos'       => 'Información de la distribuidora',
        'terminos-contenido'   => 'Software, contenido y fotografías',
        'terminos-responsabilidad' => 'Disponibilidad, garantías y responsabilidad',
        'terminos-cambios'     => 'Cambios a estos términos',
        'terminos-ley'         => 'Ley aplicable y jurisdicción',
        'terminos-contacto'    => 'Contacto',
    ];
    $numero = array_flip(array_keys($secciones));
    $titulo = fn (string $id) => ($numero[$id] + 1).'. '.$secciones[$id];
@endphp
<div class="fp-legal space-y-4 text-slate-700 leading-relaxed">
    <p>
        Estos términos regulan el acceso y uso de <strong>FootwearPoint</strong>: el sitio web, el panel de
        administración, la aplicación móvil y las tiendas públicas. La creación de una cuenta o el uso de la
        plataforma implica su aceptación, junto con la del
        <a href="{{ route('aviso-privacidad') }}" class="fp-enlace">aviso de privacidad</a>.
    </p>

    <nav aria-labelledby="terminos-indice-titulo" class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 id="terminos-indice-titulo" class="text-sm font-semibold text-fp-sidebar">Contenido</h2>
        <ol class="mt-2 grid gap-x-6 sm:grid-cols-2">
            @foreach ($secciones as $id => $nombre)
                <li>
                    <a href="#{{ $id }}" class="fp-enlace inline-block py-1.5">{{ $loop->iteration }}. {{ $nombre }}</a>
                </li>
            @endforeach
        </ol>
    </nav>

    <h2 id="terminos-que-es" class="fp-legal-titulo">{{ $titulo('terminos-que-es') }}</h2>
    <p>
        FootwearPoint es una plataforma de software como servicio para distribuidoras de calzado por catálogo.
        Permite administrar el catálogo, los pedidos a fábrica, los anticipos y saldos, los vales, los cambios y
        la recolección en sucursal. FootwearPoint no interviene en la compraventa del calzado:
        no compra, no vende, no entrega y no cobra el producto.
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>FootwearPoint</strong> presta el servicio de software: panel web, aplicación móvil y tiendas públicas.</li>
        <li><strong>La distribuidora</strong> contrata el servicio y paga una mensualidad. Vende el calzado, fija precios, anticipos y plazos, cobra, entrega y atiende cambios y garantías.</li>
        <li><strong>El cliente mayorista</strong> adquiere calzado de una distribuidora para su reventa.</li>
        <li><strong>El cliente directo</strong> adquiere calzado de una distribuidora para consumo propio.</li>
    </ul>
    <p>
        La compraventa del calzado se celebra entre la distribuidora y su cliente. FootwearPoint no es parte de
        esa relación ni responde por su cumplimiento.
    </p>

    <h2 id="terminos-cuentas" class="fp-legal-titulo">{{ $titulo('terminos-cuentas') }}</h2>
    <ul class="list-disc pl-5 space-y-1">
        <li>El titular de la cuenta debe ser mayor de edad (18 años o más) y tener capacidad legal. Quien registra una distribuidora manifiesta contar con facultades para obligarla.</li>
        <li>Los datos proporcionados deben ser veraces y mantenerse actualizados. Las credenciales son personales e intransferibles, y el titular responde de las operaciones realizadas con su cuenta.</li>
        <li>El administrador de la distribuidora es responsable de las cuentas de su personal, de los permisos que les asigna y de darlas de baja cuando corresponda.</li>
        <li>Queda prohibido emplear la plataforma con fines ilícitos, suplantar identidades, intentar acceder a información de otra distribuidora, vulnerar sus medidas de seguridad, extraer datos de forma masiva o afectar su funcionamiento.</li>
    </ul>

    <h2 id="terminos-mensualidad" class="fp-legal-titulo">{{ $titulo('terminos-mensualidad') }}</h2>
    <p>
        La mensualidad se cubre en pesos mexicanos (MXN). Cada plan incluye un número de líneas, que son los
        catálogos de marca o fabricante (por ejemplo Impuls, Cklass o Andrea) que la distribuidora vende en la
        plataforma y que elige de entre los que da de alta FootwearPoint.
    </p>
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Planes de la mensualidad</caption>
            <thead>
                <tr class="border-b border-slate-200 text-fp-sidebar">
                    <th scope="col" class="py-1.5 pr-4 font-semibold">Plan</th>
                    <th scope="col" class="py-1.5 pr-4 font-semibold">Precio al mes</th>
                    <th scope="col" class="py-1.5 pr-4 font-semibold">Líneas incluidas</th>
                    <th scope="col" class="py-1.5 font-semibold">Clientes mayoristas activos incluidos</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Básico</td><td class="py-1.5 pr-4">$299 MXN</td><td class="py-1.5 pr-4">2</td><td class="py-1.5">25</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Pro</td><td class="py-1.5 pr-4">$599 MXN</td><td class="py-1.5 pr-4">5</td><td class="py-1.5">50</td></tr>
                <tr><td class="py-1.5 pr-4">Enterprise</td><td class="py-1.5 pr-4">$999 MXN</td><td class="py-1.5 pr-4">10</td><td class="py-1.5">100</td></tr>
            </tbody>
        </table>
    </div>
    <ul class="list-disc pl-5 space-y-1">
        <li>Cada línea adicional a las incluidas en el plan tiene un costo de $150 MXN mensuales y se cobra al momento de habilitarla.</li>
        <li>Cada cliente mayorista activo adicional a los incluidos cuesta $10 MXN al mes. Antes de agregarlo, la plataforma avisa el costo y solo lo agrega si la distribuidora acepta el cargo; desde ahí se suma a su mensualidad. Si después lo desactiva, deja de pagarlo a partir de la siguiente mensualidad. Los clientes mayoristas que una distribuidora ya tenía por encima de su plan cuando se puso este límite se conservan sin costo.</li>
        <li>El primer mes se paga antes de acceder al panel. Mientras no se registre el pago, el administrador solo puede ingresar a la pantalla de pago.</li>
        <li>Cada pago cubre un mes. No existen cargos recurrentes automáticos: la renovación la realiza el administrador desde el panel, a través de Mercado Pago.</li>
        <li>Las modificaciones de precio se comunicarán por la plataforma o por correo electrónico antes de su entrada en vigor y surtirán efectos a partir de la mensualidad siguiente. La distribuidora que no esté de acuerdo puede no renovar, conforme al punto 4.</li>
        <li>La mensualidad corresponde al acceso al servicio durante el periodo contratado y no es reembolsable ni prorrateable, incluso si la distribuidora deja de utilizar la plataforma antes del vencimiento. Lo anterior no aplica a los cobros efectuados por error, que se devuelven en su totalidad.</li>
        <li><strong>Facturación:</strong> FootwearPoint no emite comprobante fiscal digital (CFDI) por la mensualidad ni traslada IVA sobre ella. Cualquier cambio se comunicará mediante una nueva versión de estos términos antes de aplicarse.</li>
    </ul>

    <h2 id="terminos-vencimiento" class="fp-legal-titulo">{{ $titulo('terminos-vencimiento') }}</h2>
    <p>
        La mensualidad se encuentra cubierta hasta el día de vencimiento indicado en el panel,
        que corresponde al último día pagado. Los plazos se computan en días naturales, con horario de la Ciudad
        de México.
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Avisos previos:</strong> se notifica por correo al administrador tres días y un día antes del vencimiento, y el mismo día del vencimiento por correo y en el panel. Ese día la distribuidora conserva su operación normal.</li>
        <li><strong>Periodo de gracia:</strong> durante los 5 días siguientes al vencimiento la mensualidad se considera vencida, pero la operación continúa con normalidad. Cada uno de esos días se emite un aviso en el panel y por correo.</li>
        <li><strong>Suspensión por falta de pago:</strong> a partir del sexto día sin pago, FootwearPoint podrá suspender el acceso. De hacerlo, lo notificará por correo y el personal de la distribuidora solo podrá ingresar a la pantalla de pago.</li>
        <li><strong>Pago dentro del periodo de gracia</strong> o antes del vencimiento: el nuevo vencimiento es el anterior más un mes, sin pérdida de días.</li>
        <li><strong>Pago posterior al quinto día de gracia</strong>, o encontrándose suspendida por falta de pago: el nuevo vencimiento es la fecha de aplicación del pago más un mes.</li>
        <li>Si el mes siguiente no tiene ese día, el vencimiento es el último día de ese mes.</li>
        <li>La aplicación del pago reactiva automáticamente a la distribuidora suspendida por falta de pago.</li>
        <li>La mensualidad se paga exclusivamente en el panel web. La aplicación móvil no procesa este cobro.</li>
    </ul>
    <p><strong>Suspensión por causas distintas de la falta de pago.</strong> FootwearPoint podrá suspender o restringir el acceso, con aviso previo salvo que la urgencia no lo permita, cuando:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li>exista un uso que vulnere el punto 2 de estos términos;</li>
        <li>se detecte un riesgo para la seguridad, la integridad o la disponibilidad de la plataforma o de los datos de terceros;</li>
        <li>lo ordene una autoridad competente o lo imponga una disposición legal, o</li>
        <li>se detecte un uso que, por su volumen o naturaleza, degrade el servicio para las demás distribuidoras.</li>
    </ul>
    <p>
        Estas suspensiones no se levantan mediante el pago de la mensualidad y se resuelven una
        vez atendida la causa que las originó. FootwearPoint informará el motivo y lo que se requiere para
        restablecer el servicio.
    </p>
    <p><strong>Cancelación por la distribuidora.</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Para no renovar</strong> basta con no cubrir la mensualidad siguiente. No se genera cargo adicional alguno: la mensualidad vence y se aplica lo previsto en este punto.</li>
        <li>Para dar de baja la distribuidora debe enviarse la solicitud al correo de contacto. Actualmente la baja no puede realizarse desde el panel.</li>
        <li>Registrada la baja, la cuenta queda suspendida y se confirma por correo la fecha en que se eliminará la información. Hasta esa fecha la baja puede cancelarse por el correo de contacto.</li>
    </ul>

    <h2 id="terminos-pagos" class="fp-legal-titulo">{{ $titulo('terminos-pagos') }}</h2>
    <p>Cada distribuidora determina las formas de pago que acepta. En la plataforma pueden ser:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Mercado Pago:</strong> la operación se realiza en Mercado Pago, con abono a la cuenta de la distribuidora y conforme a los términos de ese proveedor. FootwearPoint no accede ni almacena datos de tarjetas.</li>
        <li><strong>Transferencia:</strong> el importe se transfiere del banco del pagador a la cuenta de la distribuidora, cuya CLABE se muestra en el pedido. El comprobante puede cargarse en la plataforma. El pago surte efectos cuando la distribuidora lo confirma; la carga del comprobante no acredita por sí sola el pago.</li>
        <li><strong>En sucursal:</strong> el pago se entrega directamente a la distribuidora, que lo registra en la plataforma.</li>
    </ul>
    <p>
        En todos los casos FootwearPoint no recibe, custodia ni administra el importe de los
        pedidos, y no actúa como agente de cobro. Las aclaraciones sobre un pago, un pedido, un cambio o una
        devolución se atienden con la distribuidora correspondiente.
    </p>

    <h2 id="terminos-pedidos" class="fp-legal-titulo">{{ $titulo('terminos-pedidos') }}</h2>
    <ul class="list-disc pl-5 space-y-1">
        <li>Los precios, el anticipo mínimo y los plazos los determina cada distribuidora.</li>
        <li>Buena parte de los productos se solicita a fábrica. El surtido depende de la disponibilidad del fabricante y puede ser parcial.</li>
        <li>El anticipo reserva el pedido y se aplica a su importe total; el remanente se cubre conforme lo indique la distribuidora.</li>
        <li>La entrega se realiza en la sucursal de la distribuidora. Una vez listo el pedido, se indica la fecha límite de recolección. Transcurrida esa fecha sin recogerlo, el pedido se marca como no recogido y la distribuidora comunica el procedimiento aplicable.</li>
        <li>La calidad, la garantía, la entrega y el cumplimiento del pedido corresponden a la distribuidora y, en su caso, al fabricante.</li>
    </ul>

    <h2 id="terminos-vales" class="fp-legal-titulo">{{ $titulo('terminos-vales') }}</h2>
    <p>
        El cambio puede solicitarse dentro del plazo que fije la distribuidora y, cuando procede, se entrega
        como vale a favor del cliente.
    </p>
    <p>La devolución de producto de un pedido ya entregado da lugar a una nota de cambio, sujeta a lo siguiente:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Su importe corresponde a lo efectivamente pagado por el producto devuelto.</li>
        <li>La devolución puede ser parcial, por productos o por piezas.</li>
        <li>La vigencia la determina la distribuidora y se indica en cada nota.</li>
        <li>Solo puede aplicarse con la distribuidora que la emitió, en un pedido del mismo titular, de forma íntegra y en una sola operación.</li>
        <li>Si el pedido es de menor importe que la nota, esta se aplica en su totalidad y la diferencia se emite como vale nuevo, con vigencia de {{ \App\Models\Vale::DIAS_VIGENCIA_TIPIFICADO }} días contados desde su generación.</li>
        <li>No es aplicable en las ventas registradas directamente en sucursal.</li>
        <li>Los vales no son canjeables por efectivo ni transferibles a otra persona o distribuidora.</li>
    </ul>

    <h2 id="terminos-datos" class="fp-legal-titulo">{{ $titulo('terminos-datos') }}</h2>
    <p>
        <strong>La información de la distribuidora le pertenece.</strong> Su catálogo, sus clientes, sus pedidos,
        sus pagos y sus registros de operación son suyos. FootwearPoint los trata únicamente para prestar el
        servicio, conforme al
        <a href="{{ route('aviso-privacidad') }}" class="fp-enlace">aviso de privacidad</a>, y no los utiliza con
        fines propios distintos de la operación de la plataforma ni los comparte con otras distribuidoras.
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Exportación.</strong> Mientras la cuenta esté activa, la distribuidora puede generar desde el panel exportaciones de sus pedidos y de sus reportes en formato de hoja de cálculo o PDF. Los archivos generados tienen una vigencia de descarga limitada, que se indica en el propio panel. Conservar una copia propia de esas exportaciones corresponde a la distribuidora: la plataforma no sustituye su respaldo, y se recomienda descargarlas antes de dejar de usar el servicio.</li>
        <li><strong>Conservación tras la baja.</strong> Registrada la baja, la información se conserva durante 60 días naturales, plazo durante el cual puede requerirse una copia por el correo de contacto. Siete días antes de que concluya se envía un aviso por correo. Transcurrido ese plazo, la información se elimina de forma automática de los sistemas en operación y se notifica por correo, salvo la que deba conservarse por disposición legal, como el registro de los pagos de la mensualidad.</li>
        <li><strong>Falta de pago prolongada.</strong> Si la mensualidad no se cubre durante 12 meses contados desde el último día pagado, la información se elimina de la misma forma. Se avisa por correo 30 y 7 días antes, y cubrir la mensualidad antes de esa fecha evita la eliminación. Mientras no se cumpla ese plazo, la información se conserva aunque la mensualidad esté vencida o la cuenta suspendida.</li>
        <li><strong>Respaldos.</strong> Las copias de respaldo tienen una conservación de 30 días y se eliminan de forma automática. Una baja puede verse reflejada en los respaldos hasta el término de ese plazo.</li>
        <li><strong>Responsabilidad sobre lo capturado.</strong> La distribuidora responde de la licitud y veracidad de los datos que captura y de contar con el consentimiento de sus titulares cuando la ley lo exija.</li>
    </ul>

    <h2 id="terminos-contenido" class="fp-legal-titulo">{{ $titulo('terminos-contenido') }}</h2>
    <p>
        <strong>Tipo de licencia:</strong> FootwearPoint es software propietario, con todos los derechos reservados
        de sus autores sobre el software, el diseño, la marca, la documentación y el contenido original. La
        plataforma web se ofrece como servicio por suscripción mensual (SaaS) y la aplicación móvil se distribuye
        sin costo (freeware); en ambos casos el uso se rige por estos términos, que hacen las veces de contrato de
        licencia de usuario final.
    </p>
    <p>
        Las bibliotecas de código abierto con las que está construida, como Laravel, Livewire, Tailwind CSS y Vite
        (licencia MIT) y Flutter (licencia BSD de 3 cláusulas), conservan su propia licencia.
    </p>
    <p>
        Durante la vigencia de la cuenta se otorga una licencia de uso limitada, no exclusiva, intransferible y
        revocable para utilizar la plataforma. Esa licencia no transmite
        titularidad alguna sobre el software. Sin autorización previa y por escrito queda prohibido copiar,
        publicar o modificar el código, crear obras derivadas, realizar ingeniería inversa, descompilarlo,
        distribuirlo, sublicenciarlo, comercializarlo, arrendarlo o suprimir los avisos de autoría.
    </p>
    <p>
        <strong>Contenido cargado por el usuario.</strong> Quien carga fotografías, logotipos, catálogos o
        descripciones manifiesta contar con los derechos necesarios y que su uso no infringe derechos de
        terceros, y mantiene en paz y a salvo a FootwearPoint frente a reclamaciones derivadas de ese contenido.
        Conserva la titularidad sobre él y otorga a FootwearPoint una licencia para mostrarlo en el panel, la
        aplicación y la tienda pública, con el único fin de prestar el servicio. FootwearPoint podrá retirar
        contenido manifiestamente ilícito o que motive una reclamación fundada de un tercero, informando a la
        distribuidora.
    </p>

    <h2 id="terminos-responsabilidad" class="fp-legal-titulo">{{ $titulo('terminos-responsabilidad') }}</h2>
    <p>
        <strong>Disponibilidad.</strong> FootwearPoint realiza esfuerzos razonables para mantener la plataforma
        operativa, sin que ello constituya un compromiso de disponibilidad ininterrumpida. El servicio puede
        presentar interrupciones por mantenimiento, por actualizaciones o por causas atribuibles a terceros
        proveedores, entre ellos el hospedaje, el almacenamiento, el correo, las notificaciones y los
        procesadores de pago. Los mantenimientos programados se comunicarán por la plataforma o por correo con la
        anticipación que resulte posible.
    </p>
    <p>
        <strong>Alcance del servicio.</strong> La plataforma se proporciona en el estado en que se encuentra. No
        se garantiza que resulte apta para un fin distinto de los descritos en estos términos, ni que opere libre
        de errores. La distribuidora es responsable de verificar la información que publica y la que registra en
        sus operaciones.
    </p>
    <p>
        <strong>Exclusiones.</strong> FootwearPoint no responde por el calzado ni por los acuerdos entre la
        distribuidora y sus clientes; por la calidad, existencia o tiempos del fabricante; por los importes de
        los pedidos; por el uso que la distribuidora dé a las cuentas de su personal,
        ni por las decisiones comerciales que adopte a partir de la información de la plataforma.
    </p>
    <p>
        <strong>Límite de responsabilidad frente a la distribuidora.</strong> En la relación entre FootwearPoint y
        la distribuidora, y hasta donde lo permita la legislación aplicable, la responsabilidad total de
        FootwearPoint por cualquier reclamación relacionada con el servicio no excederá del importe de las
        mensualidades efectivamente pagadas por esa distribuidora durante los tres meses
        anteriores al hecho que la motive. No se responderá por daños indirectos, lucro cesante, pérdida de
        oportunidades comerciales ni por la pérdida de información cuando la distribuidora no haya conservado sus
        propias exportaciones conforme al punto 8.
    </p>
    <p>
        Este límite no es oponible a quien tenga el carácter de consumidor en términos de la Ley
        Federal de Protección al Consumidor, ni comprende el dolo o la culpa grave.
    </p>
    <p>
        <strong>Caso fortuito y fuerza mayor.</strong> Ninguna de las partes será responsable por el
        incumplimiento derivado de hechos ajenos a su control razonable, incluidos fallas generalizadas de
        telecomunicaciones o de energía, interrupciones de proveedores de infraestructura, ataques informáticos,
        actos de autoridad o desastres naturales, mientras subsista la causa.
    </p>
    <p>
        <strong>Soporte.</strong> La atención se brinda por el correo de contacto del punto 13, en días hábiles.
        No se ofrece un tiempo de respuesta comprometido ni atención telefónica permanente. Los reportes que
        impidan operar la plataforma se atienden con prioridad.
    </p>

    <h2 id="terminos-cambios" class="fp-legal-titulo">{{ $titulo('terminos-cambios') }}</h2>
    <p>
        Las modificaciones a estos términos se publicarán en
        <a href="{{ route('terminos') }}" class="fp-enlace break-all">{{ route('terminos') }}</a> con número de
        versión y fecha, y se solicitará su aceptación dentro de la plataforma. Quien no acepte la nueva versión
        no podrá continuar utilizando el servicio y puede solicitar la baja conforme al punto 4. Las aceptaciones
        de versiones anteriores se conservan con el número de versión correspondiente.
    </p>

    <h2 id="terminos-ley" class="fp-legal-titulo">{{ $titulo('terminos-ley') }}</h2>
    <p>
        Estos términos se rigen por las leyes federales de los Estados Unidos Mexicanos. Para la interpretación y
        cumplimiento, las partes se someten a
        @if (filled($jurisdiccion))
            {{ $jurisdiccion }},
        @else
            los tribunales competentes que correspondan conforme a la ley,
        @endif
        renunciando a cualquier otro fuero que pudiera corresponderles, sin perjuicio de los derechos que la
        legislación de protección al consumidor otorgue a quien tenga ese carácter y de su facultad de acudir
        ante la Procuraduría Federal del Consumidor.
    </p>
    <p>
        Si alguna disposición de estos términos se declara nula o inaplicable, las restantes conservarán plena
        validez.
    </p>

    <h2 id="terminos-contacto" class="fp-legal-titulo">{{ $titulo('terminos-contacto') }}</h2>
    <p>Dudas, aclaraciones, bajas y solicitudes: <a href="mailto:{{ $correo }}" class="fp-enlace">{{ $correo }}</a>.</p>

    <p class="text-xs text-slate-600">Términos y condiciones · Versión {{ \App\Support\DocumentosLegales::version('terminos_condiciones') }} · Última actualización: {{ \App\Support\DocumentosLegales::fecha('terminos_condiciones') }}</p>
</div>
