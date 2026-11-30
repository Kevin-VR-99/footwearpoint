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
--}}
@php
    $correo = config('legal.correo_contacto');
    $jurisdiccion = config('legal.jurisdiccion');

    $secciones = [
        'terminos-que-es'      => 'Qué es FootwearPoint y quién es quién',
        'terminos-cuentas'     => 'Quién puede usar la plataforma',
        'terminos-mensualidad' => 'Planes y mensualidad de las distribuidoras',
        'terminos-vencimiento' => 'Vencimiento, gracia y cancelación de la mensualidad',
        'terminos-pagos'       => 'Pagos de los pedidos',
        'terminos-pedidos'     => 'Pedidos, anticipos y entregas',
        'terminos-vales'       => 'Vales y notas de cambio',
        'terminos-contenido'   => 'Software, contenido y fotos',
        'terminos-responsabilidad' => 'Disponibilidad y responsabilidad',
        'terminos-cambios'     => 'Cambios a estos términos',
        'terminos-ley'         => 'Ley aplicable y jurisdicción',
        'terminos-contacto'    => 'Contacto',
    ];
    $numero = array_flip(array_keys($secciones));
    $titulo = fn (string $id) => ($numero[$id] + 1).'. '.$secciones[$id];
@endphp
<div class="fp-legal space-y-4 text-slate-700 leading-relaxed">
    <p>
        Estos términos regulan el uso de <strong>FootwearPoint</strong>: el sitio web, el panel, la app móvil
        y las tiendas públicas. Al crear una cuenta o usar la plataforma aceptas estos términos y el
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
        FootwearPoint es una plataforma tecnológica para distribuidoras de calzado por catálogo. Les ayuda a
        llevar su catálogo, sus pedidos a fábrica, los anticipos y saldos, los vales, los cambios y la
        recolección en sucursal. <strong>FootwearPoint no es el vendedor final del calzado</strong>: no compra,
        no vende, no entrega y no cobra el calzado.
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>La plataforma (FootwearPoint)</strong> da el software como servicio: el panel web, la app y las tiendas públicas.</li>
        <li><strong>La distribuidora</strong> contrata la plataforma y paga una mensualidad. Es quien vende el calzado, fija precios, anticipos y plazos, cobra, entrega y atiende cambios.</li>
        <li><strong>El cliente mayorista</strong> compra calzado a una distribuidora para revenderlo.</li>
        <li><strong>El cliente directo</strong> compra calzado a una distribuidora para sí mismo.</li>
    </ul>
    <p>La compraventa del calzado es entre la distribuidora y su cliente mayorista o directo.</p>

    <h2 id="terminos-cuentas" class="fp-legal-titulo">{{ $titulo('terminos-cuentas') }}</h2>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Debes ser mayor de edad</strong> (18 años o más) y tener capacidad legal para aceptar estos términos. Si registras una distribuidora, declaras que puedes actuar en su nombre.</li>
        <li>Debes dar datos verdaderos y mantener tu contraseña en secreto. Eres responsable de lo que se haga con tu cuenta.</li>
        <li>No debes usar la plataforma para fines ilícitos, suplantar a otra persona, intentar ver datos de otra distribuidora ni afectar su funcionamiento. El mal uso puede llevar a que tu cuenta se desactive.</li>
    </ul>

    <h2 id="terminos-mensualidad" class="fp-legal-titulo">{{ $titulo('terminos-mensualidad') }}</h2>
    <p>Las distribuidoras pagan una mensualidad en pesos mexicanos (MXN) según el plan que eligen:</p>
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
        <li>Cada línea adicional a las incluidas cuesta <strong>$150 MXN</strong> al mes. Se cobra en el momento en que se agrega.</li>
        <li>Cada cliente mayorista activo adicional a los incluidos cuesta <strong>$10 MXN</strong> al mes. Antes de agregarlo, la plataforma avisa el costo y solo lo agrega si la distribuidora acepta el cargo; desde ahí se suma a su mensualidad. Si después lo desactiva, deja de pagarlo a partir de la siguiente mensualidad. Los clientes mayoristas que una distribuidora ya tenía por encima de su plan cuando se puso este límite se conservan sin costo.</li>
        <li><strong>El primer mes se paga antes de usar el panel.</strong> Mientras no se pague, el administrador solo puede entrar a la pantalla de pago.</li>
        <li>Cada pago cubre un mes. <strong>No hay cobros automáticos</strong>: para seguir el mes siguiente, el administrador vuelve a pagar desde el panel, con Mercado Pago.</li>
        <li>Los cambios de precio se avisarán por la plataforma o por correo antes de aplicarse, y aplican desde el siguiente mes.</li>
        <li><strong>Facturación:</strong> hoy FootwearPoint no emite factura electrónica (CFDI) por la mensualidad ni cobra IVA sobre ella. Si eso cambia, se avisará con una nueva versión de estos términos antes de aplicarse.</li>
    </ul>

    <h2 id="terminos-vencimiento" class="fp-legal-titulo">{{ $titulo('terminos-vencimiento') }}</h2>
    <p>
        La mensualidad está pagada hasta el <strong>día de vencimiento</strong> que ves en el panel, que es el
        último día pagado. Los días se cuentan en fechas de calendario, con la hora de la Ciudad de México.
    </p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Avisos antes de vencer:</strong> FootwearPoint avisa por correo al administrador de la distribuidora 3 días y 1 día antes del vencimiento, y el mismo día del vencimiento por correo y en el panel. Ese día la distribuidora sigue activa.</li>
        <li><strong>Periodo de gracia:</strong> durante los <strong>5 días</strong> siguientes al vencimiento, la mensualidad queda vencida, pero la distribuidora <strong>sigue operando con normalidad</strong>. Cada uno de esos días recibe un aviso en el panel y por correo.</li>
        <li><strong>Suspensión por falta de pago:</strong> a partir del <strong>sexto día</strong> sin pago, FootwearPoint <strong>podrá suspender</strong> a la distribuidora. Si la suspende, se le avisa por correo y su personal solo puede entrar a la pantalla de pago del panel hasta que se pague.</li>
        <li><strong>Al pagar dentro de la gracia</strong> (o antes de vencer), el nuevo vencimiento es el anterior más un mes, así que no se pierden días.</li>
        <li><strong>Al pagar después del quinto día de gracia</strong>, o ya suspendida por falta de pago, el nuevo vencimiento es la fecha en que se aplica el pago más un mes.</li>
        <li>Si el mes siguiente es más corto, el vencimiento queda en su último día (por ejemplo, del 31 de enero pasa al 28 de febrero, o al 29 si el año es bisiesto).</li>
        <li>Si la distribuidora estaba suspendida por falta de pago, <strong>al aplicarse el pago se reactiva</strong>.</li>
        <li>Una suspensión que decide FootwearPoint por otro motivo (no por falta de pago) <strong>no se levanta con un pago</strong>.</li>
        <li>La mensualidad se paga en el <strong>panel web</strong>. La app móvil no cobra la mensualidad.</li>
    </ul>
    <p><strong>Cancelación:</strong></p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Para no renovar</strong> basta con no pagar el mes siguiente. No se hace ningún cargo adicional: la mensualidad vence y sigue lo que se describe arriba.</li>
        <li>Para cancelar el servicio y dar de baja tu distribuidora, escríbenos al correo de contacto. Hoy no hay un botón para cancelar desde el panel.</li>
    </ul>

    <h2 id="terminos-pagos" class="fp-legal-titulo">{{ $titulo('terminos-pagos') }}</h2>
    <p>Cada distribuidora decide qué formas de pago acepta. En la plataforma pueden ser:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li><strong>Mercado Pago:</strong> el pago se hace en Mercado Pago, en la cuenta de la distribuidora y conforme a los términos de Mercado Pago. FootwearPoint no ve ni guarda datos de tarjetas.</li>
        <li><strong>Transferencia:</strong> el dinero va de tu banco a la cuenta de la distribuidora, cuya CLABE ves en el pedido. Puedes subir tu comprobante. El pago cuenta cuando la distribuidora lo confirma.</li>
        <li><strong>En la sucursal:</strong> pagas directamente a la distribuidora y ella lo registra.</li>
    </ul>
    <p>
        En todos los casos <strong>FootwearPoint no recibe ni guarda el dinero</strong> de los pedidos. Las
        aclaraciones sobre un pago, un pedido, un cambio o una devolución se atienden con la distribuidora.
    </p>

    <h2 id="terminos-pedidos" class="fp-legal-titulo">{{ $titulo('terminos-pedidos') }}</h2>
    <ul class="list-disc pl-5 space-y-1">
        <li>Los precios, el anticipo mínimo y los plazos los define cada distribuidora.</li>
        <li>Muchos productos se piden a fábrica. Un pedido depende de que la fábrica tenga el producto y puede surtirse solo en parte.</li>
        <li>El anticipo aparta tu pedido y cuenta como parte del pago; el resto se paga como lo indique la distribuidora.</li>
        <li>Los pedidos se entregan en la sucursal de la distribuidora. Cuando el tuyo está listo, ves en el pedido hasta qué día puedes recogerlo. Si pasa esa fecha sin recogerlo, el pedido se marca como no recogido y la distribuidora te dirá qué sigue.</li>
        <li>La calidad, la garantía y la entrega del calzado corresponden a la distribuidora y, en su caso, a la fábrica.</li>
    </ul>

    <h2 id="terminos-vales" class="fp-legal-titulo">{{ $titulo('terminos-vales') }}</h2>
    <p>
        Un vale es un saldo a tu favor con una distribuidora. Puedes pedir un cambio dentro del plazo que marca
        tu distribuidora; cuando procede, se entrega como vale.
    </p>
    <p>Cuando devuelves producto de un pedido ya entregado, la distribuidora te da una <strong>nota de cambio</strong>:</p>
    <ul class="list-disc pl-5 space-y-1">
        <li>Su importe es <strong>lo que realmente pagaste</strong> por lo que devuelves.</li>
        <li>Puedes devolver solo una parte del pedido: algunos productos o algunas piezas.</li>
        <li><strong>Su vigencia la define tu distribuidora</strong>; la fecha de vencimiento aparece en cada nota.</li>
        <li>Solo se usa con <strong>la distribuidora que la emitió</strong>, en un pedido tuyo, <strong>completa y en un solo pedido</strong>.</li>
        <li>Si el pedido cuesta menos que la nota, la nota se usa completa y la diferencia queda en un <strong>vale nuevo</strong> a tu favor, que vence <strong>{{ \App\Models\Vale::DIAS_VIGENCIA_TIPIFICADO }} días</strong> después de generarse.</li>
        <li><strong>No se usa en Venta local</strong> (las ventas que se registran en la sucursal).</li>
    </ul>

    <h2 id="terminos-contenido" class="fp-legal-titulo">{{ $titulo('terminos-contenido') }}</h2>
    <p>
        El software, el diseño, la marca, la documentación y el contenido original de FootwearPoint son
        propiedad de sus autores; <strong>todos los derechos reservados</strong>. FootwearPoint no es software
        de código abierto.
    </p>
    <p>
        Mientras tu cuenta esté activa, tienes una licencia de uso <strong>limitada, no exclusiva,
        intransferible y revocable</strong> para usar FootwearPoint como servicio. Esa licencia no te da
        ninguna titularidad sobre el software. Sin autorización previa y por escrito de sus autores, no se
        permite copiar ni publicar el código, modificarlo ni crear obras derivadas, hacer ingeniería inversa,
        descompilarlo, distribuirlo, sublicenciarlo, venderlo, rentarlo ni retirar los avisos de autoría.
    </p>
    <p>
        <strong>Fotos y demás contenido que subes:</strong> quien sube fotos, logotipos, catálogos o
        descripciones declara que tiene derecho a usarlos y que no infringen derechos de otras personas.
        Conserva sus derechos sobre ellos y autoriza a FootwearPoint a mostrarlos en el panel, la app y la
        tienda pública solo para prestar el servicio.
    </p>

    <h2 id="terminos-responsabilidad" class="fp-legal-titulo">{{ $titulo('terminos-responsabilidad') }}</h2>
    <p>
        Procuramos que la plataforma esté disponible y funcione bien, pero puede haber interrupciones por
        mantenimiento o por fallas de terceros (hospedaje, red, Mercado Pago). FootwearPoint no responde por
        el calzado ni por los acuerdos entre la distribuidora y sus clientes.
    </p>

    <h2 id="terminos-cambios" class="fp-legal-titulo">{{ $titulo('terminos-cambios') }}</h2>
    <p>
        Cuando cambien estos términos, la nueva versión se publicará en
        <a href="{{ route('terminos') }}" class="fp-enlace break-all">{{ route('terminos') }}</a> con su número
        y su fecha, y te pediremos aceptarla dentro de la plataforma. Las aceptaciones de versiones anteriores
        se conservan con su número de versión.
    </p>

    <h2 id="terminos-ley" class="fp-legal-titulo">{{ $titulo('terminos-ley') }}</h2>
    <p>
        Estos términos se rigen por las leyes federales de los Estados Unidos Mexicanos. Para cualquier
        controversia, las partes se someten a
        @if (filled($jurisdiccion))
            {{ $jurisdiccion }},
        @else
            los tribunales competentes que correspondan conforme a la ley,
        @endif
        sin perjuicio de los derechos que la legislación de protección al consumidor otorgue a quien tenga
        ese carácter.
    </p>

    <h2 id="terminos-contacto" class="fp-legal-titulo">{{ $titulo('terminos-contacto') }}</h2>
    <p>Dudas, aclaraciones o cancelaciones: <a href="mailto:{{ $correo }}" class="fp-enlace">{{ $correo }}</a>.</p>

    <p class="text-xs text-slate-600">Términos y condiciones · Versión {{ \App\Support\DocumentosLegales::version('terminos_condiciones') }} · Última actualización: {{ \App\Support\DocumentosLegales::fecha('terminos_condiciones') }}</p>
</div>
