<?php

/*
|--------------------------------------------------------------------------
| Documentos legales (aviso de privacidad y términos y condiciones)
|--------------------------------------------------------------------------
|
| TG-323 (K24): cada documento tiene su propia versión y fecha. Cuando el
| texto de uno cambia, se sube SU versión en el mismo PR; quien aceptó una
| versión anterior tiene que aceptar la nueva para seguir (panel y app).
|
| Candado: tests/Feature/Legales/huellas.php guarda la huella del texto de
| cada versión publicada. Cambiar el texto sin subir la versión rompe
| DocumentosLegalesHuellaTest.
|
| Los datos que el equipo aún no ha definido (domicilio, quién atiende ARCO,
| tribunales) NO se inventan: salen del entorno. Si una variable está vacía,
| la vista muestra un texto neutro.
|
| OJO con esas variables: llenar una cambia el texto PUBLICADO sin cambiar el
| archivo, y la huella se calcula sobre el archivo, así que no lo nota. Quien
| aceptó la versión vigente leyó el texto neutro. Al llenar cualquiera de las
| tres hay que subir la versión del documento y registrar su huella nueva,
| igual que con cualquier otro cambio de texto. Esto es una regla escrita, no
| un candado: ninguna prueba ve el entorno de producción.
|
*/

return [

    'documentos' => [
        'aviso_privacidad' => [
            'nombre' => 'Aviso de privacidad',
            // 1.9: se declara la IP de las acciones hechas desde la app y la de
            // los limites de intentos (hasta 90 dias); respaldos cifrados por
            // el proveedor; menos explicaciones. Detalle en la vista.
            // 1.8 (revision de Ailton): fuera los patrones de IA que
            // senalaron los evaluadores. El documento ya no le narra al lector
            // lo que su propia tabla dice, ni le explica lo que implica un
            // cifrado irreversible, ni justifica sus decisiones de diseno.
            // 1.7 (revision de Ailton): fuera el punto «Registro de
            // actividad», que pasa a ser solo «Conservacion de los datos», con
            // los plazos de borrado de la 1.6 dentro de la lista. El registro
            // de uso sigue declarado porque el sistema lo guarda. Sin numeros
            // de articulo en el texto visible. El limite de intentos de sesion
            // queda descrito completo (cinco intentos, espera que crece y
            // aviso por correo), conforme a LimiteIntentosLogin.
            // 1.6: la informacion se borra 60 dias despues de la baja o tras
            // 12 meses sin pagar (distribuidoras:depurar).
            // Evaluacion Sprint 5: la direccion IP se trata en un solo lugar
            // (antes se leia como contradiccion entre los puntos 2 y 4), fuera
            // «conciliar los pagos», y seguridad concreta sin apoyarse en el
            // modulo de auditoria. Antes, TG-402 (A39): el mapa de Google solo
            // con permiso, la cookie del consentimiento y los comprobantes en
            // R2 (TG-411).
            'version' => '1.10',
                'fecha_actualizacion' => '12 de diciembre de 2026',
            'ruta' => 'aviso-privacidad',
            'vista' => 'components/legales/aviso-privacidad.blade.php',
        ],
        'terminos_condiciones' => [
            'nombre' => 'Términos y condiciones',
            // 1.9: el punto 9 nombra el tipo de licencia; menos definiciones.
            // 1.8 (revision de Ailton): el deber de conservar copia propia
            // de las exportaciones pasa del punto 4 al punto 8, donde se habla
            // de exportar; el limite de responsabilidad del punto 10 se apoya
            // en el.
            // 1.7: la baja se borra sola a los 60 dias (antes 30, a mano) y
            // 12 meses sin pagar tambien borra, con avisos por correo.
            // Evaluacion Sprint 5: se define que es una «linea» (la unidad que
            // vende el plan), se agrega el punto de informacion de la
            // distribuidora (titularidad, exportacion y baja), y se amplia
            // disponibilidad con garantias, limite de responsabilidad, caso
            // fortuito y soporte. Va como 1.6 porque la 1.5 ya se publico en
            // main con el texto de TG-412. Antes, TG-412 (K47): clientes
            // mayoristas incluidos por plan y su cargo extra, que se conserva.
            // Antes, TG-339 (K41): vencimiento, gracia y cancelacion de la
            // mensualidad.
            'version' => '1.10',
            'fecha_actualizacion' => '12 de diciembre de 2026',
            'ruta' => 'terminos',
            'vista' => 'components/legales/terminos.blade.php',
        ],
    ],

    // Correo del proyecto para privacidad, derechos ARCO y aclaraciones.
    'correo_contacto' => env('LEGAL_CORREO_CONTACTO') ?: 'footwearpoint.mx@gmail.com',

    // Domicilio del responsable (art. 15, fracción I, LFPDPPP).
    'domicilio_responsable' => env('LEGAL_DOMICILIO_RESPONSABLE'),

    // Persona o departamento que atiende las solicitudes ARCO.
    'contacto_arco' => env('LEGAL_CONTACTO_ARCO'),

    // Tribunales competentes (p. ej. "los tribunales competentes de Ocosingo, Chiapas").
    'jurisdiccion' => env('LEGAL_JURISDICCION'),

];
