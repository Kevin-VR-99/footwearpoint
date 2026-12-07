# Demo, preguntas de defensa y evidencias — legal, publicación, cuentas y app

TG-398 (K44). Es la aportación de esta área a tres cosas que arma el equipo:
el guion de la demo (K16), el banco de preguntas de defensa (K29) y las
evidencias de cierre.

Actualizado el 29/11/2026, con el cierre del sprint adelantado al 30/11.

---

## 1. Filas para el guion de la demo

Cuatro bloques. El tiempo es de ensayo, no de reloj en la defensa.

**Antes de empezar:** tener una cuenta de prueba que todavía no haya aceptado
la versión vigente de los documentos, un celular Android sin la app y una
CLABE de prueba. Nada de esto debe ser de una persona real. Desde el 29/11 los
términos van en la 1.5, así que cualquier cuenta que haya aceptado la 1.4 sirve,
siempre que nadie entre con ella antes de la demo.

### Bloque 1 — La app se descarga y es nuestra (≈2 min)

| Qué se hace | Qué se dice |
|---|---|
| Abrir https://footwearpoint.app y tocar el botón de descarga | «La app se baja desde un enlace público, sin iniciar sesión» |
| Instalar el APK en el celular | «Está firmada con la llave del proyecto. Android solo acepta una actualización si viene firmada con la misma llave» |
| Mostrar el permiso de notificaciones | «De sus 6 permisos, este es el único que le pregunta a la persona. No pide cámara, ubicación, micrófono ni contactos» |

**Si Uptodown ya publicó la ficha,** enseñarla aquí. Si no, decir que está en
revisión y enseñar el release v1.3.4 de GitHub, que trae el mismo APK. El
enlace público que pide la rúbrica ya funciona sin depender de ninguna tienda.

### Bloque 2 — Los documentos legales tienen versión (≈2 min)

| Qué se hace | Qué se dice |
|---|---|
| Entrar al panel con la cuenta de prueba | «Esta cuenta aceptó una versión anterior, así que antes de seguir tiene que aceptar la vigente» |
| Abrir el aviso o los términos desde /legales | «Cada documento tiene su versión y su fecha» |
| Aceptar y llegar al panel | «Se guarda qué versión aceptó, cuándo y desde qué IP, sin borrar las aceptaciones anteriores» |
| Entrar a la app con otra cuenta pendiente | «La app pide lo mismo, y la versión la pone el servidor, no el celular» |

**Lo que hay que decir sin rodeos:** los textos describen lo que hace el
sistema y se redactaron con base en la ley de datos personales de 2025. No
afirmar que cumplen la ley: para operar comercialmente se revisarían con un
abogado.

### Bloque 3 — La auditoría dice quién entró y qué cambió (≈2 min)

| Qué se hace | Qué se dice |
|---|---|
| Abrir /auditoria y filtrar por «Sesiones» | «Cada inicio y cierre de sesión queda con persona, fecha y hora, en el panel y en la app» |
| Cambiar un dato en Configuración general | «Se guarda solo lo que cambió, con su valor anterior y el nuevo» |
| Guardar una CLABE de prueba y abrir su registro | «La CLABE queda enmascarada: solo se ven los últimos 4 dígitos. Las contraseñas y los tokens nunca se guardan» |

### Bloque 4 — El admin general ve a su personal (≈1 min)

| Qué se hace | Qué se dice |
|---|---|
| Abrir /admin/usuarios y filtrar por rol o distribuidora | «Aquí está el personal de toda la plataforma. Los clientes no aparecen» |
| Abrir una ficha | «Roles por distribuidora, último inicio de sesión y movimientos» |
| Señalar los botones de la ficha, sin usarlos | «Desde aquí se cambia el correo o el rol, se restablece la contraseña y se desactiva o borra a alguien. Cada cambio pide la contraseña del admin general y queda en la auditoría. Ninguna pantalla muestra contraseñas» |

---

## 2. Preguntas de defensa

Nueve, con lo que hay que contestar. La tarjeta pide cuatro como mínimo; las
otras son margen por si el jurado se mete por otro lado.

