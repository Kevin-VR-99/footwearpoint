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
*/

return [

    'documentos' => [
        'aviso_privacidad' => [
            'nombre' => 'Aviso de privacidad',
            // 1.6: la informacion se borra 60 dias despues de la baja o tras
            // 12 meses sin pagar (distribuidoras:depurar).
            // Evaluacion Sprint 5: la direccion IP se trata en un solo lugar
            // (antes se leia como contradiccion entre los puntos 2 y 4), fuera
            // «conciliar los pagos», y seguridad concreta sin apoyarse en el
            // modulo de auditoria. Antes, TG-402 (A39): el mapa de Google solo
            // con permiso, la cookie del consentimiento y los comprobantes en
            // R2 (TG-411).
            'version' => '1.6',
            'fecha_actualizacion' => '6 de diciembre de 2026',
            'ruta' => 'aviso-privacidad',
            'vista' => 'components/legales/aviso-privacidad.blade.php',
        ],
        'terminos_condiciones' => [
            'nombre' => 'Términos y condiciones',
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
            'version' => '1.7',
            'fecha_actualizacion' => '6 de diciembre de 2026',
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
