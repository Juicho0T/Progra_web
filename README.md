<div align="center">

# RetroFix

### Todas las generaciones. La misma pasión por jugar.

**[Abrir aplicación](https://retrofix.site.je/index.php)** · **[Iniciar sesión](https://retrofix.site.je/index.php?p=login)** · **[Manual técnico](retrofix/README.md)** · **[Guía de operación](docs/OPERACION.md)**

PHP 8 · MySQL / MariaDB · HTML · CSS · JavaScript

![Portada de RetroFix](docs/images/retrofix-inicio.jpg)

</div>

Proyecto académico de Desarrollo Web. RetroFix permite gestionar reparaciones de consolas de todas las generaciones, compraventa de videojuegos y solicitudes de suscripciones Xbox y PlayStation.

## Enlaces de la entrega

- [Código y documentación de RetroFix](retrofix/)
- [Manual de instalación, operación y características](retrofix/README.md)
- [Cuentas de demostración y roles](retrofix/USUARIOS_DE_PRUEBA.md)
- **Aplicación pública:** [Abrir RetroFix](https://retrofix.site.je/index.php), alojada en InfinityFree con PHP y MySQL.
- **Acceso:** [Iniciar sesión](https://retrofix.site.je/index.php?p=login). Las claves de evaluación se entregan en privado; no se publican en este repositorio.

## Características

Los dos asistentes admiten [IA local opcional con Ollama](retrofix/README.md#ia-local-con-ollama), con respaldo automático de reglas y memoria de seguimiento.

- Portada, servicios, catálogo con filtros y detalle de videojuegos.
- Registro, inicio de sesión y perfiles con roles de cliente, especialista y administrador.
- Solicitudes de reparación, cotizaciones versionadas, autorización, citas, asignación y bitácora técnica.
- Bolsa, pedidos, inventario y compra de juegos usados a clientes.
- Suscripciones de videojuegos, música, series y productividad (Game Pass, PlayStation Plus, Spotify, Netflix, Disney+, Microsoft 365 y más) con sus logotipos y entrega de demostración.
- Pagos simulados, comprobantes internos, reportes y registro de actividad.
- **Asistente para clientes (Rifi):** describe videojuegos, recomienda, muestra planes, orienta sobre fallas y consulta el estado de reparaciones y pedidos.
- **Asistente para empleados:** estadísticas de ventas (ingresos, más vendidos, ventas por día, comparación mensual, inventario bajo) y cola de trabajo de especialistas.
- Interfaz "universo de stickers sobre papel pastel": tipografía de exhibición enorme, contornos negros, botones en píldora, stickers propios de videojuegos, cinta azul animada y bandas de color por sección.

## Organización del repositorio

```text
Progra_web/
├── README.md   # Presentación e índice
├── docs/       # Guía de operación e imágenes
└── retrofix/   # Aplicación final PHP + MySQL
```

### Prácticas anteriores

Las prácticas Flask y Django se conservan en la [rama de archivo](https://github.com/Juicho0T/Progra_web/tree/codex/archivo-practicas). La rama principal contiene únicamente RetroFix y su documentación.

## Tecnología e instalación

PHP 8, PDO, MySQL/MariaDB, HTML, CSS y JavaScript. No requiere frameworks.

1. Descarga o clona este repositorio.
2. Inicia MySQL/MariaDB y configura la base de datos siguiendo el [manual](retrofix/README.md#instalación-nueva).
3. Ejecuta el instalador `php app/install.php` desde la carpeta `retrofix`.
4. En Windows con XAMPP, ejecuta `retrofix/Iniciar-RetroFix.cmd` y deja la ventana abierta.
5. Abre `http://127.0.0.1:8080/`.

## Operación por rol

| Rol | Función |
| --- | --- |
| Cliente | Solicitar reparaciones, revisar cotizaciones, consultar avances, comprar juegos, ofrecer usados y preguntar a Rifi. |
| Especialista | Consultar reparaciones asignadas y registrar diagnóstico, trabajo, piezas y avances. |
| Administrador | Gestionar solicitudes, presupuestos, agenda, asignaciones, ventas, inventario, planes, pagos y usuarios; consultar estadísticas con el asistente. |

Las funciones de vendedor del negocio corresponden al administrador.

## Alcance de la demostración

Los pagos, reembolsos y entregas digitales son simulados. No se procesan cobros bancarios ni se activan suscripciones reales. Los comprobantes no son fiscales.

El código se conserva en GitHub y la aplicación se aloja en InfinityFree con su base de datos MySQL. GitHub Pages no ejecuta PHP ni MySQL. Las configuraciones de despliegue de prácticas anteriores están en la rama de archivo.

La carpeta `retrofix` excluye del control de versiones las sesiones, los archivos subidos, respaldos y la configuración local. Las contraseñas no se publican: una instalación nueva genera claves aleatorias y las muestra únicamente en su consola de instalación.

## Equipo

Ana Alvarado, Luis Becerra y Kevin Castorena. Docente: Ruben Pizarro. Grupo: 8Y.