**1. ¿Por qué firmar la app con una llave propia?**

Porque Android solo instala una actualización si viene firmada con la misma
llave que la versión instalada. Con la llave de depuración no se puede publicar
en serio, y cambiar de llave obliga a desinstalar una vez. La llave original
vive fuera del repositorio y tiene un respaldo cifrado; si se perdiera, ya no
se podría actualizar la app para quien la tiene instalada.

**2. ¿Qué permisos pide la app y por qué tan pocos?**

Seis, y solo uno se le pregunta a la persona: las notificaciones. Los demás son
internet, estado de la red y los que necesita Firebase para recibir avisos, más
uno interno de Android. Las fotos del perfil y del comprobante se eligen con el
selector del sistema, que entrega solo la foto escogida; por eso la app no pide
acceso al almacenamiento.

**3. ¿Qué pasa cuando cambia el aviso de privacidad o los términos?**

Cada documento tiene su versión. Al subirla, quien aceptó una anterior tiene que
aceptar la nueva, en el panel y en la app. La versión la pone el servidor: antes
la app mandaba «1.0» fija. Se conserva el historial, una fila por cuenta,
documento y versión. Y una prueba guarda la huella de cada texto: si alguien
cambia el texto sin subir la versión, la prueba falla. Ejemplo real: el 29/11
los términos pasaron a la 1.5 porque los planes empezaron a cobrar $10 al mes por
cada cliente mayorista de más, y un cargo nuevo tiene que estar en el contrato.

**4. ¿El aviso y los términos cumplen la ley?**

No lo afirmamos. Describen lo que el sistema hace de verdad y se redactaron con
base en la LFPDPPP publicada el 20/03/2025 y, para la mensualidad, en el
artículo 76 Bis de la LFPC. Desde el 27/11 muestran el domicilio del
responsable en Ocosingo, quién atiende las solicitudes ARCO y los tribunales
competentes. Para operar comercialmente se revisarían con un abogado.

**5. ¿Qué tipo de licencia tiene?**

Software propietario, con todos los derechos reservados. La web se ofrece como
servicio por suscripción mensual (SaaS) y la app se distribuye sin costo
(freeware); en los dos casos el uso se rige por los términos, que hacen de
contrato de licencia de usuario final. El proyecto traía «MIT» heredado de la
plantilla de Laravel; el equipo confirmó el 25/10/2026 que es propietario, por
eso hay un archivo LICENSE y composer.json dice «proprietary». Las bibliotecas
de código abierto (Laravel, Livewire, Tailwind y Vite con MIT; Flutter con BSD
de 3 cláusulas) conservan su propia licencia. Desde los términos 1.9 esto está
escrito en el punto 9.

**6. ¿Dónde se guarda la IP?**

En la auditoría: inicios y cierres de sesión del panel, y las acciones hechas
desde el panel o desde la app (por ejemplo un pago o un cambio de perfil). El
inicio y cierre de sesión en la app no guardan IP. También en la aceptación de
los documentos y, hasta 90 días, en los límites de intentos (inicio de sesión,
restablecer contraseña y solicitud de alta). La auditoría se borra a los 12
meses. Todo eso lo declara el aviso 1.9, en los puntos 2 y 4.

**7. ¿Cómo evitan que un dato sensible termine en la auditoría?**

Hay un filtro único por el que pasa todo lo que se registra. Quita contraseñas,
tokens y credenciales, y enmascara la CLABE, incluso si una pantalla los manda
por error y aunque vengan dentro de otro dato. Además se guarda solo lo que
cambió, no el registro completo.

**8. ¿Por qué no está en Google Play?**

Hoy se distribuye como APK firmado, con descarga directa desde la página y en
el release v1.3.4 de GitHub. Uptodown la tiene en revisión después de dos
rechazos genéricos, y Aptoide solo revisa apps nuevas con una suscripción de
pago, que no se contrató. Google Play queda como siguiente paso. No hay versión
para iPhone: el proyecto móvil solo tiene Android.

**9. ¿Dónde se guardan los comprobantes de transferencia?**

