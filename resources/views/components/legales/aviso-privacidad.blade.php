
{{--
    Propuesta de actualización 1.10 del aviso de privacidad (base: v1.9).
    Conserva los identificadores, las clases y los datos de configuración.
    Antes de publicar: confirmar domicilio e identidad del responsable,
    proveedores activos y conservación de datos exigida por ley.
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
        Este aviso explica cómo <strong>FootwearPoint</strong> utiliza y protege los datos personales en su sitio web
        y aplicación móvil, así como los derechos de las personas a quienes pertenecen esos datos (titulares). Tiene como referencia la Ley Federal de
        Protección de Datos Personales en Posesión de los Particulares (LFPDPPP), publicada el 20 de marzo de 2025,
        con última reforma del 14 de noviembre de 2025.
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
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>FootwearPoint</strong> es responsable de los datos con los que opera la plataforma: cuentas, solicitudes de alta, suscripciones, accesos, aceptaciones de documentos legales y seguridad del servicio.</li>
        <li><strong>Cada distribuidora</strong> es un negocio independiente y responsable de los datos de sus empleados y clientes que utiliza para sus operaciones. FootwearPoint trata esos datos como encargado, únicamente para prestarle el servicio y siguiendo sus instrucciones.</li>
    </ul>
    <p>
        Las solicitudes relacionadas con la operación de una distribuidora deben dirigirse a ella. Si se reciben en
        FootwearPoint, se canalizarán al responsable correspondiente.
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
    <p>Los datos que se utilizan dependen del tipo de cuenta y de las funciones que se empleen:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Cuentas:</strong> nombre, correo, teléfono, contraseña, rol, permisos, estado y fotografía de perfil opcional, que puede cargarse desde el panel o desde la aplicación móvil.</li>
        <li><strong>Distribuidoras:</strong> nombre comercial, razón social, RFC, datos de contacto, dirección, horario, logotipo, sucursales, plan contratado y cuenta de Mercado Pago vinculada.</li>
        <li><strong>Personal de la distribuidora:</strong> nombre, correo, teléfono, dirección, fotografía, puesto y permisos.</li>
        <li><strong>Clientes mayoristas:</strong> nombre, correo, teléfono, fotografía, número de cliente y distribuidoras con las que operan. También pueden registrar datos de contacto y pedidos de sus propios clientes.</li>
        <li><strong>Clientes directos:</strong> nombre, correo, teléfono, fotografía, dirección de contacto y notas de la distribuidora.</li>
        <li><strong>Operaciones:</strong> pedidos, ventas, anticipos, saldos, pagos, vales, cambios, devoluciones, entregas y movimientos de inventario y caja vinculados con las personas que los realizan.</li>
        <li><strong>Datos financieros:</strong> banco, CLABE y titular de la cuenta para transferencias, comprobantes de transferencia e información de los pagos, como importe, fecha, estado y referencia. Los pagos en línea se procesan en Mercado Pago; FootwearPoint no recibe los números de tarjeta.</li>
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
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Sesión activa en el sitio web</td><td class="py-1.5 pr-4">Cuenta, navegador y última actividad de la sesión</td><td class="py-1.5">Sí</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Historial de sesiones web</td><td class="py-1.5 pr-4">Cuenta, inicio o cierre de sesión, canal y fecha</td><td class="py-1.5">Sí</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Historial de sesiones en la aplicación móvil</td><td class="py-1.5 pr-4">Cuenta, inicio o cierre de sesión, canal y fecha</td><td class="py-1.5">No</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Acciones realizadas en el panel o en la aplicación</td><td class="py-1.5 pr-4">Cuenta, acción, fecha, registro afectado y datos anteriores o nuevos cuando corresponde</td><td class="py-1.5">Cuando está disponible</td></tr>
                <tr class="border-b border-slate-100"><td class="py-1.5 pr-4">Aceptación de documentos legales</td><td class="py-1.5 pr-4">Cuenta, documento, versión y fecha de aceptación</td><td class="py-1.5">Cuando está disponible</td></tr>
                <tr><td class="py-1.5 pr-4">Límites de intentos</td><td class="py-1.5 pr-4">Intentos fallidos de acceso, recuperación de contraseña y solicitudes de alta</td><td class="py-1.5">Sí</td></tr>
            </tbody>
        </table>
    </div>
    <p>Para enviar notificaciones push, también se utiliza un identificador del dispositivo móvil.</p>
    <p>No se solicitan datos personales sensibles. Evite incluirlos en notas, fotografías, comentarios o archivos que cargue a la plataforma.</p>

    <h2 id="aviso-finalidades" class="fp-legal-titulo">{{ $titulo('aviso-finalidades') }}</h2>
    <p><strong>Finalidades necesarias para la prestación del servicio:</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Crear, verificar y administrar cuentas, accesos, roles y permisos.</li>
        <li>Gestionar distribuidoras, clientes, empleados, catálogos, pedidos, inventarios, ventas, caja, cambios y devoluciones.</li>
        <li>Procesar pagos de pedidos y suscripciones, mostrar los datos bancarios necesarios para transferencias y verificar sus comprobantes.</li>
        <li>Publicar la información comercial y los productos que la distribuidora decida mostrar en su tienda pública.</li>
        <li>Generar reportes y exportaciones, enviar avisos sobre las operaciones y atender solicitudes de soporte.</li>
        <li>Proteger las cuentas, registrar accesos y acciones, prevenir el uso indebido y atender obligaciones legales.</li>
    </ul>
    <p>Se solicitará el consentimiento del titular cuando la ley lo requiera, incluido el consentimiento expreso para datos financieros o patrimoniales, salvo las excepciones previstas en la ley.</p>
    <p><strong>Finalidades secundarias:</strong> los datos no se utilizan para publicidad, mercadotecnia ni venta de información. Si se incorpora una nueva finalidad, se informará al titular y se solicitará su consentimiento cuando corresponda.</p>

    <h2 id="aviso-conservacion" class="fp-legal-titulo">{{ $titulo('aviso-conservacion') }}</h2>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Cuentas y operaciones:</strong> se conservan mientras sean necesarias para prestar el servicio y atender las obligaciones aplicables.</li>
        <li><strong>Baja de una distribuidora:</strong> la eliminación automática de su información operativa se programa a los 60 días naturales de registrada la baja. Durante ese plazo puede solicitar una copia por correo. Se envía un aviso siete días antes de la eliminación.</li>
        <li><strong>Falta de pago:</strong> la eliminación automática se programa al cumplirse 12 meses desde el último día pagado. Se envían avisos 30 y 7 días antes; regularizar el pago antes de esa fecha evita la eliminación.</li>
        <li><strong>Registro de sesiones y de acciones en el panel y en la aplicación:</strong> cuando corresponde, incluye la dirección IP y se conserva 12 meses desde cada registro. La limpieza automática elimina los registros que superan ese plazo, incluidos los que permanecen después de una baja.</li>
        <li><strong>Sesiones web:</strong> la IP y el navegador permanecen en el registro de sesión hasta su eliminación al cerrar sesión, depurar sesiones vencidas o eliminar la cuenta.</li>
        <li><strong>Límites de intentos de acceso:</strong> la información utilizada para aplicar los bloqueos se conserva de forma temporal y se elimina a más tardar 90 días después del último bloqueo.</li>
        <li><strong>Aceptaciones legales:</strong> se mantienen las versiones aceptadas mientras existe la cuenta. Cuando se elimina definitivamente una cuenta sin otros vínculos con la plataforma durante la baja de una distribuidora, se eliminan también sus aceptaciones.</li>
        <li><strong>Constancia de eliminación:</strong> al borrar una distribuidora se registra la operación, la información que la identifica y los datos de sus pagos de mensualidad en el historial de acciones, sujeto a la conservación de 12 meses de dicho historial.</li>
        <li><strong>Respaldos:</strong> las copias de seguridad se conservan durante 30 días. Por ello, los datos eliminados del sistema pueden permanecer temporalmente en respaldos anteriores.</li>
    </ul>
    <p>Los plazos de eliminación no sustituyen las obligaciones legales de conservación de información. Las solicitudes de cancelación se atenderán según la ley y las obligaciones que correspondan a cada responsable.</p>

    <h2 id="aviso-tienda" class="fp-legal-titulo">{{ $titulo('aviso-tienda') }}</h2>
    <p>Cada distribuidora decide publicar el nombre, datos de contacto, dirección, horario y productos de su negocio en la tienda pública.</p>
    <p>El mapa de Google Maps solo se carga cuando el visitante lo autoriza. Al hacerlo, el navegador se conecta con Google, que recibe la dirección IP y puede utilizar sus propias cookies. El permiso puede retirarse desde «Preferencias de cookies». Los enlaces a Google Maps abren un servicio externo al pulsarlos.</p>

    <h2 id="aviso-cookies" class="fp-legal-titulo">{{ $titulo('aviso-cookies') }}</h2>
    <p>El sitio utiliza cookies técnicas para mantener la sesión, proteger formularios, recordar el acceso al panel y guardar la autorización de contenido de terceros. Esta última preferencia se conserva seis meses y puede modificarse desde «Preferencias de cookies».</p>
    <p>FootwearPoint no utiliza cookies propias de publicidad, analítica ni rastreo. El navegador conserva temporalmente archivos públicos del sitio para facilitar su carga. La aplicación móvil guarda la sesión en el almacenamiento seguro del dispositivo y las imágenes de productos en memoria temporal.</p>

    <h2 id="aviso-proveedores" class="fp-legal-titulo">{{ $titulo('aviso-proveedores') }}</h2>
    <p>Los datos personales no se venden ni se rentan. Para prestar el servicio se utilizan los siguientes proveedores, algunos de los cuales pueden tratar información fuera de México:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Railway:</strong> alojamiento de la plataforma y su base de datos.</li>
        <li><strong>Cloudflare R2:</strong> almacenamiento de imágenes, catálogos, exportaciones, comprobantes y respaldos.</li>
        <li><strong>Google:</strong> correo electrónico (Gmail) y notificaciones móviles (Firebase Cloud Messaging), mediante los datos necesarios para entregar los mensajes y avisos.</li>
        <li><strong>Anthropic:</strong> procesamiento de catálogos de fábrica mediante inteligencia artificial para importar productos. Los catálogos no deben contener datos personales innecesarios.</li>
    </ul>
    <p>Mercado Pago recibe los datos necesarios para procesar los cobros. La distribuidora con la que opera el usuario recibe la información necesaria para atender sus pedidos y pagos. Google Maps recibe datos directamente del navegador cuando el visitante autoriza el mapa o abre sus enlaces.</p>
    <p>También podrán comunicarse datos a autoridades competentes cuando exista una obligación legal. Las comunicaciones que requieran consentimiento se realizarán con la autorización correspondiente.</p>

    <h2 id="aviso-arco" class="fp-legal-titulo">{{ $titulo('aviso-arco') }}</h2>
    <p>El titular puede solicitar el acceso a sus datos, pedir que se corrijan (rectificación), solicitar su eliminación (cancelación) u oponerse a su uso cuando corresponda. Estos son los derechos ARCO: acceso, rectificación, cancelación y oposición.</p>
    <p>Los datos disponibles para edición pueden actualizarse desde el perfil del panel o de la aplicación. Para ejercer los derechos ARCO, envíe su solicitud a <a href="mailto:{{ $correo }}" class="fp-enlace">{{ $correo }}</a>@if (filled($arco)), dirigida a {{ $arco }}@endif. La solicitud debe contener, conforme a la LFPDPPP:</p>
    <ol class="list-[lower-alpha] pl-5 space-y-1">
        <li>Nombre del titular y un medio para recibir la respuesta.</li>
        <li>Documento que acredite su identidad y, si actúa mediante un representante, su identidad y representación.</li>
        <li>Derecho que desea ejercer y descripción de los datos, salvo cuando solicite acceso.</li>
        <li>Información que permita localizar los datos. Si solicita una corrección, indique el cambio y adjunte los documentos que lo justifiquen.</li>
    </ol>
    <p>La respuesta se emitirá dentro de los plazos previstos en la LFPDPPP. Si la solicitud corresponde a una distribuidora, se informará al titular y se canalizará a ese responsable.</p>

    <h2 id="aviso-limitar" class="fp-legal-titulo">{{ $titulo('aviso-limitar') }}</h2>
    <p>Puede retirar su consentimiento o solicitar que se limite el uso o la comunicación de sus datos por el correo y mediante el procedimiento del apartado anterior. Retirar el consentimiento no elimina las obligaciones legales existentes y puede impedir el uso de funciones que necesitan esos datos.</p>
    <p>También puede desactivar las notificaciones push en los ajustes de su dispositivo, cambiar la autorización de contenido externo en «Preferencias de cookies» o eliminar las cookies desde el navegador.</p>

    <h2 id="aviso-seguridad" class="fp-legal-titulo">{{ $titulo('aviso-seguridad') }}</h2>
    <p>FootwearPoint aplica medidas para proteger la información y reducir el riesgo de accesos no autorizados:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Las contraseñas se almacenan mediante hash, una técnica que evita guardarlas como texto legible. Las credenciales de cobro de las distribuidoras se almacenan cifradas.</li>
        <li>Se permiten cinco intentos fallidos de inicio de sesión por cuenta y origen de conexión. Al quinto intento, el acceso queda bloqueado cinco minutos. Si vuelven a agotarse los intentos, los bloqueos siguen esta escala: cinco minutos, treinta minutos, doce horas, un día, siete días y treinta días; los siguientes duran treinta días. La escala se reinicia al iniciar sesión correctamente o tras noventa días sin bloqueos nuevos. No existe bloqueo permanente. Al comenzar un bloqueo se envía un correo a la cuenta afectada.</li>
        <li>El cambio de contraseña cierra las sesiones de otros dispositivos. Los cambios de correo o teléfono se confirman mediante los mecanismos de verificación disponibles.</li>
        <li>El acceso depende de los roles y permisos asignados. Los datos de cada distribuidora se mantienen separados de los de las demás.</li>
        <li>La comunicación con el servicio utiliza HTTPS. Se realizan respaldos diarios de la base de datos en almacenamiento privado, con cifrado a cargo del proveedor.</li>
        <li>Se registran los accesos y acciones indicados en el apartado 2 para identificar operaciones y detectar usos indebidos.</li>
    </ul>
    <p>Si un incidente de seguridad afecta de manera importante los derechos de los titulares, se informará a las personas afectadas sin demora, según lo previsto en la ley.</p>

    <h2 id="aviso-cambios" class="fp-legal-titulo">{{ $titulo('aviso-cambios') }}</h2>
    <p>Las modificaciones se publicarán en <a href="{{ route('aviso-privacidad') }}" class="fp-enlace break-all">{{ route('aviso-privacidad') }}</a> con una nueva versión y fecha. Se solicitará su aceptación dentro de la plataforma cuando corresponda. Los registros de aceptación de versiones anteriores se conservan según lo indicado en el apartado 4.</p>

    <h2 id="aviso-autoridad" class="fp-legal-titulo">{{ $titulo('aviso-autoridad') }}</h2>
    <p>Si considera que sus derechos de protección de datos personales no han sido respetados, puede acudir ante la <strong>Secretaría Anticorrupción y Buen Gobierno</strong>, autoridad competente conforme a la LFPDPPP.</p>

    <p class="text-xs text-slate-600">Aviso de privacidad · Versión {{ \App\Support\DocumentosLegales::version('aviso_privacidad') }} · Última actualización: {{ \App\Support\DocumentosLegales::fecha('aviso_privacidad') }}</p>
</div>
