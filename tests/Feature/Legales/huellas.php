<?php

/*
 * TG-323 (K24) — Huella del texto de cada versión publicada de los
 * documentos legales. La revisa DocumentosLegalesHuellaTest.
 *
 * Si cambias el texto de un documento:
 *   1. sube su versión y su fecha en config/legal.php ('documentos');
 *   2. agrega aquí la versión nueva con la huella que te da la prueba.
 *
 * NUNCA cambies la huella de una versión que ya se publicó: esa versión ya la
 * aceptaron personas con ese texto. Agrega siempre una versión nueva.
 */

return [
    'aviso_privacidad' => [
        '1.2' => 'fa2b43f430df846ed7b257d439f6480b354b9b09dcfecab57f6b184f07eb4227',
        // TG-322 (K23)
        '1.3' => '5d8abcc0bf722e6b80cac0a0200fe854180b5ad48ec56f97fb6f834f51524e93',
        // TG-402 (A39)
        '1.4' => '3ec42dac0784d81439a07ab11b871a2b5721e3e39b21eac5900e87147228f0f5',
        // Evaluación Sprint 5: IP en un solo lugar, fuera «conciliar los
        // pagos», seguridad ampliada sin apoyarse en auditoría.
        '1.5' => '0a8faf01793c6a34d3beb702c47e4dc05e898ac089688a5ac99f98f294ebf07a',
        // Baja: se borra a los 60 días o tras 12 meses sin pagar.
        '1.6' => '080cd7ceccdc6debf80b5ec10dc844352fbb1aa2a43abe094f28ee5f564051e9',
        // Revisión de Ailton: el punto 4 pasa a ser solo conservación (con los
        // plazos de la 1.6 dentro), fuera los números de artículo y el límite
        // de intentos descrito completo.
        '1.7' => '2527fa8e5271e9bea0f7923620321ba07f127746df8becefa619731696be7c57',
        // Fuera los patrones de IA que señalaron los evaluadores, fuera el
        // registro de uso (ya no se recoge) y el registro de sesiones y
        // acciones estrena plazo de 12 meses.
        '1.8' => 'f834715354ee8f13797db90511fb0c8f28cad24fd78d4d3e88931d91b0dfd7e4',
        // La IP de las acciones desde la app y la de los límites de intentos,
        // respaldos cifrados por el proveedor y menos explicaciones.
        '1.9' => '14d8d1a21a9a0fad3243933f41e8f33ca073dc46c6711f8f28884098c0b6a580',
        '1.10' => '200ee54f21d76196622fc6e11fd35da41bc299f99c6c8ae594f652393ec21c20',
    ],
    'terminos_condiciones' => [
        '1.2' => '36ad8976a1ff26755057701b7d97eb529737138fe6828267c5d9aad68ea339e0',
        // TG-321 (K22)
        '1.3' => 'e80a3547c0ca1be9737a9eae628dc061831eb025cd2ef58b57a95254dc228f97',
        // TG-339 (K41)
        '1.4' => '3800f231d253f4724289e19d8ed3dfde949825242f775a1c7425a80f4bf35e14',
        // TG-412 (K47)
        '1.5' => '7d5caef89f60563f2919ea0609c9266c3ffe2d31ff97814b9c11927a482866ad',
        // Evaluación Sprint 5: se define «línea», punto nuevo de información
        // de la distribuidora, y disponibilidad con límite de responsabilidad.
        // Es 1.6 porque la 1.5 de arriba ya se publicó.
        '1.6' => '8987a2bfadaaf40fc6d7629c82413c499097913b1af116d24cd90f278a9a5daa',
        // Baja: 60 días (antes 30) y borrado tras 12 meses sin pagar.
        '1.7' => 'd1ecd685de6dd96a569f4e23105a2ce8ab642f6d233ce465b7471ab32322bace',
        // Revisión de Ailton: el deber de conservar copia propia de las
        // exportaciones pasa del punto 4 al punto 8.
        '1.8' => 'f9e643e9c5cf34dc81286f01d43931c6756e0f6fde8595a94a0e5500172a1178',
        // Tipo de licencia en el punto 9 y menos definiciones.
        '1.9' => 'eef49bc20b48e7b295100435513c9e437198f2dce394f21dc87e8740270b68bc',
        '1.10' => 'f18f12b5307b185e42aaeca5c334e5bcc7dcb44f89fa3821afb557944e1e4273',
    ],
];
