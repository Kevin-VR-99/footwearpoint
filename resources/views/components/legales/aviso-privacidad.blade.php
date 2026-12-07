{{--
    Aviso de privacidad integral (TG-322, K23). Borrador alineado al sistema;
    pasará por revisión jurídica antes de darse por definitivo.

    Lo usan la pantalla de aceptar documentos (auth.aceptar-legales) y la
    página pública /aviso-privacidad. Referencia: LFPDPPP (DOF 20/03/2025,
    última reforma DOF 14/11/2025), arts. 2 fr. XV, 14, 15, 19, 20, 28, 29, 31
    y 36, verificados en diputados.gob.mx el 11/11/2026.

    Reglas para editarlo:
    - Solo datos, finalidades y proveedores que existen en el código o en la
      configuración. Lo que no se ha comprobado no va aquí, va en el PR.
    - Los datos que el equipo no ha definido (domicilio, quién atiende ARCO)
      salen de config/legal.php; si faltan se muestra un texto neutro.
    - Los ids de las secciones llevan el prefijo «aviso-» porque la pantalla
      de aceptar muestra este parcial junto al de términos.

    v1.9 (revisión antes de volver a presentar el documento):
    - La IP de las acciones hechas desde la aplicación se declara: la
      auditoría la guarda igual que en el panel (pagos, cambios de perfil,
      solicitudes de cambio). Antes la tabla solo decía «en el panel».
    - Los límites de intentos (inicio de sesión, restablecer contraseña y
      solicitud de alta) guardan cuenta e IP en caché hasta 90 días
      (LimiteIntentosLogin::SEGUNDOS_DE_MEMORIA). Se declaran con su plazo y
      sale la frase «el inicio de sesión desde la app no registra IP», que
      era falsa para los intentos fallidos.
    - Respaldos: el sistema los comprime pero no los cifra; los cifra el
      proveedor (R2). Se dice así.
    - Menos explicación: fuera la definición de cada derecho ARCO, la
      contraseña explicada dos veces, el razonamiento de por qué el mapa no
      es encargo, las cabeceras HTTP y la mayoría de las negritas.

    v1.8 (revisión de Ailton):
    - Fuera el registro de uso, de la tabla del punto 2 y de los plazos del
      punto 4. Ya no se declara porque ya no se recoge: Métricas, la única
      pantalla que lo leía, se eliminó, y un dato que nadie consulta no se
      puede justificar. El middleware MarcarActividad y las dos tablas se
      fueron con él.
    - El registro de sesiones y de acciones del panel, que sí incluye IP,
      estrena plazo: 12 meses, los mismos que borra auditorias:limpiar. Antes
      no lo borraba nadie y el punto 4 no le ponía plazo, así que «¿cuánto
      guardan las IP?» no tenía respuesta. La aceptación legal queda fuera de
      esa purga a propósito: es la prueba de quién aceptó qué versión.
    - Fuera los patrones de IA que señalaron los evaluadores: el documento ya
      no le narra al lector lo que la tabla dice («cuatro registros… los tres
      primeros»), ni le explica lo que implica un cifrado irreversible o una
      confirmación por correo, ni justifica sus decisiones de diseño. El
      motivo de que no haya bloqueo permanente (si lo hubiera, cualquiera
      dejaría una cuenta inaccesible desde su propia red fallando adrede)
      vive en LimiteIntentosLogin, no aquí. Se conserva «Entre ellas» en el
      punto 10: avisa que la lista de medidas no es exhaustiva, y eso sí
      protege.
    v1.7: lo de abajo, que se publicó con los patrones de IA todavía dentro;
    por eso la limpieza va como 1.8 y no se reescribe su huella.
    - El punto 4 deja de ser «Registro de actividad» y es solo «Conservación
      de los datos»: una lista de plazos, con los de la 1.6 dentro. El
      registro de uso sigue declarado porque el sistema lo guarda de verdad
      (ActividadDiaria y el middleware MarcarActividad, que sigue enganchado
      a «web» y a «api» aunque Métricas ya no tenga ruta).
    - Sin números de artículo en el texto visible. La ley se nombra (LFPDPPP)
      y el contenido del artículo se explica, pero no se cita su número: así
      no se discute el número en lugar del fondo. El mapa de artículos se
      queda arriba, en este comentario, para poder responderlo si lo piden.
      Las fechas del DOF SÍ se quedan a la vista: hay dos LFPDPPP (2010 y
      2025) y son lo que prueba que se cita la vigente. Tampoco se dice «en
      cumplimiento»: el documento no afirma cumplir la ley mientras no pase
      revisión jurídica, y eso lo cuida AvisoPrivacidadTG322Test.
    - Punto 10: el límite de intentos de sesión queda descrito completo
      (cuántos, cuánto bloquea, qué pasa si se vuelve a fallar y el aviso por
      correo), conforme a App\Services\Auth\LimiteIntentosLogin. Lo cuida
      AvisoSeguridadTG274Test.

    v1.6 (PR #385, Kevin): la información se borra 60 días después de la baja
    o tras 12 meses sin pagar. Esos plazos se conservan tal cual.

    v1.5 (evaluación Sprint 5):
    - La dirección IP se trata en un solo lugar, el punto 2, con la tabla de
      qué registro la guarda y cuál no. Antes se mencionaba suelta en el punto
      2 y se negaba en el punto 4, y se leía como contradicción.
    - Fuera «conciliar los pagos» de las finalidades.
    - Seguridad: apartado concreto y extenso, sin apoyarse en el módulo de
      auditoría, que está en reestructuración.
    - Registro: se cambió el tuteo por «usted» y se quitaron las
      explicaciones de cortesía.
--}}
@php
    $correo = config('legal.correo_contacto');
    $domicilio = config('legal.domicilio_responsable');
    $arco = config('legal.contacto_arco');

    $secciones = [
        'aviso-responsable'   => 'Responsables del tratamiento',
        'aviso-datos'         => 'Datos personales que se tratan',
        'aviso-finalidades'   => 'Finalidades del tratamiento',
        'aviso-conservacion'  => 'Conservación de los datos',
        'aviso-tienda'        => 'Tienda pública y mapa',
        'aviso-cookies'       => 'Cookies y datos en su dispositivo',
        'aviso-proveedores'   => 'Encargados y transferencias',
        'aviso-arco'          => 'Derechos ARCO',
        'aviso-limitar'       => 'Revocación del consentimiento y limitación de uso',
        'aviso-seguridad'     => 'Medidas de seguridad',
        'aviso-cambios'       => 'Cambios a este aviso',
        'aviso-autoridad'     => 'Autoridad',
    ];
    $numero = array_flip(array_keys($secciones));
    $titulo = fn (string $id) => ($numero[$id] + 1).'. '.$secciones[$id];
@endphp
<div class="fp-legal space-y-4 text-slate-700 leading-relaxed">
    <p>
        Aviso de privacidad integral de <strong>FootwearPoint</strong>, emitido conforme a la
        <strong>Ley Federal de Protección de Datos Personales en Posesión de los Particulares</strong>
        (LFPDPPP), publicada en el Diario Oficial de la Federación el 20 de marzo de 2025, con última reforma
        del 14 de noviembre de 2025.
    </p>

    <nav aria-labelledby="aviso-indice-titulo" class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 id="aviso-indice-titulo" class="text-sm font-semibold text-fp-sidebar">Contenido</h2>
        <ol class="mt-2 grid gap-x-6 sm:grid-cols-2">
            @foreach ($secciones as $id => $nombre)
                <li>
                    <a href="#{{ $id }}" class="fp-enlace inline-block py-1.5">{{ $loop->iteration }}. {{ $nombre }}</a>
                </li>
            @endforeach
        </ol>
    </nav>

    <h2 id="aviso-responsable" class="fp-legal-titulo">{{ $titulo('aviso-responsable') }}</h2>
    <p>El tratamiento de datos en la plataforma corresponde a dos responsables distintos:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li>
            <strong>FootwearPoint</strong>, responsable de los datos con los que opera la plataforma: solicitudes
            de alta y cuentas de las distribuidoras, inicio de sesión de todas las cuentas, aceptación de los
            documentos legales y medidas de seguridad.
        </li>
        <li>
            <strong>Cada distribuidora</strong>, que es un negocio independiente, responsable de los datos de sus
            clientes mayoristas, sus clientes directos y su personal. FootwearPoint trata esos datos como
            encargado, únicamente para prestarle el servicio, bajo sus instrucciones y separados de los de las
            demás distribuidoras.
        </li>
    </ul>
    <p>
        Las solicitudes relativas a datos capturados por una distribuidora se dirigen a ella. Si se presentan ante
        FootwearPoint, se canalizan al responsable que corresponda.
    </p>
    <p>
        @if (filled($domicilio))
            Domicilio del responsable: {{ $domicilio }}.
        @else
            El domicilio del responsable se proporciona a solicitud, por el correo de contacto.
        @endif
        Correo de contacto: <a href="mailto:{{ $correo }}" class="fp-enlace">{{ $correo }}</a>.
    </p>

    <h2 id="aviso-datos" class="fp-legal-titulo">{{ $titulo('aviso-datos') }}</h2>
    <p>Según el tipo de cuenta y el uso de la plataforma, se tratan los datos siguientes:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Cualquier cuenta:</strong> nombre, correo electrónico, teléfono, contraseña, rol, permisos, estado de la cuenta y fotografía de perfil opcional, que puede cargarse desde el panel o desde la aplicación móvil.</li>
        <li><strong>Distribuidoras:</strong> nombre comercial, razón social, RFC, teléfono y si corresponde a WhatsApp, correo, dirección y horario públicos, logotipo, sucursales con dirección y teléfono, plan contratado, cuenta de Mercado Pago vinculada y, cuando aceptan transferencias, banco, CLABE y titular de la cuenta.</li>
        <li><strong>Personal de la distribuidora:</strong> nombre, correo, teléfono, dirección, fotografía, puesto y permisos.</li>
        <li><strong>Clientes mayoristas:</strong> nombre, correo, teléfono, fotografía, número de cliente y distribuidoras con las que operan. En la aplicación móvil pueden registrar nombre, teléfono y operaciones de sus propios clientes.</li>
        <li><strong>Clientes directos:</strong> nombre, correo, teléfono, fotografía, dirección de contacto y las notas que agregue la distribuidora.</li>
        <li><strong>Operación:</strong> pedidos, anticipos, saldos, pagos, vales, cambios, devoluciones, entregas, recolecciones en sucursal y ventas registradas en sucursal.</li>
        <li><strong>Pagos:</strong> los pagos en línea se procesan en Mercado Pago. FootwearPoint no recibe números de tarjeta; solo el identificador, el monto, el estado y la fecha de la operación. De los pagos por transferencia se conserva el comprobante cargado, que solo pueden consultar quien lo subió y la distribuidora del pedido.</li>
    </ul>

    <p class="pt-1"><strong>Registros técnicos y dirección IP:</strong></p>
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <caption class="sr-only">Registros técnicos y tratamiento de la dirección IP</caption>
            <thead>
                <tr class="border-b border-slate-200 text-fp-sidebar">
                    <th scope="col" class="py-1.5 pr-4 font-semibold">Registro</th>
                    <th scope="col" class="py-1.5 pr-4 font-semibold">Contenido</th>
                    <th scope="col" class="py-1.5 font-semibold">Dirección IP</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Sesión en el sitio web</td><td class="py-1.5 pr-4">Inicio y cierre de sesión, navegador</td><td class="py-1.5">Sí</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Sesión en la aplicación móvil</td><td class="py-1.5 pr-4">Inicio y cierre de sesión</td><td class="py-1.5">No</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Acciones realizadas en el panel o en la aplicación</td><td class="py-1.5 pr-4">Cuenta, acción y fecha</td><td class="py-1.5">Sí</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Aceptación de documentos legales</td><td class="py-1.5 pr-4">Versión aceptada y fecha</td><td class="py-1.5">Sí</td></tr>
                <tr><td class="py-1.5 pr-4">Límites de intentos</td><td class="py-1.5 pr-4">Intentos fallidos de inicio de sesión, solicitudes de restablecimiento de contraseña y solicitudes de alta</td><td class="py-1.5">Sí</td></tr>
            </tbody>
        </table>
    </div>
    <p>Para el envío de notificaciones push se trata además el identificador del dispositivo móvil.</p>

    <p>
        No se tratan datos personales sensibles. Se solicita no incorporarlos en notas, fotografías ni comentarios
        dentro de la plataforma.
    </p>

    <h2 id="aviso-finalidades" class="fp-legal-titulo">{{ $titulo('aviso-finalidades') }}</h2>
    <p><strong>Finalidades necesarias para la prestación del servicio:</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Cuentas:</strong> creación, verificación y administración de la cuenta, inicio de sesión, cambio y recuperación de contraseña y confirmación de cambios de correo o teléfono.</li>
        <li><strong>Pedidos:</strong> registro y seguimiento de pedidos hasta su entrega o recolección, y control de anticipos, saldos, vales, cambios y devoluciones.</li>
        <li><strong>Pagos:</strong> cobro de anticipos, saldos y de la mensualidad de las distribuidoras a través de Mercado Pago; en los pagos por transferencia, mostrar los datos bancarios de la distribuidora a quien debe pagar y conservar el comprobante para su verificación.</li>
        <li><strong>Catálogo:</strong> publicación de los productos de cada distribuidora, con fotografías, precios y tallas, en el panel, la aplicación y su tienda pública.</li>
        <li><strong>Aplicación móvil:</strong> consulta de catálogo, pedidos y vales, y envío de avisos por notificación push, bandeja de la aplicación y correo electrónico.</li>
        <li><strong>Atención:</strong> dudas, aclaraciones y solicitudes de derechos ARCO.</li>
        <li><strong>Seguridad:</strong> prevención de accesos no autorizados y de uso indebido de la plataforma.</li>
        <li><strong>Obligaciones legales:</strong> cumplimiento de las disposiciones aplicables y atención de requerimientos de autoridad competente.</li>
    </ul>
    <p>
        <strong>Finalidades secundarias:</strong> no hay. Los datos no se utilizan con fines de mercadotecnia,
        publicidad ni prospección comercial; una finalidad de ese tipo requeriría una nueva versión de este aviso y
        el consentimiento del titular.
    </p>

    <h2 id="aviso-conservacion" class="fp-legal-titulo">{{ $titulo('aviso-conservacion') }}</h2>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Datos de la cuenta y de la operación:</strong> mientras la cuenta exista.</li>
        <li><strong>Tras la baja de una distribuidora:</strong> su información se elimina 60 días después de registrada la baja. En ese plazo puede pedirse una copia por el correo de contacto, y antes de que concluya se avisa por correo.</li>
        <li><strong>Por falta de pago prolongada:</strong> si la mensualidad no se cubre durante 12 meses, la información también se elimina, con aviso previo por correo. Cubrir la mensualidad antes de esa fecha evita la eliminación.</li>
        <li><strong>En los dos casos</strong> solo se conservan los datos que exijan las disposiciones aplicables, como el registro de los pagos de la mensualidad.</li>
        <li><strong>Registro de sesiones y de acciones en el panel y en la aplicación:</strong> incluye la dirección IP y se conserva 12 meses, contados desde cada registro; después se elimina de forma automática.</li>
        <li><strong>Sesión abierta en el sitio web:</strong> la dirección IP y el navegador se conservan mientras la sesión esté activa.</li>
        <li><strong>Límites de intentos:</strong> la cuenta o el formulario y la dirección IP se eliminan de forma automática, a más tardar 90 días después del último bloqueo.</li>
        <li><strong>Registro de aceptación de este aviso y de los Términos y condiciones:</strong> mientras la cuenta exista y, tras su eliminación, el tiempo que exijan las disposiciones aplicables.</li>
        <li><strong>Copias de respaldo:</strong> 30 días; después se eliminan de forma automática.</li>
    </ul>

    <h2 id="aviso-tienda" class="fp-legal-titulo">{{ $titulo('aviso-tienda') }}</h2>
    <p>
        Cada distribuidora puede publicar una tienda con su nombre, dirección, teléfono o WhatsApp, horario y
        productos. Esa información corresponde al negocio y su publicación la decide la distribuidora.
    </p>
    <p>
        La tienda puede incluir un mapa de Google Maps. El mapa no se carga de forma automática: en su lugar se
        muestra un aviso con un botón, y el navegador no establece conexión con Google hasta que el usuario lo
        autoriza. Autorizado el mapa, Google recibe la dirección IP del visitante y puede utilizar sus propias
        cookies conforme a su aviso de privacidad. Los botones de ruta y de apertura en Google son enlaces y solo
        actúan al pulsarlos. La autorización puede retirarse en cualquier momento desde «Preferencias de cookies»,
        al pie de la página.
    </p>

    <h2 id="aviso-cookies" class="fp-legal-titulo">{{ $titulo('aviso-cookies') }}</h2>
    <p>
        El sitio utiliza solo cookies técnicas: la de sesión, la de seguridad de los formularios, una de
        permanencia de sesión en el panel de las distribuidoras y una que conserva la autorización de contenido de
        terceros, con vigencia de seis meses, modificable desde «Preferencias de cookies». No se utilizan cookies
        de analítica, publicidad ni rastreo.
    </p>
    <p>
        El navegador guarda además una copia de los archivos del sitio y de la página de inicio, sin datos
        personales. La aplicación móvil guarda la sesión en el almacenamiento seguro del dispositivo y las
        fotografías de productos en memoria temporal.
    </p>

    <h2 id="aviso-proveedores" class="fp-legal-titulo">{{ $titulo('aviso-proveedores') }}</h2>
    <p>
        Los datos personales no se venden ni se rentan. La plataforma se apoya en los siguientes encargados, que
        tratan datos por cuenta de FootwearPoint y en algunos casos operan fuera de México:
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Railway:</strong> servidores y base de datos.</li>
        <li><strong>Cloudflare R2:</strong> almacenamiento de fotografías, logotipos, catálogos, exportaciones, respaldos y comprobantes de transferencia.</li>
        <li><strong>Google:</strong> correo del sistema (Gmail) y notificaciones push (Firebase Cloud Messaging), que recibe el identificador del dispositivo y el texto del aviso.</li>
        <li><strong>Anthropic:</strong> lectura de catálogos de fábrica para la importación de productos. Recibe el catálogo, no datos personales.</li>
    </ul>
    <p>
        Google Maps no es un encargado: al autorizar el mapa, el navegador del visitante se conecta directamente
        con Google, y FootwearPoint no interviene en esa conexión ni recibe información derivada de ella.
    </p>
    <p>
        Se comunican a <strong>Mercado Pago</strong> el monto y la referencia de cada cobro, y a la distribuidora
        con la que se opera los datos necesarios para atender la operación. Estas comunicaciones son necesarias
        para la relación con el titular y no requieren su consentimiento. También se comunicarán datos cuando lo
        exija la ley o una autoridad competente. No se realizan otras transferencias.
    </p>

    <h2 id="aviso-arco" class="fp-legal-titulo">{{ $titulo('aviso-arco') }}</h2>
    <p>
        El titular puede ejercer sus derechos de acceso, rectificación, cancelación y oposición (ARCO). El nombre,
        el teléfono, el correo y la fotografía pueden corregirse directamente desde el perfil, en el panel o en la
        aplicación.
    </p>
    <p>
        Para lo demás, la solicitud se envía a <a href="mailto:{{ $correo }}" class="fp-enlace">{{ $correo }}</a>@if (filled($arco)), dirigida a {{ $arco }}@endif,
        y debe contener, conforme a la LFPDPPP:
    </p>
    <ol class="list-[lower-alpha] pl-5 space-y-1">
        <li>nombre del titular y medio para comunicarle la respuesta;</li>
        <li>documento que acredite su identidad o, en su caso, la identidad y representación de su apoderado;</li>
        <li>derecho que se ejerce o solicitud concreta;</li>
        <li>descripción de los datos de que se trate, salvo en las solicitudes de acceso, y</li>
        <li>cualquier elemento que facilite su localización. Tratándose de rectificación, deberá indicarse la modificación solicitada y aportarse la documentación que la sustente.</li>
    </ol>
    <p>
        La respuesta se emitirá dentro de los plazos previstos en la LFPDPPP. Cuando los datos hayan sido
        capturados por una distribuidora para su propia operación, se informará al titular que la solicitud
        corresponde a ese responsable.
    </p>

    <h2 id="aviso-limitar" class="fp-legal-titulo">{{ $titulo('aviso-limitar') }}</h2>
    <p>
        El consentimiento puede revocarse, y puede solicitarse la limitación del uso o divulgación de los datos,
        por el mismo correo y con los mismos requisitos del punto anterior. Los datos que la ley obliga a conservar
        no pueden suprimirse de inmediato, y revocar el consentimiento para una finalidad necesaria puede impedir
        el uso de la plataforma.
    </p>
    <p>
        Sin necesidad de solicitud, las notificaciones push pueden desactivarse desde los ajustes del
        dispositivo, sin que ello afecte los avisos de la bandeja de la aplicación; la autorización de contenido
        de terceros puede modificarse desde «Preferencias de cookies», y las cookies pueden eliminarse desde el
        navegador.
    </p>

    <h2 id="aviso-seguridad" class="fp-legal-titulo">{{ $titulo('aviso-seguridad') }}</h2>
    <p>
        FootwearPoint aplica medidas de seguridad administrativas, técnicas y físicas para proteger los datos
        personales contra daño, pérdida, alteración, destrucción o uso, acceso o tratamiento no autorizados. Entre
        ellas:
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Las contraseñas se guardan transformadas de forma irreversible (hash), nunca en texto claro. Deben tener al menos ocho caracteres, con letras y números, y se rechazan las de uso común y las secuencias previsibles.</li>
        <li>
            Se permiten cinco intentos fallidos de inicio de sesión por cuenta y origen de conexión (dirección IP).
            Al quinto, el acceso a esa cuenta desde ese origen queda bloqueado cinco minutos, en el panel y en la
            aplicación, aun con la contraseña correcta. Si al terminar la espera se vuelven a agotar los intentos,
            el bloqueo dura más: cinco minutos, treinta minutos, doce horas, un día, siete días y treinta días, y
            después treinta días por cada bloqueo. La serie se reinicia con un inicio de sesión correcto o tras
            noventa días sin bloqueos nuevos. No existe bloqueo permanente. Cada vez que empieza un bloqueo se
            envía un correo a la cuenta afectada, y la contraseña puede restablecerse durante la espera.
        </li>
        <li>El cambio de contraseña cierra las sesiones abiertas en los demás dispositivos, y el cambio de correo o de teléfono se confirma con un enlace enviado a ese medio.</li>
        <li>El panel web es solo para el personal de las distribuidoras y la administración de la plataforma; los clientes mayoristas y directos usan la aplicación móvil.</li>
        <li>Los datos de cada distribuidora están separados de los de las demás, y dentro de cada una el acceso depende de los roles y permisos que asigna su administrador.</li>
        <li>Toda la comunicación con la plataforma viaja cifrada (HTTPS). Las credenciales de cobro de las distribuidoras se guardan cifradas.</li>
        <li>Se hace un respaldo diario de la base de datos en un almacenamiento privado, cifrado por el proveedor, y se borra a los 30 días.</li>
        <li>Se registran los accesos y las acciones conforme al punto 2, para detectar accesos indebidos.</li>
        <li>El personal con acceso a la plataforma está obligado a confidencialidad, y los proveedores del punto 7 tratan los datos solo conforme a las instrucciones de FootwearPoint.</li>
    </ul>
    <p>
        Si ocurre una vulneración que afecte de forma significativa los derechos patrimoniales o morales de los
        titulares, FootwearPoint la informará sin dilación a los afectados, como lo exige la LFPDPPP.
    </p>

    <h2 id="aviso-cambios" class="fp-legal-titulo">{{ $titulo('aviso-cambios') }}</h2>
    <p>
        Las modificaciones a este aviso se publicarán en <a href="{{ route('aviso-privacidad') }}" class="fp-enlace break-all">{{ route('aviso-privacidad') }}</a>
        con número de versión y fecha nuevos, y se solicitará su aceptación dentro de la plataforma. Las
        aceptaciones de versiones anteriores se conservan con su número de versión.
    </p>

    <h2 id="aviso-autoridad" class="fp-legal-titulo">{{ $titulo('aviso-autoridad') }}</h2>
    <p>
        El titular que considere vulnerado su derecho a la protección de datos personales puede acudir ante la
        autoridad competente, que conforme a la LFPDPPP es la <strong>Secretaría Anticorrupción y Buen Gobierno</strong>.
    </p>

    <p class="text-xs text-slate-600">Aviso de privacidad · Versión {{ \App\Support\DocumentosLegales::version('aviso_privacidad') }} · Última actualización: {{ \App\Support\DocumentosLegales::fecha('aviso_privacidad') }}</p>
</div>
