# Plan de pruebas — FootwearPoint

**Historia:** E19-09 (#108) define el formato · E19-10 (#109) pide ejecutarlo
**Tarea:** U14 (#274) — ejecutar y registrar resultados antes del ensayo
**Versión probada:** commit `82530fa` · 27-nov-2026
**Sprint:** 5 (23-oct → 01-dic-2026)

---

## Qué es y qué no es este documento

Este documento registra **pruebas ejecutadas con su resultado**, en el formato de
ocho columnas que pide la guía de evaluación: tipo, descripción, criterios de
aceptación y liberación, instrumentos, entorno, propietario, resultado y acción
correctiva. Cubre prueba **funcional**, de **seguridad** y de **experiencia de
usuario**, en **web y app móvil**.

Dos cosas que NO hace, a propósito:

1. **No repite lo que ya prueba la automatización.** El proyecto tiene 2 348
   pruebas automáticas que corren en cada cambio. Volver a listarlas a mano
   sería papel: nadie las ejecutaría, y afirmaría verificación manual de cosas
   que nadie verificó a mano. La sección 1 las cita como evidencia y dice cómo
   reproducirlas.
2. **No declara probado lo que no se probó.** La sección 4 lista lo que quedó
   fuera, con el motivo. Un plan que solo enseña lo que salió bien no sirve para
   decidir si se puede liberar.

---

## 1. Lo que ya está probado automáticamente

Esto se ejecuta solo y es la base sobre la que descansa todo lo demás.

| Suite | Archivos | Pruebas | Resultado |
|---|---|---|---|
| PHP / Laravel | 269 | **2 348** · 15 316 aserciones | 0 fallos |
| Flutter (app) | 35 | **234** | 0 fallos |

Cómo reproducirlo:

```
php artisan test          # desde la raíz
cd mobile && flutter test
```

Cubre 43 áreas, entre ellas accesibilidad, auditoría, autenticación, catálogo,
ciclo, marketplace, Mercado Pago, pedidos, seguridad, stock, suscripción, tienda,
vales y venta directa.

**Regla de la casa:** cada prueba nueva se verifica quitando el arreglo a mano,
para confirmar que de verdad atrapa su regresión. Una prueba que pasa con y sin
el arreglo no prueba nada.

---

## 2. Pruebas manuales ejecutadas

Aquí va lo que la automatización **no puede ver**: el bucket real, el worker de
producción, un teléfono, el navegador, y las reglas de negocio de punta a punta.

### 2.1 Funcionales

| Columna | F-01 |
|---|---|
| **Tipo** | Funcional |
| **Descripción** | Aprobar un catálogo leído con IA (26 productos) y pasarlo al catálogo maestro |
| **Criterios de aceptación y liberación** | Entran los 26 sin duplicados; la pantalla muestra avance y no un error; la auditoría registra quién aprobó; el catálogo cierra en «aprobado» |
| **Instrumentos** | Navegador; logs de Railway (web y worker); pantalla de Auditoría |
| **Entorno** | **Producción** · footwearpoint.app · 27-nov 21:25 UTC |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** 26/26 (16 nuevos, 10 reutilizados), 266 variantes, 23 s en el worker, 0 fatales, auditoría completa con usuario |
| **Acción correctiva** | Repetir con un catálogo de >30 productos nuevos: esta corrida duró 23 s y el límite era 30, así que no probó el arreglo bajo carga |

| Columna | F-02 |
|---|---|
| **Tipo** | Funcional |
| **Descripción** | Un cliente mayorista arma y envía un pedido desde la app; la distribuidora lo recibe en el panel |
| **Criterios de aceptación y liberación** | El pedido llega con folio, estado, total y líneas correctos, y es visible en los dos entornos |
| **Instrumentos** | Emulador Android API 35; Laravel local; navegador; consultas a la base |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** PED-20261127-0001, $3,398.00, 2 líneas (tallas 24 y 25). Idéntico en app, base de datos y panel |
| **Acción correctiva** | Ninguna |

| Columna | F-03 |
|---|---|
| **Tipo** | Funcional |
| **Descripción** | Ciclo de compra: cerrar, solicitar a fábrica, marcar en tránsito y marcar recibido |
| **Criterios de aceptación y liberación** | El consolidado por variante suma bien; cada paso mueve los estados que le tocan y ninguno más; el cliente se entera de lo que le importa |
| **Instrumentos** | Navegador; consultas a la base |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** Consolidado correcto (talla 24 ×1, talla 25 ×1). «Cerrar ciclo» no tocó pedidos, como advertía. «En tránsito» tampoco, por diseño documentado |
| **Acción correctiva** | Ninguna |

| Columna | F-04 |
|---|---|
| **Tipo** | Funcional |
| **Descripción** | Entregar el pedido cobrando el saldo |
| **Criterios de aceptación y liberación** | No se puede entregar con saldo pendiente; al cobrar se libera; queda el pago registrado y el cliente avisado |
| **Instrumentos** | Navegador; consultas a la base; lectura del código del servicio |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** Pago PAG-20261127-0001 ($3,398.00 efectivo, aplicado), pedido en «Entregado», 5 filas de auditoría |
| **Acción correctiva** | Ninguna |

| Columna | F-05 |
|---|---|
| **Tipo** | Funcional |
| **Descripción** | Descuento de mayoreo por línea: que el revendedor vea su ganancia |
| **Criterios de aceptación y liberación** | El porcentaje se aplica al precio de catálogo; el precio propio por producto le gana al de línea; la app lo refleja |
| **Instrumentos** | Navegador; emulador; consultas a la base |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** Con 25%: $1,699 → $1,274.25 y «Ganancia estimada: $424.75». El producto con precio propio se quedó en $1,990.00 y no tomó el descuento |
| **Acción correctiva** | **Configurar el porcentaje en producción, en cada distribuidora.** Sin él la app dice «Ganancia estimada: $0.00» en todos los productos |

### 2.2 Seguridad

| Columna | S-01 |
|---|---|
| **Tipo** | Seguridad |
| **Descripción** | Control de acceso sin sesión: panel, API y archivos sensibles |
| **Criterios de aceptación y liberación** | Ninguna ruta del panel responde a un anónimo; la API exige token; no hay respaldos ni configuración expuestos |
| **Instrumentos** | `curl` sin cookies ni token |
| **Entorno** | **Producción** · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** 10 rutas del panel → 302 a /login · 5 endpoints de API → 401 · `/.env`, `/.git/config`, `/storage/logs/laravel.log`, `/telescope`, `/phpinfo.php` → 404 |
| **Acción correctiva** | Ninguna. Nota: los logs muestran bots sondeando `/dump.sql.gz`, `/backup.sql.gz` y similares. Es ruido normal de internet y no encuentran nada, pero conviene no subir respaldos a `public/` nunca |

| Columna | S-02 |
|---|---|
| **Tipo** | Seguridad |
| **Descripción** | Cabeceras de seguridad del sitio público |
| **Criterios de aceptación y liberación** | CSP, HSTS, anti-sniffing, anti-framing, referrer y permisos de dispositivo presentes y con valores útiles |
| **Instrumentos** | `curl -D -` |
| **Entorno** | **Producción** · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** CSP con nonce; HSTS un año con subdominios; `nosniff`; `SAMEORIGIN`; `strict-origin-when-cross-origin`; cámara, micrófono, ubicación y USB deshabilitados |
| **Acción correctiva** | Ninguna |

| Columna | S-03 |
|---|---|
| **Tipo** | Seguridad |
| **Descripción** | No se puede entregar un pedido con saldo pendiente |
| **Criterios de aceptación y liberación** | La regla vive en el servidor, no solo en la pantalla |
| **Instrumentos** | Navegador; lectura de `EntregaPedidoAction` |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** Tres guardas independientes en el servidor: rol (`esDeLaCasa`, 403), estado («solo un pedido que ya llegó») y dinero («cobra el saldo pendiente»). El botón deshabilitado es comodidad, no el control |
| **Acción correctiva** | Ninguna |

| Columna | S-04 |
|---|---|
| **Tipo** | Seguridad |
| **Descripción** | La auditoría dice quién hizo cada cosa y desde dónde, incluso cuando la hace un worker |
| **Criterios de aceptación y liberación** | Las filas registran el usuario real; la IP es la de quien pidió el trabajo o vacía, nunca una falsa |
| **Instrumentos** | Pantalla de Auditoría en producción; pruebas automáticas |
| **Entorno** | **Producción** y local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada con corrección.** Las 300+ filas de la aprobación conservaron el usuario. La IP salía `127.0.0.1` (la del servidor); se corrigió para pasar la del solicitante y guardar vacío cuando no la hay |
| **Acción correctiva** | Hecha: commit `78996b9`, con 6 pruebas automáticas |

### 2.3 Experiencia de usuario

| Columna | E-01 |
|---|---|
| **Tipo** | Experiencia de usuario |
| **Descripción** | Consentimiento de aviso de privacidad y términos, en app y en web |
| **Criterios de aceptación y liberación** | Se muestra la versión; la casilla viene desmarcada; el botón no se activa sin marcarla; hay salida para quien no acepta; la regla aplica en los dos entornos |
| **Instrumentos** | Emulador Android; navegador |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** Aviso v1.4 (21-nov) y Términos v1.4 (13-nov) en ambos. Explica el re-consentimiento: «te los pedimos otra vez porque cambiaron». «No acepto, cerrar sesión» presente. El panel bloqueó `/pedidos` hasta aceptar |
| **Acción correctiva** | Ninguna |

| Columna | E-02 |
|---|---|
| **Tipo** | Experiencia de usuario |
| **Descripción** | La app avisa al cliente de lo que le importa del ciclo, y nada más |
| **Criterios de aceptación y liberación** | Avisos legibles, accionables y sin ruido de estados internos; la pantalla de inicio refleja el estado real |
| **Instrumentos** | Emulador Android; consultas a la base |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** Tres avisos en todo el ciclo: llegada, listo para recoger (con fecha límite) y entrega. Ninguno por estados internos de fábrica. Pedidos en curso, saldo y estado se actualizaron solos |
| **Acción correctiva** | Nit: «Recibido» y «Listo para entrega» comparten el título «ya está en sucursal» aunque sus cuerpos difieren. Conviene que el segundo diga «ya está listo para recoger» (`NotificarCambioEstadoPedidoAction.php:184`) |

| Columna | E-03 |
|---|---|
| **Tipo** | Experiencia de usuario |
| **Descripción** | La app trata bien los errores: sesión vencida y validación de formulario |
| **Criterios de aceptación y liberación** | Nada se cuelga ni se cae; los mensajes dicen qué hacer |
| **Instrumentos** | Emulador Android |
| **Entorno** | Local · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** Token vencido → «Tu sesión expiró. Vuelve a iniciar sesión.» Sin contraseña → «Escribe tu contraseña.» con el campo en rojo |
| **Acción correctiva** | Ninguna |

| Columna | E-04 |
|---|---|
| **Tipo** | Experiencia de usuario |
| **Descripción** | Disponibilidad y tiempos del sitio público |
| **Criterios de aceptación y liberación** | Las pantallas públicas responden y no tardan de más |
| **Instrumentos** | `curl` con medición de tiempo |
| **Entorno** | **Producción** · 27-nov |
| **Propietario** | Ailton |
| **Resultado** | **Aprobada.** `/`, `/marketplace`, `/login`, `/aviso-privacidad`, `/up` y `/sin-conexion` → 200, entre **0.28 s y 0.51 s** |
| **Acción correctiva** | Ninguna |

---

## 3. Defectos encontrados y su estado

| # | Qué | Severidad | Estado |
|---|---|---|---|
| D-01 | Aprobar un catálogo moría a los 30 s con «Maximum execution time» y la pantalla mostraba un error aunque los productos entraban | Alta | **Corregido** — pasó a la cola (PR #353), verificado en producción |
| D-02 | La auditoría de lo que hace el worker guardaba `127.0.0.1` en vez de la IP real | Media | **Corregido** — PR #364 |
| D-03 | El APK no compilaba: AGP 9.1.0 por debajo del mínimo de Flutter | Media | **Corregido** — PR #364 |
| D-04 | Sin descuento por línea, la app dice «Ganancia estimada: $0.00» en todos los productos | Media | **Configuración.** Hecho en local; **falta en producción, por distribuidora** |
| D-05 | La app guarda el catálogo en caché: un cambio de precio no llega a una app ya abierta hasta reiniciarla | Media | **Abierto** — tarjeta pendiente |
| D-06 | «Recibido» y «Listo para entrega» comparten título de notificación | Baja | **Abierto** |
| D-07 | Mientras el envío va en tránsito, el cliente sigue viendo «Solicitado fábrica» | Baja | **Abierto** — es por diseño; decisión de producto |
| D-08 | Flutter advierte que pedirá AGP ≥ 9.3.1 y Gradle ≥ 9.5.0 «pronto» | Baja | **Abierto** — para después de la defensa |

---

## 4. Lo que NO se probó, y por qué

Se deja escrito para que nadie suponga que está cubierto.

| Área | Motivo | Quién puede hacerlo |
|---|---|---|
| **Mercado Pago de punta a punta** | Requiere credenciales y una tarjeta de prueba del proveedor | Quien tenga acceso a la cuenta |
| **Correo real** (recuperación, confirmación, avisos) | Enviar correos a buzones reales es un acto con consecuencias; no se hace sin pedirlo | Ailton |
| **Push (FCM) en un teléfono real** | El registro del dispositivo sí se verificó (`/api/dispositivos-fcm`); la llegada de la notificación al aparato, no | Ailton, con su teléfono |
| **Deep links** (`/abrir`), cámara y subida de foto de perfil | Necesitan un aparato real | Ailton |
| **Vales, cambios y devoluciones** | Sin datos de partida en local y sin tiempo en esta tanda | Siguiente tanda |
| **Punto de venta, stock y corte de caja** | Lo mismo | Siguiente tanda |
| **Suscripción y periodo de gracia** | Depende de fechas; se prueba mejor con viaje en el tiempo, en automático | Ya cubierto en parte por la suite |
| **La app contra producción** | Exigiría escribir en el aparato la contraseña de una cuenta real | Ailton |
| **Subdominios por distribuidora en producción** | No se alcanzó | Siguiente tanda |

---

## 5. Antes del ensayo

Lo mínimo que hay que dejar hecho, en orden de riesgo:

1. **Poner el descuento de mayoreo por línea en producción**, en **cada**
   distribuidora que se vaya a enseñar. Es lo que se ve en pantalla frente al
   jurado y hoy diría «Ganancia estimada: $0.00».
2. **Aprobar un catálogo en producción** con el código nuevo ya desplegado, para
   que nadie lo vea por primera vez durante la demo.
3. Dejar claro quién enseña qué, y con qué cuenta entra cada uno.
