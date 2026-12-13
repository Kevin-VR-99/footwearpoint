
{{--
    Propuesta de actualización 1.10 de los términos y condiciones.
    Basada en la versión 1.9 y en el aviso de privacidad actualizado.
    Pendiente de revisión jurídica y fiscal antes de su publicación.
--}}
@php
    $correo = config('legal.correo_contacto');
    $jurisdiccion = config('legal.jurisdiccion');

    $secciones = [
        'terminos-que-es' => 'Objeto y partes',
        'terminos-cuentas' => 'Cuentas y uso permitido',
        'terminos-mensualidad' => 'Planes y mensualidad',
        'terminos-vencimiento' => 'Vencimiento, gracia, suspensión y cancelación',
        'terminos-pagos' => 'Pagos de los pedidos',
        'terminos-pedidos' => 'Pedidos, anticipos y entregas',
        'terminos-vales' => 'Vales y notas de cambio',
        'terminos-datos' => 'Información de la distribuidora',
        'terminos-contenido' => 'Software, contenido y fotografías',
        'terminos-responsabilidad' => 'Disponibilidad, garantías y responsabilidad',
        'terminos-cambios' => 'Cambios a estos términos',
        'terminos-ley' => 'Ley aplicable y jurisdicción',
        'terminos-contacto' => 'Contacto',
    ];

    $numero = array_flip(array_keys($secciones));
    $titulo = fn (string $id) => ($numero[$id] + 1).'. '.$secciones[$id];
@endphp

