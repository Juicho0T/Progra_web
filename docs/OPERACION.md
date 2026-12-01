# Guía de operación de RetroFix

[Inicio del repositorio](../README.md) · [Abrir aplicación](https://retrofix.site.je/index.php) · [Manual técnico](../retrofix/README.md)

## Acceso y roles

Los asistentes pueden utilizar Ollama en el equipo local y muestran la etiqueta **IA local** cuando redacta el modelo. Si está apagado o desactivado, continúan con reglas. Consulta la [configuración](../retrofix/README.md#ia-local-con-ollama).

Inicia sesión con las claves de evaluación entregadas en privado. El panel cambia según el rol.

| Rol | Opciones principales |
| --- | --- |
| Cliente | Reparaciones, cotizaciones, citas, seguimiento, pedidos, suscripciones, ofertas y perfil. |
| Especialista | Trabajos asignados, diagnóstico, avances, piezas, pruebas y citas. |
| Administrador | Solicitudes, presupuestos, asignación, entregas, inventario, ventas, planes, pagos y usuarios. |

El administrador realiza las funciones de vendedor del negocio.

## Reparación de consolas

1. El cliente registra consola, servicio, falla y fotografía opcional desde **Nueva reparación**.
2. El administrador revisa **Solicitudes** y envía una cotización con diagnóstico, conceptos, importes y vigencia.
3. El cliente revisa y acepta o rechaza el presupuesto desde el expediente.
4. Después de la autorización, se asigna un especialista.
5. El especialista registra diagnóstico, reparación y pruebas en la bitácora.
6. Al terminar, se registra el pago simulado y se confirma la entrega.
7. Después de la entrega, el cliente puede registrar una reseña según las condiciones del expediente.

Las cotizaciones nuevas requieren autorización. Los avances anteriores se conservan. La agenda acepta horas exactas y medias horas, con una atención por horario.

## Compra de videojuegos

1. Buscar el juego con los filtros del catálogo.
2. Revisar precio, condición, formato y existencias.
3. Añadirlo a la bolsa desde una cuenta de cliente.
4. Confirmar el pedido; el sistema comprueba precio y stock.
5. Registrar el pago de prueba y consultar el comprobante interno.
6. El administrador confirma la entrega en taller.

## Venta de usados al taller

1. El cliente abre **Vender mi juego** y describe el artículo.
2. El administrador envía una valoración desde **Compra de usados**.
3. El cliente acepta o rechaza la propuesta.
4. El taller recibe e inspecciona el juego antes de incorporarlo al inventario.
5. Se registra el pago simulado al cliente vendedor.

## Suscripciones Xbox y PlayStation

1. Consultar los planes y revisar plataforma, duración, región e importe.
2. Confirmar la solicitud y registrar el pago de prueba.
3. El administrador registra una referencia de entrega de demostración.

Estas opciones no activan servicios reales ni requieren contraseñas de las plataformas.

## Administración del negocio

| Sección | Uso |
| --- | --- |
| Solicitudes y cotizaciones | Revisar fallas, presupuestos y autorizaciones. |
| Reparaciones y agenda | Asignar trabajo, consultar avances y gestionar citas y entregas. |
| Inventario | Configurar videojuegos, precios, visibilidad y existencias. |
| Pedidos y usados | Atender compras y propuestas de venta al taller. |
| Planes y entregas digitales | Configurar opciones y atender solicitudes simuladas. |
| Pagos | Consultar importes, reembolsos y comprobantes académicos. |
| Usuarios | Administrar roles y disponibilidad de cuentas. |
| Reportes y actividad | Consultar indicadores y registro de acciones. |

## Asistentes

Abre el botón flotante (esquina inferior derecha) o **Asistente** en el menú.

- **Clientes y visitantes — Rifi:** escribe el nombre de un juego para ver su ficha, pide recomendaciones o filtra (“juegos de Switch de menos de $900”), consulta planes y describe una falla para recibir orientación. Con sesión de cliente: “¿cómo va mi reparación?” o un folio como “RF-00001”.
- **Administración — estadísticas:** “¿cuánto vendimos este mes?”, “top 5 más vendidos”, “ventas por día”, “compara con el mes pasado”, “inventario bajo”, “¿qué preguntan los clientes?”.
- **Especialistas:** “mis trabajos pendientes” y “próximas citas”.

Los botones de sugerencia debajo de cada respuesta sirven como atajos. El icono ↺ inicia una conversación nueva.

## Cuenta y cierre de sesión

En **Mi cuenta**, el usuario consulta sus datos y puede cambiar su contraseña mediante la validación de la actual. Para probar otro rol, primero usa **Cerrar sesión**.
