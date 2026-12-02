# RetroFix · Juega. Otra vez.

Aplicación académica para reparar consolas de todas las generaciones, comprar y vender videojuegos y gestionar solicitudes de suscripciones Xbox y PlayStation. PHP 8, PDO, MySQL/MariaDB, HTML, CSS y JavaScript; sin frameworks ni dependencias externas.

## Aplicación publicada

- [Abrir RetroFix](https://retrofix.site.je/index.php)
- [Iniciar sesión](https://retrofix.site.je/index.php?p=login)

Alojamiento: InfinityFree, con PHP y MySQL. La estructura y los datos iniciales se importaron desde phpMyAdmin. La conexión se configura mediante `config/local.php` en el alojamiento, fuera del repositorio. Las contraseñas de evaluación se comparten en privado.

Los pasos siguientes permiten ejecutar otra copia en un equipo local; no es necesario encender XAMPP para visitar la versión publicada.

## Abrir en este equipo

1. Iniciar MySQL desde XAMPP (puerto 3308).
2. Abrir `Iniciar-RetroFix.cmd` y mantener la ventana abierta.
3. Visitar http://127.0.0.1:8080.

Si el servidor ya está iniciado, basta con abrir el enlace. El servidor de desarrollo escucha únicamente en este equipo; no es un despliegue público.

## Cuentas académicas

| Rol | Correo |
| --- | --- |
| Administrador | admin@retrofix.com |
| Especialista | especialista@retrofix.com |
| Cliente | cliente1@gmail.com |
| Otro cliente | cliente2@gmail.com |

En una instalación nueva, el instalador genera una contraseña aleatoria distinta para cada cuenta y la muestra únicamente en la consola al crearlas. Guárdalas en privado. Las instalaciones existentes conservan sus contraseñas y no se modifican al actualizar el código. No publicar contraseñas en GitHub.

## Instalación nueva

1. Importar `database.sql` desde phpMyAdmin. Es aditivo: no contiene DROP TABLE.
2. Revisar conexión: por defecto 127.0.0.1, puerto 3308, base retrofix, root sin contraseña, exclusiva para XAMPP local.
3. Para otra configuración copiar `config/local.example.php` como `config/local.php` y ajustar los datos. También se admiten RETROFIX_DB_HOST, PORT, NAME, USER y PASS.
4. Ejecutar desde esta carpeta: `C:\xampp\php\php.exe app/install.php`. Crea tablas, importa los datos anteriores si existen y agrega catálogo de demostración. Es seguro repetir el instalador: no duplica la importación ni el catálogo.
5. Abrir el iniciador indicado arriba.

Alternativa Apache: colocar el proyecto en htdocs/retrofix y abrir http://localhost/retrofix/ con Apache y MySQL activos. Se necesita AllowOverride para aplicar los archivos .htaccess. No se actualizó la copia antigua de htdocs en esta entrega: el enlace 8080 usa esta carpeta de trabajo.

## Funcionalidades y recorrido

- Público: portada, servicios, catálogo con búsqueda y filtros, detalle de videojuegos, planes, registro e inicio de sesión.
- Cliente: espacio personal sin navegación promocional, perfil, solicitudes con fotografía opcional, cotizaciones, citas, seguimiento, bolsa, pedidos, ofertas de juegos usados, suscripciones, historial y comprobantes.
- Especialista: únicamente reparaciones asignadas, diagnóstico, trabajo realizado, piezas, pruebas y bitácora.
- Administración: cotizaciones versionadas, asignación, agenda, recepción y entregas, inventario, compras a clientes, planes, cuentas y roles, pagos, reportes y auditoría.
- Asistentes: Rifi para clientes (describe juegos, planes y servicios) y el asistente del equipo (estadísticas de ventas e inventario). Ver [Asistentes conversacionales](#asistentes-conversacionales-chatbots).

### Reparación

Solicitud → cotización → aceptación → asignación → diagnóstico → reparación → pruebas → terminada → pago de prueba → entrega → reseña.

Rechazar una cotización no autoriza el trabajo. Una nueva versión requiere aceptación y pausa los trabajos ya asignados. Las versiones y avances anteriores permanecen en el expediente. Las citas usan intervalos de 30 minutos, con una atención de taller por horario. Una reparación terminada no equivale a una entregada.

### Venta de videojuegos

Bolsa → confirmación con revisión de precio y stock → pedido → pago de prueba → entrega en taller. La confirmación descuenta existencias con una transacción y bloqueos. Los pedidos guardan título, condición y precio históricos. Repetir la confirmación no crea otro pedido. Cancelar antes de entregar restaura stock una sola vez y marca un reembolso simulado si había pago.

### Compra de juegos al cliente

Oferta → valoración del administrador → aceptación del cliente → recepción e inspección → incorporación de una unidad al inventario → pago simulado al vendedor. Una oferta pendiente no crea existencias. RetroFix compra al cliente; no es un mercado de ventas entre particulares.

### Suscripciones

Selección → revisión de plataforma, duración, región e importe → solicitud → pago de prueba → entrega de referencia DEMO. Puede solicitarse renovación de una entrega anterior. Las condiciones confirmadas no cambian con el catálogo. Las fechas de vigencia se capturan expresamente; si no se conocen, quedan sin verificar.

## Suscripciones y logotipos

La tienda ofrece planes de demostración de videojuegos (Xbox Game Pass, PlayStation Plus, Nintendo Switch Online, EA Play, Ubisoft+, Discord Nitro), música (Spotify, Apple Music, Deezer), video y series (Netflix, Disney+, Prime Video, Max, YouTube Premium, Crunchyroll) y productividad y estudio (Microsoft 365 con Office, Duolingo). La página **Suscripciones** los agrupa por categoría con filtros, y el asistente entiende preguntas como “¿tienen Spotify?”, “planes de series” o “¿venden Office?”.

- La lista de servicios, su categoría y su logo están en `servicios_suscripcion()` (app/bootstrap.php). El catálogo de planes de ejemplo está en `app/catalogo_suscripciones.php`.
- **Instalación existente (InfinityFree/phpMyAdmin):** importa `actualizacion-suscripciones.sql`. Amplía la columna de plataforma y agrega los planes sin duplicarlos; es seguro repetirlo. En local, `php app/install.php` hace lo mismo.
- Los planes genéricos “· demo” del catálogo inicial quedan ocultos (no se borran, por si tienen solicitudes).
- Precios ilustrativos: no son ofertas oficiales ni activan cuentas reales.

Los logotipos son marcas registradas de sus titulares y se muestran solo para identificar cada servicio en este proyecto académico. Se guardan como SVG locales en `assets/images/logos/`:

| Servicio | Archivo | Origen |
| --- | --- | --- |
| Spotify | `spotify.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| PlayStation | `playstation.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Netflix | `netflix.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| YouTube | `youtube.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Crunchyroll | `crunchyroll.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Discord | `discord.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Apple Music | `applemusic.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Max | `max.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| EA | `ea.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Ubisoft | `ubisoft.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Deezer | `deezer.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Duolingo | `duolingo.svg` | Simple Icons 16.39.0 (CC0-1.0) |
| Xbox | `xbox.svg` | Wikimedia Commons (dominio público) |
| Nintendo Switch | `nintendo.svg` | Wikimedia Commons (dominio público) |
| Prime Video | `primevideo.svg` | Wikimedia Commons (dominio público) |
| Disney+ | `disneyplus.svg` | Wikimedia Commons (dominio público) |
| Microsoft 365 | `microsoft365.svg` | Wikimedia Commons (dominio público) |

## Portadas de videojuegos

Cada juego muestra la imagen `assets/images/juegos/<SKU>.jpg` (también `.png` o `.webp`) si existe; si no, se dibuja una composición editorial. El administrador puede subir, reemplazar o quitar la portada desde **Inventario → Editar**. La imagen se valida como JPG, PNG o WebP de hasta 3 MB, se vuelve a codificar a 720 px como máximo (sin metadatos) y se guarda con el SKU como nombre. Al publicar en el hosting, sube también la carpeta `assets/images/juegos` y asegúrate de que tenga permisos de escritura si se van a subir portadas desde el panel.

Portadas incluidas (Wikipedia en inglés, uso no comercial con fines de identificación):

| SKU | Juego | Archivo de origen |
| --- | --- | --- |
| RF-001 | Horizon Forbidden West | Horizon_Forbidden_West_cover_art.jpg |
| RF-002 | Forza Horizon 5 | Forza_Horizon_5_cover_art.jpg |
| RF-003 | The Legend of Zelda: Tears of the Kingdom | The_Legend_of_Zelda_Tears_of_the_Kingdom_cover.jpg |
| RF-004 | Halo Infinite | Halo_Infinite.png |
| RF-005 | Gran Turismo 7 | Gran_Turismo_7_cover_art.jpg |
| RF-006 | Super Mario Odyssey | Super_Mario_Odyssey.jpg |

## Asistentes conversacionales (chatbots)

RetroFix incluye dos asistentes que funcionan **completamente en local**, dentro del mismo servidor PHP: no usan servicios externos de IA ni claves de API. Interpretan la pregunta con reglas y palabras clave (sin acentos ni mayúsculas) y responden con datos vivos de MySQL. Se abren con el botón flotante de cualquier página o desde **Asistente** en el menú (`index.php?p=asistente`).

### 1. Rifi · asistente para clientes (describe productos)

Disponible para visitantes y clientes.

| Pregunta de ejemplo | Respuesta |
| --- | --- |
| “Háblame de Halo Infinite”, “zelda precio” | Ficha del juego: descripción, precio, condición, formato, género, existencias y copias vendidas, con enlace a la ficha. |
| “Juegos de Switch de menos de $900”, “juegos usados de PS5”, “juegos baratos” | Catálogo filtrado por plataforma, condición y precio. |
| “Recomiéndame algo de carreras” | Recomendación según género, plataforma, precio y popularidad. |
| “Planes de Xbox” | Planes de suscripción con duración y precio. |
| “Mi consola no enciende”, “mi control tiene drift” | Orientación por síntoma, pasos previos y servicio sugerido. |
| “¿Cómo va mi reparación?”, “RF-00001”, “mis pedidos” | Estado y bitácora de las operaciones propias (requiere sesión de cliente). |
| “¿Cómo pago?”, “¿cuánto tarda?”, “quiero vender un juego” | Preguntas frecuentes del negocio. |

### 2. Asistente del equipo (estadísticas de ventas)

Disponible para administración y especialistas. El administrador obtiene estadísticas; el especialista, su cola de trabajo (las ventas le están restringidas). El equipo también puede probar a Rifi desde la pestaña **Vista de clientes**.

| Pregunta de ejemplo | Respuesta |
| --- | --- |
| “¿Cuánto vendimos este mes?”, “resumen de ventas de hoy” | Ingresos cobrados por línea de negocio, pedidos, unidades y cancelaciones, con gráfica. |
| “Top 5 más vendidos de la semana” | Ranking de videojuegos por unidades e importe. |
| “Ventas por día de los últimos 30 días” | Gráfica de columnas diaria, promedio y mejor día. |
| “Compara con el mes pasado” | Variación contra el mismo tramo del mes anterior. |
| “Ventas por plataforma”, “ticket promedio”, “métodos de pago”, “mejores clientes” | Indicadores de venta. |
| “Inventario bajo”, “¿qué está agotado?” | Títulos con 2 unidades o menos y prioridad para resurtir. |
| “Estado del taller”, “reseñas” | Expedientes por estado, carga por especialista y satisfacción. |
| “¿Qué preguntan los clientes?” | Temas más consultados a Rifi y preguntas que no entendió. |
| Especialista: “mis trabajos pendientes”, “próximas citas” | Reparaciones asignadas por etapa y agenda. |

Periodos reconocidos: hoy, ayer, esta semana, este mes, mes pasado, este año, todo el historial y “últimos N días”.

**Datos de prueba para estadísticas (solo local).** `php app/demo_ventas.php` crea ~100 pedidos pagados y algunas suscripciones repartidos en los últimos 75 días para que las gráficas tengan contenido. Es idempotente y no modifica existencias. No ejecutarlo en una base con datos reales.

**Detalles técnicos.** Lógica en `app/chatbot.php`; interfaz en `assets/js/chatbot.js` y `assets/css/chatbot.css`. Endpoint JSON `index.php?p=chat_api` (POST con CSRF, límite de 40 mensajes por minuto, permisos por rol). El navegador dibuja tablas y gráficas con `textContent`, sin insertar HTML, compatible con la política CSP del sitio. Las preguntas se registran en `rf_chat_log` para la estadística de uso; si la tabla no existe en una instalación anterior se crea automáticamente.

## IA local con Ollama

La IA está desactivada por defecto. Ambos asistentes conservan el motor de reglas y los datos de MySQL. Ollama sólo redacta el campo de texto, manteniendo tablas, gráficas, listas y enlaces originales. El navegador se comunica con PHP y PHP consulta exclusivamente direcciones de loopback. No se utiliza una API en la nube.

### Windows

1. Descarga Ollama desde https://ollama.com/download e instálalo.
2. Ejecuta `ollama pull qwen2.5:3b` y prueba `ollama run qwen2.5:3b`. Con 16 GB de RAM puedes evaluar `qwen2.5:7b`, comprobando antes la memoria disponible.
3. Verifica cURL con `C:\xampp\php\php.exe -m | findstr curl`.
4. Copia `config/local.example.php` como `config/local.php`, conservando tu configuración privada de MySQL. En el bloque `ia` establece `activo => true` y el modelo descargado.

```php
'ia' => [
    'activo' => true,
    'url' => 'http://127.0.0.1:11434',
    'modelo' => 'qwen2.5:3b',
    'timeout' => 25,
    'temperatura' => 0.3,
],
```

Las variables RETROFIX_IA_ACTIVO, RETROFIX_IA_URL, RETROFIX_IA_MODELO y RETROFIX_IA_TIMEOUT sobrescriben ese bloque. Sólo se aceptan hosts literales 127.0.0.1, localhost o [::1] con HTTP y sin credenciales, consultas ni rutas. Las redirecciones y proxies están deshabilitados.

Si falta cURL, el modelo no está descargado, Ollama está apagado o la respuesta falla, se usan las reglas. La disponibilidad se guarda 60 segundos por sesión. Para volver a intentarlo inmediatamente tras encender el modelo, abre una sesión nueva o espera ese período. La etiqueta IA local se muestra sólo en respuestas redactadas por el modelo. Los seguimientos también funcionan sin IA y Nueva conversación elimina su contexto.

La velocidad depende del modelo, CPU/GPU y RAM. El timeout produce respaldo de reglas. Liberar la sesión evita bloquearla durante la generación, pero el servidor integrado `php -S` en Windows atiende una petición a la vez y no permite navegar simultáneamente durante ese intervalo. Usa Apache de XAMPP, configurado para servir esta carpeta, si necesitas concurrencia. Esta limitación del servidor no puede eliminarse con session_write_close().

En InfinityFree deja la IA desactivada. Ollama debe estar en la misma computadora que PHP. El modelo recibe únicamente hechos del motor autorizado y texto conversacional de esa sesión. Las cifras inventadas en pesos se rechazan. Un modelo local aún puede redactar otras afirmaciones incorrectas, por lo que tablas y expedientes siguen siendo la referencia.

### Pruebas reproducibles

Con MariaDB local disponible en el puerto 3308 y Python 3, ejecuta desde la raíz `python retrofix/tests/probar_ollama.py`. El script usa sólo la biblioteca estándar, crea una base nueva `retrofix_ollama_qa_<fecha>` y arranca servidores temporales en 8082, 8083 y 11500. Conserva la base QA para inspección. No apuntes esos puertos a otro servicio durante la prueba.

El mock también puede iniciarse con `php -S 127.0.0.1:11500 retrofix/tests/ollama_mock.php`. Las variables MOCK_DELAY (segundos), MOCK_ERROR y MOCK_HALLUCINATION permiten simular lentitud, error 500 y un importe inventado. También acepta ?lento=1 o ?error=1 para pruebas manuales del endpoint. No subir el mock a un servidor público.

## Seguridad y datos

Contraseñas con password_hash/password_verify, sesiones regeneradas al autenticar, cookies HttpOnly/SameSite, CSRF en formularios, consultas preparadas, validación de propiedad y rol, escape de HTML y cabeceras de seguridad. Imágenes JPG/PNG/WebP de hasta 3 MB, nombres aleatorios y acceso mediante un expediente autorizado. Una imagen por solicitud u oferta.

Montos almacenados como centavos enteros. Transacciones para operaciones relacionadas, pagos únicos por operación, comprobantes no fiscales, bitácora de acciones y movimientos de inventario. Desactivación de cuentas sin borrar sus historiales; no se puede desactivar al especialista con trabajos abiertos ni degradar la propia cuenta administrativa.

`storage`, `config`, `app` e `includes` están bloqueados para acceso web directo. Usar el iniciador o dev-router.php con el servidor PHP: ejecutarlo sin el router expondría archivos internos.

## Estructura

- index.php: entrada única.
- app/bootstrap.php: configuración, sesión, PDO, validación y acceso.
- app/actions.php: reglas del negocio y escrituras.
- app/router.php: transacciones, CSRF, rutas y archivos privados.
- app/*views.php, detail.php, ui.php: pantallas y componentes.
- app/schema.sql y database.sql: esquema aditivo.
- app/install.php: instalación, importación y catálogo inicial.
- app/chatbot.php y app/assistant_view.php: asistentes conversacionales y su página.
- app/demo_ventas.php: ventas de demostración para pruebas locales del asistente de estadísticas.
- assets/css/retrofix.css y assets/js/retrofix.js: diseño adaptable e interacciones.
- assets/css/chatbot.css y assets/js/chatbot.js: widget y página de los asistentes.
- assets/css/pegatinas.css y assets/js/pegatinas.js: sistema visual actual (papel pastel, contornos negros, píldoras, stickers, cinta animada, marquesina y apariciones al hacer scroll). Se carga al final y redefine las variables de tema.css; respeta prefers-reduced-motion.
- assets/fonts: Bowlby One (exhibición) e Inter (interfaz), autoalojadas con licencia SIL OFL (archivos OFL-*.txt). No requieren internet.
- assets/css/tema.css: base de colores anterior (variables `--rf-*`), hoy reasignadas por pegatinas.css.
- dev-router.php: servidor local con rutas internas protegidas.
- Las rutas PHP de la primera versión redirigen a la nueva aplicación; su lógica anterior no se ejecuta.

## Respaldo y migración de esta entrega

Respaldo previo en `../tmp/retrofix-backup/original` y `../tmp/retrofix-backup/retrofix-before-v2.sql`. Contienen datos locales: no publicarlos ni subirlos a repositorios.

Se conservaron las tablas anteriores y se importaron 4 usuarios, 3 solicitudes, 2 cotizaciones y 2 citas. Los pagos liquidados se importan con un comprobante interno nuevo; facturas y pagos pendientes anteriores siguen en las tablas originales. Las fotografías anteriores permanecen en los archivos del respaldo, no se transforman automáticamente al nuevo formato privado. No borrar el respaldo hasta revisar los expedientes.

Para respaldar nuevamente, usar mysqldump --single-transaction sobre retrofix y copiar storage/uploads junto con config/local.php a un sitio privado. Para recuperar, importar el respaldo en una base diferente primero y apuntar una copia de la aplicación a ella; no sobreescribir la base actual sin revisión.

## Verificación realizada

201 comprobaciones HTTP automatizadas del recorrido integral, roles, propiedad, CSRF, transiciones, cita duplicada, pago duplicado, reseña única, cancelaciones, reembolsos, compra de usados, suscripciones y comprobantes. Pruebas adicionales: última unidad, restitución de stock, cambio de precio, producto desactivado, registro y bloqueo de archivos privados. Instalación repetida sin duplicación, sintaxis PHP y conteos de migración verificados. Revisión visual de portada y catálogo en escritorio y móvil.

Scripts reproducibles en `../tmp/retrofix-backup/test_flows.py` y `test_extra.py`, contra la base aislada retrofix_qa_20261007 y puerto 8081. Nunca apuntarlos a la base con datos del usuario. Los registros de QA no están en la base principal.

## Alcance académico

Los pagos, reembolsos, comprobantes y entregas digitales son simulados. No hay pasarela bancaria, activación real de Xbox/PlayStation, correo/SMS automático ni facturación fiscal. Las notificaciones son internas al consultar los expedientes. Precios y planes son ejemplos editables, no ofertas oficiales.

Diseño inspirado en el tratamiento editorial de Apple (espacios, jerarquía tipográfica y tarjetas), con textos, interfaz y dibujos CSS propios. Las portadas de los seis juegos del catálogo inicial son las carátulas oficiales publicadas en Wikipedia en inglés (versiones de baja resolución), usadas solo para identificar cada juego en esta demostración académica; sus derechos pertenecen a sus editores. Los juegos sin portada usan una composición editorial propia. Tipografía de sistema sin descargas externas.

Antes de publicar en Internet se requiere endurecimiento adicional: HTTPS, credenciales seguras, permisos mínimos, limitación de acceso robusta fuera de la sesión, revisión de privacidad, copias programadas y pruebas de carga/concurrencia. El servidor PHP integrado no es para producción.