En un bucket privado de Cloudflare R2, bajo una carpeta por distribuidora y por
pedido. No tienen URL pública: el archivo lo entrega el servidor y solo a quien
puede ver ese pedido. Antes se guardaban en el disco del servidor y se perdían
en cada despliegue. Lo probamos en producción el 27/11: el comprobante de un
pedido de prueba siguió abriendo después de volver a desplegar. Subirlo no
registra el pago; el pago cuenta cuando la distribuidora lo confirma.

---

## 3. Evidencias

### Lo que ya está y solo hay que enlazar

| Área | Evidencia | Dónde |
|---|---|---|
| Licencia | LICENSE y datos del proyecto | [PR #295](https://github.com/Kevin-VR-99/footwearpoint/pull/295) |
| Publicación | Firma del APK y custodia de la llave | [PR #296](https://github.com/Kevin-VR-99/footwearpoint/pull/296) |
| Publicación | Preparación para Uptodown | [PR #297](https://github.com/Kevin-VR-99/footwearpoint/pull/297) |
| App | Arreglos antes de publicar | [PR #309](https://github.com/Kevin-VR-99/footwearpoint/pull/309) |
| App | Versión 1.3.4+9 | [PR #329](https://github.com/Kevin-VR-99/footwearpoint/pull/329) |
| Legal | Versión por documento y nueva aceptación | [PR #322](https://github.com/Kevin-VR-99/footwearpoint/pull/322) |
| Legal | Aviso de privacidad | [PR #324](https://github.com/Kevin-VR-99/footwearpoint/pull/324) |
| Legal | Términos y condiciones | [PR #325](https://github.com/Kevin-VR-99/footwearpoint/pull/325) y [PR #330](https://github.com/Kevin-VR-99/footwearpoint/pull/330) |
| Auditoría | Inicios y cierres de sesión | [PR #331](https://github.com/Kevin-VR-99/footwearpoint/pull/331) |
| Auditoría | Acciones que no se registraban | [PR #332](https://github.com/Kevin-VR-99/footwearpoint/pull/332) |
| Legal | Aviso de privacidad 1.4 | [PR #347](https://github.com/Kevin-VR-99/footwearpoint/pull/347) |
| Legal | Domicilio, ARCO y tribunales en producción | /aviso-privacidad y /terminos en footwearpoint.app |
| Legal | Términos 1.5: clientes mayoristas por plan y su cargo extra | [PR #376](https://github.com/Kevin-VR-99/footwearpoint/pull/376) |
| Cuentas | Listado y ficha del personal | [PR #337](https://github.com/Kevin-VR-99/footwearpoint/pull/337) |
| Cuentas | Correo, rol y contraseña desde la ficha | [PR #340](https://github.com/Kevin-VR-99/footwearpoint/pull/340) |
| Cuentas | Desactivar, reactivar y borrar personal | [PR #345](https://github.com/Kevin-VR-99/footwearpoint/pull/345) |
| Pagos | Comprobantes de transferencia en R2 | [PR #346](https://github.com/Kevin-VR-99/footwearpoint/pull/346) |
| Publicación | APK 1.3.4 en GitHub | [Release v1.3.4](https://github.com/Kevin-VR-99/footwearpoint/releases/tag/v1.3.4) |
| Publicación | Documento de Publicación del Software (portada, 4 secciones y anexos con el aviso 1.4 y los términos 1.5) | Carpeta Sprint_5 del Drive |

### Capturas que faltan tomar

Conviene tomarlas **en producción** y con cuentas de prueba:

1. La página de inicio con el botón de descarga de la app.
2. La pantalla de aceptación en el panel, con las versiones pendientes.
3. La misma pantalla en la app.
4. La auditoría filtrada por «Sesiones».
5. Un registro con su valor anterior y el nuevo.
6. Un registro de datos bancarios con la CLABE enmascarada.
7. El listado de usuarios del admin general y una ficha.
8. El release v1.3.4 de GitHub, y la ficha de Uptodown si ya está publicada.
9. Un pedido con su comprobante de transferencia y la descarga desde el panel.

### Pendiente de esta área

Las 5 cuentas de admin general (K27): cada integrante da de alta la suya y
comprueba que entra al panel.
