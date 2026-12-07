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
            <strong>encargado</strong>, únicamente
            para prestarle el servicio, bajo sus instrucciones y con separación lógica respecto de las demás
            distribuidoras.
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
        <li><strong>Cualquier cuenta:</strong> nombre, correo electrónico, teléfono, contraseña, rol, permisos, estado de la cuenta y fotografía de perfil opcional, que puede cargarse desde el panel o desde la aplicación móvil. La contraseña se almacena con un algoritmo de cifrado unidireccional y no es recuperable, ni siquiera por FootwearPoint.</li>
        <li><strong>Distribuidoras:</strong> nombre comercial, razón social, RFC, teléfono y si corresponde a WhatsApp, correo, dirección y horario públicos, logotipo, sucursales con dirección y teléfono, plan contratado, cuenta de Mercado Pago vinculada y, cuando aceptan transferencias, banco, CLABE y titular de la cuenta.</li>
        <li><strong>Personal de la distribuidora:</strong> nombre, correo, teléfono, dirección, fotografía, puesto y permisos.</li>
        <li><strong>Clientes mayoristas:</strong> nombre, correo, teléfono, fotografía, número de cliente y distribuidoras con las que operan. En la aplicación móvil pueden registrar nombre, teléfono y operaciones de sus propios clientes.</li>
        <li><strong>Clientes directos:</strong> nombre, correo, teléfono, fotografía, dirección de contacto y las notas que agregue la distribuidora.</li>
        <li><strong>Operación:</strong> pedidos, anticipos, saldos, pagos, vales, cambios, devoluciones, entregas, recolecciones en sucursal y ventas registradas en sucursal.</li>
        <li><strong>Pagos:</strong> los pagos en línea se procesan en <strong>Mercado Pago</strong>. FootwearPoint <strong>no recibe ni almacena números de tarjeta</strong>; recibe únicamente el resultado de la operación: identificador, monto, estado y fecha. En los pagos por transferencia se conserva el comprobante cargado, su nombre de archivo y la cuenta que lo cargó, accesible solo para quien lo subió y para la distribuidora del pedido.</li>
    </ul>

    <p class="pt-1"><strong>Datos técnicos y dirección IP.</strong> Registros que genera la plataforma:</p>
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
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Aceptación de documentos legales</td><td class="py-1.5 pr-4">Versión aceptada y fecha</td><td class="py-1.5">Sí</td></tr>
                <tr><td class="py-1.5 pr-4">Acciones realizadas en el panel</td><td class="py-1.5 pr-4">Cuenta, acción y fecha</td><td class="py-1.5">Sí</td></tr>
            </tbody>
        </table>
    </div>
    <p>
        Se trata también el identificador del dispositivo móvil, para el envío de notificaciones push.
        El inicio de sesión desde la aplicación móvil no registra dirección IP.
    </p>

    <p>
        <strong>No se tratan datos personales sensibles.</strong> Se solicita no incorporarlos en notas,
        fotografías ni comentarios dentro de la plataforma.
    </p>

    <h2 id="aviso-finalidades" class="fp-legal-titulo">{{ $titulo('aviso-finalidades') }}</h2>
    <p><strong>Finalidades necesarias para la prestación del servicio:</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Cuentas:</strong> creación, verificación y administración de la cuenta, inicio de sesión, cambio y recuperación de contraseña y confirmación de cambios de correo o teléfono.</li>
        <li><strong>Pedidos:</strong> registro y seguimiento de pedidos hasta su entrega o recolección, y control de anticipos, saldos, vales, cambios y devoluciones.</li>
        <li><strong>Pagos:</strong> cobro de anticipos, saldos y de la mensualidad de las distribuidoras a través de Mercado Pago. En los pagos por transferencia, mostrar a quien debe pagar los datos bancarios de la distribuidora y conservar el comprobante para su verificación. El importe se transfiere directamente del banco del pagador al de la distribuidora; FootwearPoint no lo recibe ni lo custodia.</li>
        <li><strong>Catálogo:</strong> publicación de los productos de cada distribuidora, con fotografías, precios y tallas, en el panel, la aplicación y su tienda pública.</li>
        <li><strong>Aplicación móvil:</strong> consulta de catálogo, pedidos y vales, y envío de avisos por notificación push, bandeja de la aplicación y correo electrónico.</li>
        <li><strong>Atención:</strong> dudas, aclaraciones y solicitudes de derechos ARCO.</li>
        <li><strong>Seguridad:</strong> prevención de accesos no autorizados y de uso indebido de la plataforma, conforme al punto 10.</li>
        <li><strong>Obligaciones legales:</strong> cumplimiento de las disposiciones aplicables y atención de requerimientos de autoridad competente.</li>
    </ul>
    <p>
        <strong>Finalidades secundarias:</strong> los datos no se utilizan con fines de mercadotecnia, publicidad
        ni prospección comercial. Cualquier finalidad de esa naturaleza se incorporaría en una nueva versión de
        este aviso, previo consentimiento del titular.
    </p>

    <h2 id="aviso-conservacion" class="fp-legal-titulo">{{ $titulo('aviso-conservacion') }}</h2>
    <p>Plazos de conservación:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Datos de la cuenta y de la operación:</strong> mientras la cuenta exista.</li>
        <li><strong>Tras la baja de una distribuidora:</strong> su información se elimina <strong>60 días</strong> después de registrada la baja. En ese plazo puede pedirse una copia por el correo de contacto, y antes de que concluya se avisa por correo.</li>
        <li><strong>Por falta de pago prolongada:</strong> si la mensualidad no se cubre durante <strong>12 meses</strong>, la información también se elimina, con aviso previo por correo. Cubrir la mensualidad antes de esa fecha evita la eliminación.</li>
        <li><strong>En los dos casos</strong> solo se conservan los datos que exijan las disposiciones aplicables, como el registro de los pagos de la mensualidad.</li>
        <li><strong>Registro de sesiones y de acciones en el panel:</strong> incluye la dirección IP y se conserva <strong>12 meses</strong>, contados desde cada registro. Cumplido el plazo se elimina de forma automática.</li>
        <li><strong>Registro de aceptación de este aviso y de los Términos y condiciones:</strong> se conserva mientras la cuenta exista y, tras su eliminación, el tiempo que exijan las disposiciones aplicables. Es la constancia de qué versión aceptó cada titular y en qué fecha.</li>
        <li><strong>Copias de respaldo:</strong> se conservan <strong>30 días</strong> y se eliminan de forma automática.</li>
    </ul>

    <h2 id="aviso-tienda" class="fp-legal-titulo">{{ $titulo('aviso-tienda') }}</h2>
    <p>
        Cada distribuidora puede publicar una tienda con su nombre, dirección, teléfono o WhatsApp, horario y
        productos. Esa información corresponde al negocio y su publicación la decide la distribuidora.
    </p>
    <p>
        La tienda puede incluir un <strong>mapa de Google Maps</strong>. <strong>El mapa no se carga de forma
        automática:</strong> en su lugar se muestra un aviso con un botón, y el navegador no establece conexión
        con Google hasta que el usuario lo autoriza. Autorizado el mapa, Google recibe la dirección IP del
        visitante y puede utilizar sus propias cookies conforme a su aviso de privacidad. FootwearPoint no recibe
        datos a través del mapa. Los botones de ruta y de apertura en Google son enlaces y solo actúan al
        pulsarlos. La autorización puede retirarse en cualquier momento desde «Preferencias de cookies», al pie
        de la página.
    </p>

    <h2 id="aviso-cookies" class="fp-legal-titulo">{{ $titulo('aviso-cookies') }}</h2>
    <p>
        El sitio utiliza exclusivamente <strong>cookies técnicas</strong>: la de sesión, la de protección contra
        falsificación de peticiones (CSRF), una de permanencia de sesión en el panel de las distribuidoras y una
        que conserva la autorización de contenido de terceros, con vigencia de seis meses, modificable desde
        «Preferencias de cookies». <strong>No se utilizan cookies de analítica, publicidad ni rastreo.</strong>
        La eliminación de las cookies desde el navegador obliga a iniciar sesión de nuevo y restablece la
        pregunta sobre contenido de terceros.
    </p>
    <p>
        El sitio almacena en el navegador una copia de los archivos estáticos y de la página de inicio sin datos
        personales, con fines de rendimiento. La aplicación móvil almacena la sesión en el almacenamiento seguro
        del dispositivo y las fotografías de productos en memoria temporal.
    </p>

    <h2 id="aviso-proveedores" class="fp-legal-titulo">{{ $titulo('aviso-proveedores') }}</h2>
    <p>
        <strong>Los datos personales no se venden ni se rentan.</strong> La plataforma se apoya en los siguientes
        encargados, que tratan datos por cuenta de FootwearPoint y que en algunos casos operan fuera de México:
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Railway:</strong> servidores y base de datos.</li>
        <li><strong>Cloudflare R2:</strong> almacenamiento de fotografías, logotipos, catálogos, exportaciones, respaldos y comprobantes de transferencia.</li>
        <li><strong>Google:</strong> envío de correo del sistema (Gmail) y de notificaciones push (Firebase Cloud Messaging), que recibe el identificador del dispositivo y el texto del aviso.</li>
        <li><strong>Anthropic:</strong> lectura asistida de catálogos de fábrica para la importación de productos. Recibe el catálogo y las fotografías de los productos; no recibe datos personales.</li>
    </ul>
    <p>
        <strong>El mapa de Google Maps no constituye un encargo.</strong> Al autorizarlo, el navegador del
        visitante se conecta directamente con Google, que recibe su dirección IP. FootwearPoint no interviene en
        esa conexión ni recibe información derivada de ella.
    </p>
    <p>
        Para el cobro, el monto y la referencia de la operación se comunican a <strong>Mercado Pago</strong>, que
        trata los datos capturados en su sitio conforme a su propio aviso de privacidad. Esa comunicación, y la
        que se realiza con la distribuidora con la que se opera, resultan necesarias para el cumplimiento de la
        relación jurídica con el titular y, conforme a la LFPDPPP, no requieren su consentimiento.
        También se comunicarán datos cuando lo exija una disposición legal o una autoridad competente. No se
        realizan otras transferencias que requieran consentimiento.
    </p>

    <h2 id="aviso-arco" class="fp-legal-titulo">{{ $titulo('aviso-arco') }}</h2>
    <p>
        El titular tiene derecho a <strong>Acceder</strong> a sus datos, <strong>Rectificarlos</strong> cuando
        sean inexactos o incompletos, <strong>Cancelarlos</strong> y <strong>Oponerse</strong> a su tratamiento.
        El nombre, el teléfono, el correo y la fotografía pueden consultarse y corregirse directamente desde el
        perfil, en el panel o en la aplicación.
    </p>
    <p>
        Para los demás supuestos, la solicitud se envía a <a href="mailto:{{ $correo }}" class="fp-enlace">{{ $correo }}</a>@if (filled($arco)), dirigida a {{ $arco }}@endif,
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
        mediante solicitud al mismo correo y con los mismos requisitos del punto anterior. La conservación de
        datos exigida por una obligación legal impide su supresión inmediata. La revocación del consentimiento
        respecto de una finalidad necesaria puede impedir el uso de la plataforma.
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
        personales contra daño, pérdida, alteración, destrucción o uso, acceso o tratamiento no autorizados,
        conforme a la LFPDPPP. Entre ellas:
    </p>

    <p><strong>Acceso a las cuentas</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Las contraseñas se almacenan con un algoritmo de cifrado unidireccional. No se conservan en texto claro ni pueden descifrarse.</li>
        <li>Se exige una longitud mínima de ocho caracteres con letras y números, y se rechazan las contraseñas de uso común y las secuencias previsibles.</li>
        <li>
            <strong>Límite de intentos.</strong> Se permiten <strong>cinco</strong> intentos fallidos de inicio de
            sesión por cuenta y origen de conexión. Al quinto, el acceso a esa cuenta desde ese origen queda
            bloqueado <strong>cinco minutos</strong>, igual en el panel web que en la aplicación móvil. Durante
            la espera no se entra ni con la contraseña correcta.
        </li>
        <li>
            <strong>La espera aumenta con cada bloqueo.</strong> Si al terminar la espera se vuelven a agotar los
            cinco intentos, el bloqueo siguiente dura más: <strong>cinco minutos, treinta minutos, doce horas, un
            día, siete días y treinta días</strong>; de ahí en adelante se mantiene en treinta días por cada
            bloqueo posterior. La serie vuelve a empezar con un inicio de sesión correcto, o cuando pasan
            <strong>noventa días</strong> sin bloqueos nuevos. No existe bloqueo permanente.
        </li>
        <li>
            <strong>Aviso al titular.</strong> Cada vez que empieza un bloqueo se envía un correo a la cuenta
            afectada, con cuántos intentos se agotaron y cuánto dura la espera. El bloqueo no impide restablecer
            la contraseña desde «¿Olvidaste tu contraseña?».
        </li>
        <li>El cambio de contraseña revoca las sesiones abiertas en los demás dispositivos.</li>
        <li>La modificación del correo o del teléfono de una cuenta requiere confirmación mediante un enlace enviado al medio de contacto.</li>
        <li>El acceso al panel web está reservado al personal de las distribuidoras y a la administración de la plataforma; los clientes mayoristas y directos operan desde la aplicación móvil.</li>
    </ul>

    <p><strong>Separación y control de la información</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Los datos de cada distribuidora están separados mediante un filtro aplicado en el origen de las consultas, de forma que una distribuidora no accede a la información de otra aunque conozca un identificador ajeno.</li>
        <li>El acceso dentro de cada distribuidora se rige por roles y permisos asignados por su administrador.</li>
        <li>Las operaciones que afectan saldos, inventario o entregas se validan en el servidor, con independencia de lo que muestre la interfaz.</li>
    </ul>

    <p><strong>Transmisión y almacenamiento</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Toda la comunicación con la plataforma se realiza sobre conexión cifrada (HTTPS), con política estricta de transporte seguro.</li>
        <li>El sitio aplica una política de seguridad de contenido y encabezados que restringen el origen de los recursos, el encuadre de las páginas en sitios de terceros y el acceso del navegador a cámara, micrófono y ubicación.</li>
        <li>Las credenciales de cobro de las distribuidoras se almacenan cifradas. No se almacenan números de tarjeta en ningún punto de la plataforma.</li>
        <li>La sesión de la aplicación móvil se guarda en el almacenamiento cifrado del sistema operativo y se transmite en la cabecera de autorización, nunca en la dirección de la petición.</li>
        <li>Se generan copias de respaldo cifradas, con una conservación de 30 días y eliminación automática posterior.</li>
    </ul>

    <p><strong>Medidas organizativas</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li>El personal con acceso a la plataforma está obligado a confidencialidad.</li>
        <li>Se conservan registros de acceso y de las acciones realizadas en el panel, conforme al punto 2, con la finalidad de detectar accesos indebidos.</li>
        <li>Los proveedores enumerados en el punto 7 están obligados a tratar los datos únicamente conforme a las instrucciones de FootwearPoint.</li>
    </ul>

    <p>
        Ninguna medida de seguridad ofrece protección absoluta. En caso de una vulneración que afecte de forma
        significativa los derechos patrimoniales o morales de los titulares, FootwearPoint lo informará sin
        dilación a los titulares afectados, como lo exige la LFPDPPP, para que puedan tomar las medidas
        correspondientes.
    </p>

    <h2 id="aviso-cambios" class="fp-legal-titulo">{{ $titulo('aviso-cambios') }}</h2>
    <p>
        Las modificaciones a este aviso se publicarán en <a href="{{ route('aviso-privacidad') }}" class="fp-enlace break-all">{{ route('aviso-privacidad') }}</a>
        con número de versión y fecha nuevos, y se solicitará su aceptación dentro de la plataforma. Las
        aceptaciones de versiones anteriores se conservan con el número de versión correspondiente.
    </p>

    <h2 id="aviso-autoridad" class="fp-legal-titulo">{{ $titulo('aviso-autoridad') }}</h2>
    <p>
        El titular que considere vulnerado su derecho a la protección de datos personales puede acudir ante la
        autoridad competente en la materia, que conforme a la LFPDPPP es la
        <strong>Secretaría Anticorrupción y Buen Gobierno</strong>.
    </p>

    <p class="text-xs text-slate-600">Aviso de privacidad · Versión {{ \App\Support\DocumentosLegales::version('aviso_privacidad') }} · Última actualización: {{ \App\Support\DocumentosLegales::fecha('aviso_privacidad') }}</p>
</div>