<div class="fp-legal space-y-4 text-slate-700 leading-relaxed">
    <p>
        Estos términos establecen las condiciones de acceso y uso de
        <strong>FootwearPoint</strong>, incluyendo su sitio web, panel de administración,
        aplicación móvil y tiendas públicas. Las cuentas sujetas a aceptación deberán
        aceptar los documentos vigentes para utilizar el servicio. El tratamiento de
        datos personales se describe en el
        <a href="{{ route('aviso-privacidad') }}" class="fp-enlace">aviso de privacidad</a>.
    </p>

    <nav aria-labelledby="terminos-indice-titulo" class="rounded-xl border border-slate-200 bg-white p-4">
        <h2 id="terminos-indice-titulo" class="text-sm font-semibold text-fp-sidebar">Contenido</h2>
        <ol class="mt-2 grid gap-x-6 sm:grid-cols-2">
            @foreach ($secciones as $id => $nombre)
                <li>
                    <a href="#{{ $id }}" class="fp-enlace inline-block py-1.5">
                        {{ $loop->iteration }}. {{ $nombre }}
                    </a>
                </li>
            @endforeach
        </ol>
    </nav>

    <h2 id="terminos-que-es" class="fp-legal-titulo">{{ $titulo('terminos-que-es') }}</h2>

    <p>
        FootwearPoint es una plataforma dirigida a distribuidoras de calzado por
        catálogo. Permite gestionar productos, pedidos, inventarios, ventas, pagos,
        clientes y otras operaciones comerciales.
    </p>

    <ul class="list-disc pl-5 space-y-1">
        <li><strong>FootwearPoint:</strong> presta el servicio de software mediante el panel web, la aplicación móvil y las tiendas públicas.</li>
        <li><strong>La distribuidora contrata el servicio</strong> mediante una suscripción mensual y es responsable de sus operaciones comerciales.</li>
        <li><strong>El cliente mayorista adquiere calzado de una distribuidora para su reventa.</strong></li>
        <li><strong>El cliente directo adquiere calzado de una distribuidora para consumo propio.</strong></li>
    </ul>

    <p>
        FootwearPoint no interviene en la compraventa del calzado como vendedor.
        La distribuidora establece sus precios, recibe los pagos, entrega los
        productos y atiende las solicitudes de cambios, devoluciones y garantías.
    </p>

    <h2 id="terminos-cuentas" class="fp-legal-titulo">{{ $titulo('terminos-cuentas') }}</h2>

    <ul class="list-disc pl-5 space-y-1">
        <li>El titular de una cuenta debe ser mayor de edad (18 años o más) y tener capacidad legal. Quien registra una distribuidora debe estar autorizado para representarla.</li>
        <li>La información proporcionada debe ser verdadera y mantenerse actualizada.</li>
        <li>Las credenciales de acceso son personales y no deben compartirse. El titular debe informar cualquier acceso no autorizado a su cuenta.</li>
        <li>El administrador de la distribuidora es responsable de gestionar las cuentas y permisos de sus empleados, así como de retirarles el acceso cuando corresponda.</li>
        <li>No se permite utilizar la plataforma para actividades ilegales, suplantar identidades, acceder sin autorización a información de terceros, extraer datos de forma masiva sin autorización ni afectar el funcionamiento del servicio.</li>
    </ul>

    <h2 id="terminos-mensualidad" class="fp-legal-titulo">{{ $titulo('terminos-mensualidad') }}</h2>

    <p>
        La suscripción se paga mensualmente en pesos mexicanos (MXN).
        Cada plan incluye un número determinado de líneas y clientes mayoristas
        activos. Una línea corresponde al catálogo de una marca o fabricante
        disponible en la plataforma.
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
        <li>Cada línea adicional cuesta $150 MXN mensuales y se cobra al habilitarla.</li>
        <li>Cada cliente mayorista activo adicional a los incluidos cuesta $10 MXN al mes. Antes de agregarlo, la plataforma avisa el costo y solo lo agrega si la distribuidora acepta el cargo; desde ahí se suma a su mensualidad. Si después lo desactiva, deja de pagarlo a partir de la siguiente mensualidad. Los clientes mayoristas que superaban el límite antes de su implementación se conservan sin costo.</li>
        <li>El primer mes se paga antes de acceder al panel. Mientras el pago esté pendiente, el acceso queda limitado a la pantalla correspondiente.</li>
        <li>No existen cargos recurrentes automáticos. El administrador realiza cada renovación desde el panel web mediante Mercado Pago.</li>
        <li>Los cambios de precio se comunicarán antes de aplicarse y tendrán efecto a partir de la siguiente mensualidad.</li>
        <li>La mensualidad corresponde al periodo contratado y no es reembolsable ni prorrateable por dejar de utilizar voluntariamente el servicio antes de su vencimiento. Los cobros realizados por error serán devueltos, sin limitar los derechos que establezca la legislación aplicable.</li>
        <li><strong>Facturación:</strong> las obligaciones fiscales y la emisión de comprobantes se sujetan a las disposiciones aplicables. Las solicitudes relacionadas con la facturación deberán dirigirse al correo de contacto.</li>
    </ul>

    <h2 id="terminos-vencimiento" class="fp-legal-titulo">{{ $titulo('terminos-vencimiento') }}</h2>

    <p>
        La fecha de vencimiento indicada en el panel corresponde al último día
        cubierto por la mensualidad. Los plazos se calculan en días naturales,
        utilizando el horario de la Ciudad de México.
    </p>

    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Avisos:</strong> se informa al administrador por correo tres días y un día antes del vencimiento, y el mismo día del vencimiento por correo y en el panel. Ese día la distribuidora conserva su operación normal.</li>
        <li><strong>Periodo de gracia:</strong> durante los 5 días siguientes al vencimiento la mensualidad se considera vencida, pero la operación continúa con normalidad. Durante ese periodo se envían avisos diarios.</li>
        <li><strong>Suspensión:</strong> a partir del sexto día sin pago, FootwearPoint podrá suspender el acceso. Si se aplica la suspensión, el personal de la distribuidora solo podrá ingresar a la pantalla de pago.</li>
        <li><strong>Pago antes del vencimiento o durante el periodo de gracia:</strong> el nuevo vencimiento es el anterior más un mes.</li>
        <li><strong>Pago después del periodo de gracia:</strong> el nuevo vencimiento es la fecha de aplicación del pago más un mes.</li>
        <li>Si el mes siguiente no tiene ese día, el vencimiento es el último día de ese mes.</li>
        <li>La aplicación del pago reactiva automáticamente a la distribuidora suspendida por falta de pago.</li>
        <li>La renovación se realiza desde el panel web. La aplicación móvil no procesa este cobro.</li>
    </ul>

    <p><strong>Suspensión por otros motivos:</strong></p>

    <p>
        FootwearPoint podrá restringir o suspender el servicio por incumplimiento
        de estos términos, riesgos de seguridad, uso indebido de la plataforma
        o requerimientos de una autoridad competente. Se informará a la
        distribuidora sobre el motivo de la suspensión, salvo que exista una
        restricción legal.
    </p>

    <p>
        Estas suspensiones no se levantan mediante el pago de la mensualidad,
        sino cuando se resuelve la causa que las originó.
    </p>

    <p><strong>Cancelación por la distribuidora:</strong></p>

    <ul class="list-disc pl-5 space-y-1">
        <li>Para no renovar basta con no cubrir la mensualidad siguiente. Esto no genera un cargo adicional.</li>
        <li>Para dar de baja la distribuidora deberá enviarse una solicitud al correo de contacto. Actualmente la baja no puede realizarse desde el panel.</li>
        <li>Una vez registrada la baja, se suspende el acceso y se informa la fecha prevista de eliminación de la información. La distribuidora puede solicitar que se cancele la baja antes de esa fecha.</li>
    </ul>

    <h2 id="terminos-pagos" class="fp-legal-titulo">{{ $titulo('terminos-pagos') }}</h2>

    <p>
        Las formas de pago disponibles dependen de la configuración de cada
        distribuidora y de las características de la operación.
    </p>

    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Mercado Pago:</strong> los pagos en línea de los pedidos se procesan mediante la cuenta vinculada por la distribuidora. FootwearPoint no recibe ni almacena números de tarjetas bancarias.</li>
        <li><strong>Transferencia:</strong> el cliente realiza el pago a la cuenta bancaria de la distribuidora y puede cargar su comprobante. El pago debe ser confirmado por la distribuidora; cargar un comprobante no significa que el importe haya sido recibido.</li>
        <li><strong>En sucursal:</strong> la distribuidora recibe el pago directamente y registra la operación en la plataforma.</li>
    </ul>

    <p>
        FootwearPoint no recibe, custodia ni administra el importe de los pedidos.
        Los pagos de suscripción corresponden a un servicio diferente,
        contratado directamente con FootwearPoint.
    </p>

    <p>
        Las aclaraciones relacionadas con pagos de calzado, pedidos, cambios y
        devoluciones deberán atenderse con la distribuidora correspondiente.
    </p>

    <h2 id="terminos-pedidos" class="fp-legal-titulo">{{ $titulo('terminos-pedidos') }}</h2>

    <ul class="list-disc pl-5 space-y-1">
        <li>La distribuidora establece los precios, anticipos y condiciones de entrega de sus productos.</li>
        <li>Los clientes directos pueden realizar pedidos a fábrica y cubrir el anticipo correspondiente. El importe restante debe pagarse antes de la entrega.</li>
        <li>Los clientes mayoristas realizan pedidos bajo las condiciones de mayoreo de cada distribuidora y deben cubrir el importe correspondiente conforme al proceso de compra.</li>
        <li>Los pedidos a fábrica están sujetos a la disponibilidad del fabricante, por lo que pueden surtirse de forma completa o parcial.</li>
        <li>Las ventas de inventario local se realizan con los productos disponibles en la sucursal y se registran mediante el módulo de venta local.</li>
        <li>La entrega y recolección de pedidos se realizan conforme a los plazos establecidos por la distribuidora. Si un pedido no se recoge dentro del plazo indicado, la distribuidora informará el procedimiento correspondiente.</li>
        <li>La distribuidora y, cuando corresponda, el fabricante son responsables de la calidad, garantía y entrega del calzado.</li>
    </ul>

    <h2 id="terminos-vales" class="fp-legal-titulo">{{ $titulo('terminos-vales') }}</h2>

    <p>
        Las solicitudes de cambio y devolución se atienden conforme a las
        condiciones de la distribuidora y a los derechos aplicables del cliente.
        Cuando corresponda, podrá emitirse un vale o una nota de cambio.
    </p>

    <p>Las notas de cambio se sujetan a las siguientes condiciones:</p>

    <ul class="list-disc pl-5 space-y-1">
        <li>Su importe corresponde a lo efectivamente pagado por el producto devuelto.</li>
        <li>La devolución puede ser parcial, por productos o por piezas.</li>
        <li>La vigencia la determina la distribuidora y se indica en cada nota.</li>
        <li>Solo puede aplicarse con la distribuidora que la emitió, en un pedido del mismo titular, de forma íntegra y en una sola operación.</li>
        <li>Si el pedido es de menor importe que la nota, esta se aplica en su totalidad y la diferencia se emite como vale nuevo, con vigencia de {{ \App\Models\Vale::DIAS_VIGENCIA_TIPIFICADO }} días contados desde su generación.</li>
        <li>No es aplicable en las ventas registradas directamente en sucursal.</li>
        <li>Los vales no pueden transferirse a otra persona o distribuidora ni canjearse por efectivo. Estas condiciones no sustituyen los derechos de devolución o reembolso que establezca la ley.</li>
    </ul>

    <h2 id="terminos-datos" class="fp-legal-titulo">{{ $titulo('terminos-datos') }}</h2>

    <p>
        La distribuidora conserva los derechos que le correspondan sobre su
        información comercial y operativa. FootwearPoint utiliza esa información
        para prestar el servicio, de acuerdo con el
        <a href="{{ route('aviso-privacidad') }}" class="fp-enlace">aviso de privacidad</a>,
        respetando los derechos de las personas a quienes pertenecen los datos personales.
    </p>

    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Exportación:</strong> mientras la cuenta esté activa, la distribuidora puede generar las exportaciones disponibles de sus pedidos y reportes en hojas de cálculo o PDF. Es responsable de descargar y conservar sus propias copias.</li>
        <li><strong>Baja de la distribuidora:</strong> la eliminación automática de su información operativa se programa a los 60 días naturales de registrada la baja. Durante ese plazo puede solicitar una copia por correo. Se envía un aviso siete días antes de la eliminación.</li>
        <li><strong>Falta de pago:</strong> la eliminación automática se programa al cumplirse 12 meses desde el último día pagado. Se envían avisos 30 y 7 días antes. Regularizar el pago antes de esa fecha evita la eliminación.</li>
        <li><strong>Registros de seguridad:</strong> determinados registros de auditoría pueden permanecer después de eliminar la información operativa, conforme a los plazos descritos en el aviso de privacidad.</li>
        <li><strong>Respaldos:</strong> las copias de seguridad se conservan durante 30 días. La información eliminada puede permanecer temporalmente en respaldos anteriores.</li>
        <li><strong>Datos personales:</strong> la distribuidora es responsable de que la información que registra sea correcta y de contar con las autorizaciones necesarias para utilizarla.</li>
    </ul>

    <p>
        La eliminación de información no sustituye las obligaciones legales
        de conservación que correspondan a cada responsable.
    </p>

    <h2 id="terminos-contenido" class="fp-legal-titulo">{{ $titulo('terminos-contenido') }}</h2>

    <p>
        <strong>Tipo de licencia:</strong> FootwearPoint es software propietario,
        con todos los derechos reservados de sus autores sobre el software,
        diseño, marca, documentación y contenido original.
    </p>

    <p>
        La plataforma web se ofrece como servicio por suscripción mensual (SaaS).
        La aplicación móvil se distribuye sin costo (freeware).
        Estos términos establecen el contrato de licencia de usuario final.
    </p>

    <p>
        Las herramientas y bibliotecas de código abierto utilizadas por
        FootwearPoint conservan sus respectivas licencias.
    </p>

    <p>
        El usuario recibe una licencia de uso limitada, no exclusiva,
        intransferible y revocable durante la vigencia de su cuenta.
        Esta autorización no concede derechos de propiedad sobre el software.
    </p>

    <p>
        No se permite copiar, modificar, distribuir, comercializar,
        descompilar ni realizar ingeniería inversa del software sin
        autorización de sus titulares, salvo cuando la ley lo permita.
    </p>

    <p>
        Quien carga fotografías, logotipos, catálogos o descripciones manifiesta
        contar con los derechos necesarios para utilizarlos. Autoriza su
        procesamiento y publicación dentro de la plataforma únicamente para
        prestar el servicio.
    </p>

    <p>
        FootwearPoint podrá retirar contenido ilegal o que afecte derechos
        de terceros, informando a la distribuidora correspondiente.
    </p>

    <h2 id="terminos-responsabilidad" class="fp-legal-titulo">{{ $titulo('terminos-responsabilidad') }}</h2>

    <p>
        <strong>Disponibilidad.</strong> FootwearPoint procura mantener el
        servicio disponible, pero pueden presentarse interrupciones por
        mantenimiento, actualizaciones, fallas técnicas o problemas de
        proveedores externos. Los mantenimientos programados se comunicarán
        con anticipación cuando sea posible.
    </p>

    <p>
        <strong>Alcance del servicio.</strong> La plataforma facilita la
        administración de las operaciones comerciales. La distribuidora
        debe verificar los datos que registra, los precios que publica y
        la información utilizada para tomar decisiones.
    </p>

    <p>
        <strong>Responsabilidad comercial.</strong> FootwearPoint no es
        responsable de la fabricación, calidad, existencia o entrega del
        calzado, ni de los acuerdos comerciales entre la distribuidora y
        sus clientes.
    </p>

    <p>
        <strong>Límite de responsabilidad.</strong> En la relación con la
        distribuidora, y cuando la legislación lo permita, la responsabilidad
        total de FootwearPoint por daños relacionados con el servicio se
        limita al importe de las mensualidades pagadas durante los tres
        meses anteriores al hecho que origine la reclamación.
    </p>

    <p>
        Esta limitación incluye los daños indirectos y las pérdidas comerciales,
        así como la pérdida de información cuando la distribuidora no haya
        conservado sus propias exportaciones conforme al apartado 8,
        en la medida en que resulte legalmente aplicable.
    </p>

    <p>
        Estas limitaciones no afectan los derechos reconocidos a los
        consumidores ni excluyen responsabilidades que legalmente no puedan
        limitarse, incluyendo las derivadas de actos intencionales o
        negligencia grave.
    </p>

    <p>
        <strong>Fuerza mayor.</strong> Ninguna de las partes será responsable
        por incumplimientos causados por situaciones ajenas a su control
        razonable, mientras dichas situaciones impidan el cumplimiento de
        sus obligaciones y la legislación permita esa exclusión.
    </p>

    <p>
        <strong>Soporte.</strong> La atención se ofrece por correo electrónico
        en días hábiles. Los problemas que impidan utilizar la plataforma
        se atienden con prioridad, sin establecer un tiempo fijo de respuesta.
    </p>

    <h2 id="terminos-cambios" class="fp-legal-titulo">{{ $titulo('terminos-cambios') }}</h2>

    <p>
        Las modificaciones se publicarán en
        <a href="{{ route('terminos') }}" class="fp-enlace break-all">{{ route('terminos') }}</a>
        con una nueva versión y fecha. Se solicitará su aceptación a las
        cuentas correspondientes.
    </p>

    <p>
        Quien no acepte la versión vigente no podrá continuar utilizando las
        funciones sujetas a aceptación. La distribuidora podrá solicitar la
        baja conforme al apartado 4.
    </p>

    <p>
        Los registros de aceptación de versiones anteriores se conservan
        conforme a los criterios establecidos en el aviso de privacidad.
    </p>

    <h2 id="terminos-ley" class="fp-legal-titulo">{{ $titulo('terminos-ley') }}</h2>

    <p>
        Estos términos se rigen por las leyes aplicables de los Estados
        Unidos Mexicanos. Las controversias serán atendidas por
        @if (filled($jurisdiccion))
            {{ $jurisdiccion }},
        @else
            los tribunales competentes que correspondan conforme a la ley,
        @endif
        sin limitar los derechos de los consumidores ni su posibilidad de
        acudir ante la Procuraduría Federal del Consumidor.
    </p>

    <p>
        Si alguna disposición de estos términos resulta inválida o inaplicable,
        las demás conservarán su validez.
    </p>

    <h2 id="terminos-contacto" class="fp-legal-titulo">{{ $titulo('terminos-contacto') }}</h2>

    <p>
        Para dudas, aclaraciones, soporte, bajas y otras solicitudes,
        comuníquese al correo
        <a href="mailto:{{ $correo }}" class="fp-enlace">{{ $correo }}</a>.
    </p>

    <p class="text-xs text-slate-600">
        Términos y condiciones · Versión {{ \App\Support\DocumentosLegales::version('terminos_condiciones') }}
        · Última actualización: {{ \App\Support\DocumentosLegales::fecha('terminos_condiciones') }}
    </p>
</div>
