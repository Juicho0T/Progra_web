<?php
declare(strict_types=1);
/*
 * Asistentes conversacionales de RetroFix.
 * Funcionan 100 % en local: interpretan la pregunta con reglas y palabras clave
 * y responden con datos vivos de la base de datos. No usan servicios externos.
 *
 *  - Asistente de clientes ("cliente"): describe videojuegos, planes y servicios,
 *    orienta sobre fallas y consulta el estado de las operaciones del cliente.
 *  - Asistente del equipo ("equipo"): estadísticas de ventas e inventario para
 *    administración y la cola de trabajo para especialistas.
 *
 * Cada respuesta es un arreglo con: texto (párrafos), lista, tabla, grafica,
 * enlaces y sugerencias. El navegador lo dibuja sin interpretar HTML.
 */

const CHAT_MAX_HISTORIAL = 40;
const CHAT_MAX_POR_MINUTO = 40;
require_once __DIR__.'/ollama.php';
require_once __DIR__.'/chat_contexto.php';

/* ---------- Utilidades de lenguaje ---------- */

function chat_normalizar(string $t): string {
    $t = mb_strtolower($t, 'UTF-8');
    $t = strtr($t, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n','¿'=>' ','¡'=>' ']);
    $t = preg_replace('/[^a-z0-9$.\- ]+/', ' ', $t) ?? '';
    return trim(preg_replace('/\s+/', ' ', $t) ?? '');
}

/** ¿Contiene alguna de las raíces? Las raíces coinciden al inicio de palabra. */
function chat_tiene(string $n, array $raices): bool {
    foreach ($raices as $r) {
        if (preg_match('/(?:^|\s)'.preg_quote($r, '/').'/', $n)) return true;
    }
    return false;
}

function chat_palabras(string $n): array {
    static $vacias = ['el','la','los','las','de','del','un','una','unos','unas','y','o','a','en','que','por','para','con','sin','me','mi','mis','tu','tus','su','sus','es','son','hay','tiene','tienen','tienes','cuanto','cuesta','precio','juego','juegos','videojuego','quiero','busco','sobre','info','informacion','dame','dime','the','of','al','lo','le','se','como','esta','este','esto','cual','cuales','algo','mas'];
    return array_values(array_filter(explode(' ', $n), fn($w) => mb_strlen($w) >= 2 && !in_array($w, $vacias, true)));
}

function chat_plataforma(string $n): ?array {
    if (chat_tiene($n, ['ps5','ps4','ps ','playstation','play station','sony','psn','plus'])) return ['PlayStation', '%PlayStation%'];
    if (chat_tiene($n, ['xbox','series x','series s','game pass','gamepass','microsoft'])) return ['Xbox', '%Xbox%'];
    if (chat_tiene($n, ['switch','nintendo'])) return ['Nintendo Switch', '%Nintendo%'];
    return null;
}

function chat_resp(string ...$parrafos): array { return ['texto' => array_values(array_filter($parrafos, fn($p) => $p !== ''))]; }

function chat_cantidad(string $n): ?int {
    if (preg_match('/(?:\$|menos de|menor a|hasta|maximo|bajo)\s*\$?\s*(\d{2,6})/', $n, $m)) return (int)$m[1] * 100;
    return null;
}

/* ---------- Periodos para estadísticas ---------- */

/** @return array{0:string,1:string,2:string} desde, hasta (exclusivo) y etiqueta. */
function chat_periodo(string $n, string $porDefecto = '30'): array {
    $hoy = new DateTimeImmutable('today');
    $man = $hoy->modify('+1 day');
    if (preg_match('/ultim[oa]s? (\d{1,3}) dias?/', $n, $m)) { $d = max(1, min(365, (int)$m[1])); return [$hoy->modify('-'.($d - 1).' days')->format('Y-m-d'), $man->format('Y-m-d'), "últimos $d días"]; }
    if (chat_tiene($n, ['hoy'])) return [$hoy->format('Y-m-d'), $man->format('Y-m-d'), 'hoy'];
    if (chat_tiene($n, ['ayer'])) return [$hoy->modify('-1 day')->format('Y-m-d'), $hoy->format('Y-m-d'), 'ayer'];
    if (chat_tiene($n, ['mes pasado','mes anterior'])) { $i = $hoy->modify('first day of last month'); return [$i->format('Y-m-d'), $hoy->modify('first day of this month')->format('Y-m-d'), 'el mes pasado']; }
    if (chat_tiene($n, ['este mes','mes actual','del mes','en el mes'])) return [$hoy->modify('first day of this month')->format('Y-m-d'), $man->format('Y-m-d'), 'este mes'];
    if (chat_tiene($n, ['semana'])) return [$hoy->modify('-6 days')->format('Y-m-d'), $man->format('Y-m-d'), 'los últimos 7 días'];
    if (chat_tiene($n, ['este ano','del ano','anual','ano actual'])) return [$hoy->format('Y').'-01-01', $man->format('Y-m-d'), 'este año'];
    if (chat_tiene($n, ['historic','siempre','total','todo el tiempo','desde el inicio'])) return ['2000-01-01', $man->format('Y-m-d'), 'todo el historial'];
    $d = (int)$porDefecto;
    return [$hoy->modify('-'.($d - 1).' days')->format('Y-m-d'), $man->format('Y-m-d'), "los últimos $d días"];
}

/* ---------- Registro de preguntas (opcional) ---------- */

function chat_registrar(?array $u, string $bot, string $pregunta, string $intencion): void {
    $sql = 'INSERT INTO rf_chat_log(usuario_id,bot,pregunta,intencion) VALUES(?,?,?,?)';
    $p = [$u['id'] ?? null, $bot, mb_substr($pregunta, 0, 500), $intencion];
    try { consulta($sql, $p); }
    catch (Throwable $e) {
        // Instalaciones anteriores: se crea la tabla al vuelo. Si no es posible, el chat sigue funcionando.
        try { db()->exec(chat_esquema()); consulta($sql, $p); } catch (Throwable $e2) { error_log('RetroFix chat: '.$e2->getMessage()); }
    }
}

function chat_esquema(): string {
    return "CREATE TABLE IF NOT EXISTS rf_chat_log (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, usuario_id INT UNSIGNED NULL, bot VARCHAR(20) NOT NULL, pregunta VARCHAR(500) NOT NULL, intencion VARCHAR(40) NOT NULL, creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(bot,creado)) ENGINE=InnoDB";
}

/* ======================================================================
 *  ASISTENTE DE CLIENTES
 * ====================================================================== */

function chat_bienvenida(string $bot, ?array $u): array {
    if ($bot === 'equipo') {
        $nombre = $u ? explode(' ', $u['nombre'])[0] : '';
        if ($u && $u['rol'] === 'especialista') {
            return chat_resp("Hola, $nombre.", 'Te ayudo con tus trabajos asignados y tus próximas citas.')
                + ['sugerencias' => ['Mis trabajos pendientes', 'Próximas citas', 'Resumen del taller']];
        }
        return chat_resp("Hola, $nombre.", 'Pregúntame por ventas, productos más vendidos, inventario o el estado del taller. Puedes indicar un periodo: hoy, esta semana, este mes o el mes pasado.')
            + ['sugerencias' => ['Ventas de este mes', 'Productos más vendidos', 'Inventario bajo']];
    }
    return chat_resp('Hola. ¿En qué te puedo ayudar?', 'Puedo describirte cualquier juego del catálogo, recomendarte uno, mostrarte los planes de Xbox y PlayStation u orientarte si tu consola tiene una falla.')
        + ['sugerencias' => $u && $u['rol'] === 'cliente'
            ? ['¿Cómo va mi reparación?', 'Recomiéndame un juego', 'Planes disponibles']
            : ['¿Qué juegos tienen?', 'Suscripciones de música', 'Mi consola no enciende']];
}

function chat_cliente(string $mensaje, ?array $u): array {
    $n = chat_normalizar($mensaje);
    $cliente = $u && $u['rol'] === 'cliente';

    if ($n === '' ) return ['intencion' => 'vacio'] + chat_bienvenida('cliente', $u);

    // 1. Seguimiento de una operación concreta por folio.
    if (preg_match('/\b(rf|pv|su|of)[\s-]?0*(\d{1,7})\b/', $n, $m)) {
        $tipo = ['rf' => 'reparacion', 'pv' => 'pedido', 'su' => 'suscripcion', 'of' => 'oferta'][$m[1]];
        return ['intencion' => 'folio'] + chat_folio($tipo, (int)$m[2], $u);
    }

    // 2. Saludos, agradecimientos y ayuda.
    if (preg_match('/^(hola|buenas|buenos dias|buenas tardes|buenas noches|hey|que tal|saludos)\b/', $n) && mb_strlen($n) < 25) return ['intencion' => 'saludo'] + chat_bienvenida('cliente', $u);
    if (chat_tiene($n, ['gracias','muchas gracias','genial','perfecto','excelente'])&& mb_strlen($n) < 30) return ['intencion' => 'gracias'] + chat_resp('¡Con gusto! Si necesitas algo más, aquí estoy.') + ['sugerencias' => ['Recomiéndame un juego', 'Ver planes', 'Reparar mi consola']];
    if (chat_tiene($n, ['ayuda','que puedes','que sabes','opciones','menu','como funcionas'])) return ['intencion' => 'ayuda'] + chat_ayuda_cliente($u);

    // 3. Estado de las operaciones propias.
    // Solo cuenta como seguimiento si pregunta por el estado o por "mis ..."; "mi consola no enciende" es una falla.
    $seguimiento = chat_tiene($n, ['como va','como van','como sigue','estado de','estatus','seguimiento','avance','ya esta','esta lista','esta listo','cuando estara','cuando queda']);
    if (chat_tiene($n, ['mis pedidos','mi pedido','mis compras','mi compra','mis ordenes']) || ($seguimiento && chat_tiene($n, ['pedido','compra','orden']))) return ['intencion' => 'mis_pedidos'] + chat_mis_operaciones('pedido', $u);
    if (chat_tiene($n, ['mis suscripciones','mi suscripcion','mis planes','mi plan']) || ($seguimiento && chat_tiene($n, ['suscripcion']))) return ['intencion' => 'mis_suscripciones'] + chat_mis_operaciones('suscripcion', $u);
    if (chat_tiene($n, ['mis ofertas','mi oferta','mis ventas','mi venta','mis usados']) || ($seguimiento && chat_tiene($n, ['oferta','usado']))) return ['intencion' => 'mis_ofertas'] + chat_mis_operaciones('oferta', $u);
    if (chat_tiene($n, ['mis reparaciones','mi reparacion','mi solicitud','mis solicitudes','mi cotizacion','mi expediente']) || $seguimiento) return ['intencion' => 'mis_reparaciones'] + chat_mis_operaciones('reparacion', $u);

    // 4. Un videojuego concreto.
    $productos = chat_buscar_productos($n);
    if ($productos && !chat_tiene($n, ['recomien','sugier'])) {
        if (count($productos) === 1 || $productos[0]['_score'] > $productos[1]['_score']) return ['intencion' => 'producto'] + chat_describir_producto($productos[0], $n);
        return ['intencion' => 'producto_varios'] + chat_lista_productos(array_slice($productos, 0, 5), 'Encontré varios juegos que coinciden. ¿Cuál te interesa?');
    }

    // 5. Suscripciones.
    if (chat_tiene($n, ['suscrip','plan','game pass','gamepass','plus','online','multijugador','membresia','xbox live']) || chat_servicios_mencionados($n) || (chat_categoria_plan($n) && !chat_tiene($n, ['juego','consola','repar']))) return ['intencion' => 'planes'] + chat_planes($n);

    // 6. Vender un juego usado.
    if (chat_tiene($n, ['vender','vendo','ofrecer','cambiar mi','intercambi','compran','me compran','trade'])) return ['intencion' => 'vender'] + chat_resp('Puedes ofrecer al taller los juegos que ya terminaste.', 'Describe el juego y su estado (y si quieres, sube una foto). El taller te envía una valoración y tú decides si la aceptas. Al recibir e inspeccionar el juego registramos el pago (simulado en esta demostración).')
        + ['enlaces' => [['Vender mi juego', ruta('vender')]], 'sugerencias' => ['¿Qué juegos tienen?', 'Ver mis ofertas']];

    // 7. Fallas y reparaciones.
    $falla = chat_falla($n);
    if ($falla) return ['intencion' => 'falla'] + $falla;
    if (chat_tiene($n, ['repar','arregl','servicio','taller','mantenimiento','limpieza','diagnost','compon','tecnico'])) return ['intencion' => 'servicios'] + chat_servicios();

    // 8. Catálogo, recomendaciones y filtros.
    if (chat_tiene($n, ['recomien','sugier','que me recomiendas','regalo','que compro','algo para','algo de','divertido','el mejor','cual me'])) return ['intencion' => 'recomendar'] + chat_recomendar($n);
    if (chat_tiene($n, ['catalogo','juegos','tienda','videojuego','disponible','barato','economico','nuevo','usado','ps5','ps4','xbox','switch','nintendo','playstation','stock','existencia','venden','tienen']) || chat_cantidad($n) !== null) return ['intencion' => 'catalogo'] + chat_catalogo($n);

    // 9. Preguntas frecuentes.
    if (chat_tiene($n, ['pago','pagar','tarjeta','efectivo','transferencia','cobr','factura','comprobante','reembolso'])) return ['intencion' => 'pagos'] + chat_resp('En RetroFix los pagos son simulados: es un proyecto académico, así que no se procesa ningún cobro real.', 'Al registrar el pago (efectivo, transferencia o tarjeta) se genera un comprobante interno no fiscal. Si cancelas un pedido pagado, el reembolso también se marca como simulado.') + ['sugerencias' => ['¿Cómo compro un juego?', 'Mis pedidos']];
    if (chat_tiene($n, ['envio','entrega','recoger','domicilio','mandan','paqueteria'])) return ['intencion' => 'entregas'] + chat_resp('Las compras y reparaciones se entregan en el taller.', 'Cuando tu pedido o tu consola están listos, el taller confirma la entrega en el expediente. No hacemos envíos a domicilio en esta versión.') + ['sugerencias' => ['¿Cómo compro un juego?', '¿Cómo va mi reparación?']];
    if (chat_tiene($n, ['cita','horario','agenda','hora','abren','cierran','ubicacion','direccion','donde estan'])) return ['intencion' => 'citas'] + chat_resp('El taller agenda las citas en intervalos de 30 minutos, con una atención por horario.', 'Las citas de recepción, diagnóstico y entrega se programan desde el expediente de tu reparación; ahí también verás la fecha confirmada.') + ['enlaces' => $cliente ? [['Ver mi agenda', ruta('citas')]] : [['Iniciar sesión', ruta('login')]]];
    if (chat_tiene($n, ['compr','bolsa','carrito','como compro','adquirir'])) return ['intencion' => 'como_comprar'] + chat_resp('Comprar es sencillo:', '') + ['lista' => ['Elige el juego en el catálogo y revisa precio y existencias.', 'Agrégalo a tu bolsa (necesitas una cuenta de cliente).', 'Confirma el pedido: verificamos precio y stock en ese momento.', 'Registra el pago de demostración y recoge en el taller.'], 'enlaces' => [['Ir al catálogo', ruta('tienda')]]];
    if (chat_tiene($n, ['cuenta','registr','contrasena','password','login','iniciar sesion','sesion','perfil'])) return ['intencion' => 'cuenta'] + chat_resp('Con una cuenta de cliente puedes solicitar reparaciones, comprar juegos, pedir suscripciones y ofrecer tus juegos usados.', 'Tu contraseña se cambia desde “Mi cuenta”, validando primero la actual.') + ['enlaces' => $u ? [['Mi cuenta', ruta('perfil')]] : [['Crear cuenta', ruta('registro')], ['Iniciar sesión', ruta('login')]]];
    if (chat_tiene($n, ['garantia','cuanto tarda','tiempo','dias','demora'])) return ['intencion' => 'tiempos'] + chat_resp('El tiempo depende del diagnóstico y de las piezas.', 'Primero revisamos la consola y te enviamos una cotización con vigencia. Después de que la autorizas, el especialista registra cada avance (diagnóstico, reparación y pruebas) y lo puedes seguir en tu cuenta.') + ['sugerencias' => ['¿Cómo va mi reparación?', 'Reparar mi consola']];

    return ['intencion' => 'desconocida'] + chat_resp('No estoy seguro de haber entendido.', 'Puedo describirte un juego (escribe su nombre), recomendarte algo, contarte de los planes o ayudarte con una falla de tu consola.')
        + ['sugerencias' => ['¿Qué juegos tienen?', 'Planes de PlayStation', 'Mi control tiene drift', 'Ayuda']];
}

function chat_ayuda_cliente(?array $u): array {
    $lista = ['Describir un juego: “Háblame de Halo Infinite”.', 'Filtrar el catálogo: “Juegos de Switch de menos de $800”.', 'Recomendarte algo: “Recomiéndame un juego de carreras”.', 'Suscripciones: “¿Tienen Spotify?”, “Planes de series” o “Microsoft 365”.', 'Fallas: “Mi consola no lee discos”.'];
    if ($u && $u['rol'] === 'cliente') { $lista[] = 'Tu actividad: “¿Cómo va mi reparación?” o “RF-00001”.'; $lista[] = 'Tus compras: “Mis pedidos”.'; }
    return chat_resp('Esto es lo que puedo hacer por ti:') + ['lista' => $lista, 'sugerencias' => ['Recomiéndame un juego', '¿Qué juegos tienen?', 'Planes de Xbox']];
}

/** Productos activos ordenados por coincidencia con el texto. */
function chat_buscar_productos(string $n): array {
    $palabras = chat_palabras($n);
    if (!$palabras) return [];
    $encontrados = [];
    foreach (filas('SELECT * FROM rf_products WHERE activo=1') as $p) {
        $titulo = chat_palabras(chat_normalizar($p['titulo']));
        $score = 0;
        foreach ($titulo as $t) {
            if (mb_strlen($t) < 3 && !ctype_digit($t)) continue;
            foreach ($palabras as $w) {
                if ($w === $t) { $score += ctype_digit($t) ? 1 : 3; break; }
                if (mb_strlen($w) >= 4 && (str_starts_with($t, $w) || str_starts_with($w, $t))) { $score += 2; break; }
            }
        }
        if (in_array(chat_normalizar($p['sku']), $palabras, true)) $score += 5;
        // Un número suelto (por ejemplo “5” o “7”) no basta para identificar un juego.
        if ($score >= 2) { $p['_score'] = $score; $encontrados[] = $p; }
    }
    usort($encontrados, fn($a, $b) => $b['_score'] <=> $a['_score']);
    return $encontrados;
}

function chat_genero(array $p): string {
    $t = chat_normalizar($p['titulo'].' '.$p['descripcion']);
    $mapa = ['carreras' => ['forza','gran turismo','carrera','curva','carretera','racing','need for speed','mario kart'], 'aventura' => ['zelda','horizon','aventura','explora','mundo','odyssey','viaje'], 'disparos' => ['halo','call of duty','accion','shooter','battlefield'], 'plataformas' => ['mario','sonic','crash','plataforma'], 'deportes' => ['fifa','fc ','nba','madden','futbol']];
    foreach ($mapa as $g => $claves) foreach ($claves as $c) if (str_contains($t, $c)) return $g;
    return 'variado';
}

function chat_describir_producto(array $p, string $n): array {
    $stock = (int)$p['stock'];
    $disp = $stock === 0 ? 'Por ahora está agotado.' : ($stock === 1 ? 'Queda solo 1 unidad.' : ($stock <= 2 ? "Quedan solo $stock unidades." : "Hay $stock unidades disponibles."));
    $genero = chat_genero($p);
    $vendidos = (int)consulta("SELECT COALESCE(SUM(i.cantidad),0) FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id WHERE i.producto_id=? AND o.estado<>'cancelado'", [$p['id']])->fetchColumn();
    $extra = $vendidos > 0 ? "Otros jugadores ya se llevaron $vendidos ".($vendidos === 1 ? 'copia' : 'copias').'.' : '';
    $resp = chat_resp($p['titulo'].' · '.$p['plataforma'], $p['descripcion'], trim($disp.' '.$extra));
    $resp['tabla'] = ['columnas' => ['Dato', 'Detalle'], 'filas' => [
        ['Precio', dinero($p['precio'])], ['Condición', $p['condicion']], ['Formato', $p['formato']],
        ['Género', ucfirst($genero)], ['Existencias', $stock > 0 ? (string)$stock : 'Agotado'], ['Entrega', 'Recogida en taller'],
    ]];
    $resp['enlaces'] = [['Ver ficha del juego', ruta('producto', ['id' => $p['id']])]];
    $portada = portada_url($p);
    if ($portada) $resp['imagen'] = $portada;
    $similares = filas('SELECT id,titulo FROM rf_products WHERE activo=1 AND stock>0 AND id<>? AND plataforma=? ORDER BY RAND() LIMIT 2', [$p['id'], $p['plataforma']]);
    $resp['sugerencias'] = array_merge(array_map(fn($s) => 'Háblame de '.$s['titulo'], $similares), ['Recomiéndame un juego']);
    return $resp;
}

function chat_lista_productos(array $ps, string $intro): array {
    return chat_resp($intro) + [
        'tabla' => ['columnas' => ['Juego', 'Plataforma', 'Condición', 'Precio'], 'filas' => array_map(fn($p) => [$p['titulo'], $p['plataforma'], $p['condicion'], dinero($p['precio']).((int)$p['stock'] === 0 ? ' · agotado' : '')], $ps)],
        'sugerencias' => array_map(fn($p) => 'Háblame de '.$p['titulo'], array_slice($ps, 0, 3)),
        'enlaces' => [['Abrir catálogo completo', ruta('tienda')]],
    ];
}

function chat_catalogo(string $n): array {
    $sql = 'SELECT * FROM rf_products WHERE activo=1'; $params = []; $filtros = [];
    $plat = chat_plataforma($n);
    if ($plat) { $sql .= ' AND plataforma LIKE ?'; $params[] = $plat[1]; $filtros[] = $plat[0]; }
    if (chat_tiene($n, ['usado','seminuevo','segunda'])) { $sql .= " AND condicion LIKE 'Usado%'"; $filtros[] = 'usados'; }
    elseif (chat_tiene($n, ['nuevo','sellado'])) { $sql .= " AND condicion LIKE 'Nuevo%'"; $filtros[] = 'nuevos'; }
    $max = chat_cantidad($n);
    if ($max !== null) { $sql .= ' AND precio<=?'; $params[] = $max; $filtros[] = 'hasta '.dinero($max); }
    if (chat_tiene($n, ['disponible','stock','existencia','hay'])) { $sql .= ' AND stock>0'; }
    $orden = chat_tiene($n, ['barato','economico','menor precio','mas bajo']) ? 'precio ASC' : (chat_tiene($n, ['caro','premium']) ? 'precio DESC' : 'stock>0 DESC, titulo');
    $ps = filas("$sql ORDER BY $orden LIMIT 8", $params);
    if (!$ps) return chat_resp('No encontré juegos con esos filtros'.($filtros ? ' ('.implode(', ', $filtros).')' : '').'.', 'Prueba con otra plataforma o un precio distinto.') + ['sugerencias' => ['¿Qué juegos tienen?', 'Juegos baratos', 'Recomiéndame un juego']];
    $intro = 'Esto tenemos'.($filtros ? ' ('.implode(', ', $filtros).')' : ' en el catálogo').':';
    return chat_lista_productos($ps, $intro);
}

function chat_recomendar(string $n): array {
    $generos = ['carreras' => ['carrera','auto','coche','velocidad','manejar'], 'aventura' => ['aventura','explorar','mundo abierto','historia','rpg'], 'disparos' => ['disparo','shooter','accion','guerra','armas'], 'plataformas' => ['plataforma','familia','ninos','nino','infantil','mario'], 'deportes' => ['deporte','futbol','basket']];
    $buscado = null;
    foreach ($generos as $g => $claves) if (chat_tiene($n, $claves)) { $buscado = $g; break; }
    $sql = 'SELECT p.*, COALESCE((SELECT SUM(i.cantidad) FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id WHERE i.producto_id=p.id AND o.estado<>\'cancelado\'),0) vendidos FROM rf_products p WHERE p.activo=1 AND p.stock>0';
    $params = [];
    $plat = chat_plataforma($n);
    if ($plat) { $sql .= ' AND p.plataforma LIKE ?'; $params[] = $plat[1]; }
    $max = chat_cantidad($n);
    if ($max !== null) { $sql .= ' AND p.precio<=?'; $params[] = $max; }
    $ps = filas($sql.' ORDER BY vendidos DESC, p.precio ASC', $params);
    if ($buscado) $ps = array_values(array_filter($ps, fn($p) => chat_genero($p) === $buscado)) ?: $ps;
    if (!$ps) return chat_resp('Por ahora no tengo juegos disponibles con esas preferencias.', 'Prueba con otra plataforma o pregúntame por todo el catálogo.') + ['sugerencias' => ['¿Qué juegos tienen?']];
    $p = $ps[0];
    $motivo = (int)$p['vendidos'] > 0 ? 'es de los más buscados en la tienda' : (str_starts_with($p['condicion'], 'Usado') ? 'es una gran oportunidad: usado y revisado por el taller' : 'está nuevo y disponible para recoger en taller');
    $resp = chat_resp('Te recomiendo '.$p['titulo'].' para '.$p['plataforma'].': '.$motivo.'.', $p['descripcion'].' Precio: '.dinero($p['precio']).'.');
    if (count($ps) > 1) $resp['lista'] = array_map(fn($o) => 'También: '.$o['titulo'].' ('.$o['plataforma'].') · '.dinero($o['precio']), array_slice($ps, 1, 3));
    $resp['enlaces'] = [['Ver '.$p['titulo'], ruta('producto', ['id' => $p['id']])]];
    $resp['sugerencias'] = ['Algo de carreras', 'Algo de aventura', 'Juegos de menos de $700'];
    return $resp;
}

/** Servicios de suscripción mencionados en el texto. Las consolas solo cuentan si además se habla de un plan. */
function chat_servicios_mencionados(string $n): array {
    $alias = [
        'Xbox' => ['xbox', 'game pass', 'gamepass'], 'PlayStation' => ['playstation', 'ps plus', 'psn', 'ps5', 'ps4'], 'Nintendo' => ['nintendo', 'switch online'],
        'EA Play' => ['ea play'], 'Ubisoft+' => ['ubisoft'], 'Discord' => ['discord', 'nitro'],
        'Spotify' => ['spotify'], 'Apple Music' => ['apple music'], 'Deezer' => ['deezer'],
        'YouTube' => ['youtube'], 'Netflix' => ['netflix'], 'Disney+' => ['disney'], 'Prime Video' => ['prime video', 'amazon prime', 'prime'],
        'Max' => ['hbo', 'max'], 'Crunchyroll' => ['crunchyroll', 'anime'],
        'Microsoft 365' => ['office', 'microsoft 365', 'microsoft', 'word', 'excel', 'powerpoint', 'outlook'], 'Duolingo' => ['duolingo', 'idiomas', 'ingles'],
    ];
    $consolas = ['Xbox', 'PlayStation', 'Nintendo'];
    $hablaDePlan = chat_tiene($n, ['suscrip', 'plan', 'pass', 'plus', 'online', 'membresia', 'mensualidad']);
    $encontrados = [];
    foreach ($alias as $servicio => $palabras) {
        if (in_array($servicio, $consolas, true) && !$hablaDePlan && !($servicio === 'Xbox' && chat_tiene($n, ['game pass', 'gamepass']))) continue;
        foreach ($palabras as $w) if (preg_match('/(?:^|\s)'.preg_quote($w, '/').'(?:\s|$|[.,!?])/', $n)) { $encontrados[] = $servicio; break; }
    }
    return array_values(array_unique($encontrados));
}

/** Categoría de suscripción pedida en el texto ("música", "series", "estudiar"...). */
function chat_categoria_plan(string $n): ?string {
    if (chat_tiene($n, ['musica', 'canciones', 'escuchar', 'podcast'])) return 'Música';
    if (chat_tiene($n, ['series', 'peliculas', 'pelis', 'streaming', 'ver tele'])) return 'Video y series';
    if (chat_tiene($n, ['productividad', 'estudi', 'escuela', 'tarea', 'trabajo', 'oficina'])) return 'Productividad y estudio';
    if (chat_tiene($n, ['suscripciones de juegos', 'jugar en linea', 'juego en linea'])) return 'Videojuegos';
    return null;
}

function chat_planes(string $n): array {
    $servicios = chat_servicios_mencionados($n);
    $categoria = $servicios ? null : chat_categoria_plan($n);
    $planes = filas('SELECT * FROM rf_plans WHERE disponible=1 ORDER BY plataforma, precio');
    if ($servicios) $planes = array_values(array_filter($planes, fn($p) => in_array($p['plataforma'], $servicios, true)));
    elseif ($categoria) $planes = array_values(array_filter($planes, fn($p) => servicio_info($p['plataforma'])['cat'] === $categoria));
    $tema = $servicios ? implode(' y ', $servicios) : ($categoria ? mb_strtolower($categoria) : '');
    if (!$planes) {
        return chat_resp($tema ? "Por ahora no tenemos planes de $tema." : 'En este momento no hay planes disponibles.', 'Puedes ver todo el catálogo de suscripciones: videojuegos, música, series y productividad.')
            + ['enlaces' => [['Ver suscripciones', ruta('suscripciones')]], 'sugerencias' => ['Planes de música', 'Planes de series', 'Microsoft 365']];
    }
    $cats = array_count_values(array_map(fn($p) => servicio_info($p['plataforma'])['cat'], $planes));
    $intro = $tema ? "Estos son los planes de $tema:" : 'Tenemos '.count($planes).' planes en '.count($cats).' categorías: '.implode(', ', array_map('mb_strtolower', array_keys($cats))).'.';
    $resp = chat_resp($intro, 'Son de demostración: la entrega es simulada y no activa una cuenta real.') + [
        'tabla' => ['columnas' => ['Servicio', 'Plan', 'Duración', 'Precio'], 'filas' => array_map(fn($p) => [$p['plataforma'], $p['nombre'], $p['duracion'], dinero($p['precio'])], array_slice($planes, 0, 12))],
        'enlaces' => [['Ver suscripciones', ruta('suscripciones', $categoria ? ['cat' => $categoria] : ($servicios ? ['cat' => servicio_info($servicios[0])['cat']] : []))]],
        'sugerencias' => $tema ? ['Planes de música', 'Planes de series', '¿Cómo se entrega?'] : ['Spotify', 'Microsoft 365', 'Game Pass'],
    ];
    if (count($planes) > 12) $resp['texto'][] = 'Te muestro 12; el resto está en la página de suscripciones.';
    if (count($planes) === 1) $resp['texto'][0] = $planes[0]['nombre'].' ('.$planes[0]['duracion'].'): '.dinero($planes[0]['precio']).'. '.preg_replace('/ Plan de demostración.*$/u', '', $planes[0]['descripcion']);
    return $resp;
}

function chat_servicios(): array {
    return chat_resp('Reparamos consolas de todas las marcas y generaciones. Primero evaluamos y después tú autorizas: nunca empezamos sin tu aprobación.') + [
        'lista' => ['Diagnóstico especializado', 'Reparación electrónica (placa, puertos, alimentación)', 'Limpieza y mantenimiento preventivo', 'Pantallas y controles (botones, joysticks)', 'Restauración estética'],
        'enlaces' => [['Solicitar reparación', ruta('nueva_reparacion')], ['Ver servicios', ruta('servicios')]],
        'sugerencias' => ['Mi consola se calienta', 'Mi control tiene drift', '¿Cuánto tarda?'],
    ];
}

/** Orientación básica según el síntoma descrito. */
function chat_falla(string $n): ?array {
    $casos = [
        [['no prende','no enciende','no arranca','no da imagen','muerta','no responde','luz azul','luz roja','apaga sola','se apaga'], 'Fallas de encendido', ['Prueba con otro cable y otro contacto de corriente.', 'Desconéctala 5 minutos y vuelve a intentar.', 'Si hay luz pero no imagen, revisa el cable HDMI y la entrada de la TV.'], 'Puede tratarse de la fuente de poder, el puerto HDMI o la placa. Lo confirmamos con un diagnóstico.', 'Reparación electrónica'],
        [['calienta','caliente','sobrecalienta','ruido','ventilador','turbina','avion'], 'Sobrecalentamiento o ruido', ['Colócala en un lugar ventilado, sin muebles cerrados alrededor.', 'Limpia las rejillas de ventilación por fuera.', 'Evita usarla en posición vertical sin base.'], 'Lo más común es polvo acumulado o pasta térmica seca. Un mantenimiento suele resolverlo.', 'Mantenimiento'],
        [['drift','joystick','palanca','stick','boton','gatillo','control','mando','vibra'], 'Control o joystick', ['Actualiza el control y vuelve a emparejarlo.', 'Recalibra desde la configuración de la consola, si lo permite.'], 'El drift suele requerir cambiar el módulo del joystick; también reparamos botones y gatillos.', 'Controles'],
        [['disco','lector','no lee','expulsa','lente'], 'Lector de discos', ['Limpia el disco con un paño suave, del centro hacia afuera.', 'Prueba con otro juego para descartar el disco.'], 'Puede ser la lente láser o el mecanismo del lector.', 'Reparación electrónica'],
        [['pantalla','tactil','rota','estrellada','pixel','linea'], 'Pantalla', ['No la presiones ni la uses con la pantalla dañada para evitar más daño.'], 'Revisamos la pantalla, el táctil y su conector antes de cotizar.', 'Pantalla'],
        [['hdmi','puerto','carga','no carga','usb','bateria'], 'Puertos y carga', ['Prueba con otro cable y otro cargador original.', 'Revisa que el puerto no tenga suciedad.'], 'Puede requerir cambio de puerto o revisión del circuito de carga.', 'Reparación electrónica'],
        [['carcasa','rayada','estetica','pintura','amarill'], 'Estética', [], 'Valoramos el estado exterior y te proponemos opciones de restauración.', 'Restauración estética'],
    ];
    foreach ($casos as [$claves, $titulo, $pasos, $nota, $servicio]) {
        if (!chat_tiene($n, $claves)) continue;
        $r = chat_resp("$titulo: te ayudo a orientarte.", $nota, 'Servicio sugerido al registrar tu solicitud: '.$servicio.'.');
        if ($pasos) $r['lista'] = array_map(fn($p) => 'Antes de traerla: '.mb_strtolower(mb_substr($p, 0, 1)).mb_substr($p, 1), $pasos);
        $r['enlaces'] = [['Solicitar diagnóstico', ruta('nueva_reparacion')]];
        $r['sugerencias'] = ['¿Cuánto tarda?', '¿Cómo pago?', 'Servicios del taller'];
        return $r;
    }
    return null;
}

function chat_mis_operaciones(string $tipo, ?array $u): array {
    if (!$u) return chat_resp('Para consultar tus operaciones necesitas iniciar sesión.') + ['enlaces' => [['Iniciar sesión', ruta('login')], ['Crear cuenta', ruta('registro')]]];
    if ($u['rol'] !== 'cliente') return chat_resp('Esta consulta es para cuentas de cliente. Usa el asistente del equipo para ver la operación del taller.');
    $nombres = ['reparacion' => 'reparaciones', 'pedido' => 'pedidos', 'suscripcion' => 'suscripciones', 'oferta' => 'ofertas de venta'];
    $intro = ['reparacion' => 'Estas son tus reparaciones más recientes:', 'pedido' => 'Estos son tus pedidos más recientes:', 'suscripcion' => 'Estas son tus suscripciones más recientes:', 'oferta' => 'Estas son tus ofertas de venta más recientes:'];
    $rows = listar_usuario($tipo);
    if (!$rows) return chat_resp('Todavía no tienes '.$nombres[$tipo].'.') + ['enlaces' => [$tipo === 'reparacion' ? ['Solicitar reparación', ruta('nueva_reparacion')] : ['Ir al catálogo', ruta('tienda')]]];
    $filas = [];
    foreach (array_slice($rows, 0, 6) as $r) {
        $titulo = $r['titulo'] ?? $r['nombre'] ?? null;
        if ($tipo === 'reparacion') { $c = fila('SELECT marca,modelo FROM rf_consoles WHERE id=?', [$r['consola_id']]); $titulo = $c ? $c['marca'].' '.$c['modelo'] : $r['servicio']; }
        if ($tipo === 'pedido') $titulo = dinero($r['total']);
        $filas[] = [folio($tipo, (int)$r['id']), (string)$titulo, etiqueta($r['estado'])];
    }
    $resp = chat_resp($intro[$tipo]) + ['tabla' => ['columnas' => ['Folio', 'Detalle', 'Estado'], 'filas' => $filas]];
    $pendientes = array_filter($rows, fn($r) => in_array($r['estado'], ['cotizada', 'pausada', 'valorada'], true));
    if ($pendientes) $resp['texto'][] = 'Tienes '.count($pendientes).' '.(count($pendientes) === 1 ? 'operación que espera' : 'operaciones que esperan').' tu decisión. Ábrela para aceptar o rechazar.';
    $resp['sugerencias'] = array_map(fn($f) => '¿Cómo va '.$f[0].'?', array_slice($filas, 0, 2));
    $resp['enlaces'] = [['Ver todo mi historial', ruta($tipo === 'reparacion' ? 'reparaciones' : ['pedido' => 'pedidos', 'suscripcion' => 'mis_suscripciones', 'oferta' => 'ofertas'][$tipo])]];
    return $resp;
}

function chat_folio(string $tipo, int $id, ?array $u): array {
    if (!$u) return chat_resp('Para consultar un folio necesitas iniciar sesión con la cuenta que lo registró.') + ['enlaces' => [['Iniciar sesión', ruta('login')]]];
    try { $r = operativo($tipo, $id); }
    catch (DomainException $e) { return chat_resp('No encontré '.folio($tipo, $id).' entre tus operaciones.', 'Revisa el número o consulta tu historial.') + ['enlaces' => [['Mi historial', ruta($u['rol'] === 'cliente' ? 'historial' : 'panel')]]]; }
    $resp = chat_resp(folio($tipo, $id).' · '.etiqueta($r['estado']).'.');
    if ($tipo === 'reparacion') {
        $c = fila('SELECT marca,modelo FROM rf_consoles WHERE id=?', [$r['consola_id']]);
        $resp['texto'][] = 'Consola: '.$c['marca'].' '.$c['modelo'].' · Servicio: '.$r['servicio'].'.';
        $siguiente = ['recibida' => 'El taller revisará tu consola y te enviará una cotización.', 'cotizada' => 'Tienes una cotización esperando tu autorización.', 'pausada' => 'Hay una nueva cotización: necesita tu autorización para continuar.', 'aprobada' => 'Autorizaste la cotización; pronto se asignará un especialista.', 'asignada' => 'Un especialista ya tiene tu consola y comenzará el diagnóstico.', 'diagnostico' => 'El especialista está diagnosticando la falla.', 'reparando' => 'Tu consola está en reparación.', 'pruebas' => 'Estamos probando que todo funcione bien.', 'terminada' => '¡Está lista! Registra el pago de demostración y pasa por ella.', 'entregada' => 'Ya fue entregada. Si quieres, deja tu reseña en el expediente.', 'cancelada' => 'Esta solicitud se canceló.'][$r['estado']] ?? '';
        if ($siguiente) $resp['texto'][] = 'Siguiente paso: '.$siguiente;
        $hist = filas('SELECT nuevo,comentario,creado FROM rf_history WHERE reparacion_id=? ORDER BY id DESC LIMIT 4', [$id]);
        if ($hist) $resp['lista'] = array_map(fn($h) => date('d/m H:i', strtotime($h['creado'])).' · '.etiqueta($h['nuevo']).': '.mb_strimwidth($h['comentario'], 0, 90, '…'), $hist);
        $q = cotizacion($id);
        if ($q) $resp['texto'][] = 'Presupuesto autorizado: '.dinero($q['total']).'.';
    } else {
        $total = total_operacion($tipo, $r);
        if ($total) $resp['texto'][] = 'Importe: '.dinero($total).($tipo !== 'oferta' ? (pagado($tipo, $r) ? ' · pago registrado.' : ' · pago pendiente.') : '.');
    }
    $resp['enlaces'] = [['Abrir expediente', ruta('detalle', ['tipo' => $tipo, 'id' => $id])]];
    return $resp;
}

/* ======================================================================
 *  ASISTENTE DEL EQUIPO (estadísticas)
 * ====================================================================== */

function chat_equipo(string $mensaje, array $u): array {
    $n = chat_normalizar($mensaje);
    if ($u['rol'] === 'especialista') return chat_especialista($n, $u);

    if ($n === '' || (preg_match('/^(hola|buenas|buenos dias|hey|que tal)\b/', $n) && mb_strlen($n) < 25)) return ['intencion' => 'saludo'] + chat_bienvenida('equipo', $u);
    if (chat_tiene($n, ['ayuda','que puedes','que sabes','opciones','menu'])) return ['intencion' => 'ayuda'] + chat_resp('Puedo responder preguntas como estas:') + ['lista' => ['“Resumen de ventas de este mes”', '“Productos más vendidos de la semana”', '“Ventas por día de los últimos 14 días”', '“Compara este mes con el mes pasado”', '“Ventas por plataforma”', '“Inventario bajo” o “¿qué está agotado?”', '“Ticket promedio” y “métodos de pago”', '“Mejores clientes”', '“Estado del taller” y “reseñas”', '“¿Qué preguntan los clientes al asistente?”'], 'sugerencias' => ['Resumen de ventas', 'Productos más vendidos', 'Ventas por día']];
    if (chat_tiene($n, ['gracias'])) return ['intencion' => 'gracias'] + chat_resp('¡A la orden! ¿Revisamos otra cifra?') + ['sugerencias' => ['Resumen de ventas', 'Inventario bajo']];

    if (preg_match('/\b(rf|pv|su|of)[\s-]?0*(\d{1,7})\b/', $n, $m)) return ['intencion' => 'folio'] + chat_folio(['rf' => 'reparacion', 'pv' => 'pedido', 'su' => 'suscripcion', 'of' => 'oferta'][$m[1]], (int)$m[2], $u);
    if (chat_tiene($n, ['preguntan','preguntas','dudas','asistente','chat','consultas de clientes'])) return ['intencion' => 'chat_stats'] + chat_stats_chat($n);
    if (chat_tiene($n, ['compar','versus','vs','contra','crecimiento','crecimos','variacion'])) return ['intencion' => 'comparar'] + chat_comparar();
    if (chat_tiene($n, ['por dia','diari','tendencia','grafic','evolucion','dia a dia','historico por'])) return ['intencion' => 'tendencia'] + chat_tendencia($n);
    if (chat_tiene($n, ['mas vendido','mas vendidos','top','populares','exitos','best','estrella','lo que mas'])) return ['intencion' => 'top_productos'] + chat_top_productos($n);
    if (chat_tiene($n, ['plataforma','consola mas','por marca'])) return ['intencion' => 'por_plataforma'] + chat_por_plataforma($n);
    if (chat_tiene($n, ['inventario','stock','agotad','existencia','reabastec','surtir','resurtir','faltan'])) return ['intencion' => 'inventario'] + chat_inventario();
    if (chat_tiene($n, ['ticket','promedio de compra','gasto promedio','valor promedio'])) return ['intencion' => 'ticket'] + chat_ticket($n);
    if (chat_tiene($n, ['metodo','tarjeta','efectivo','transferencia','forma de pago','formas de pago'])) return ['intencion' => 'metodos'] + chat_metodos($n);
    if (chat_tiene($n, ['mejores clientes','clientes top','cliente que mas','quien compra','quienes compran','clientes frecuentes','mejor cliente'])) return ['intencion' => 'clientes'] + chat_clientes($n);
    if (chat_tiene($n, ['resena','calificacion','satisfaccion','opinion','estrellas'])) return ['intencion' => 'resenas'] + chat_resenas();
    if (chat_tiene($n, ['taller','reparacion','pendiente','cola','especialista','cotizacion'])) return ['intencion' => 'taller'] + chat_taller();
    if (chat_tiene($n, ['suscrip','plan'])) return ['intencion' => 'suscripciones'] + chat_ventas($n, 'suscripcion');
    if (chat_tiene($n, ['usado','compras a clientes','ofertas'])) return ['intencion' => 'usados'] + chat_usados($n);
    if (chat_tiene($n, ['venta','vend','ingreso','ganancia','factur','dinero','cuanto llevamos','resumen','como vamos','panorama','kpi','numeros','reporte','pedidos'])) return ['intencion' => 'ventas'] + chat_ventas($n);

    // Un producto concreto: sus ventas.
    $ps = chat_buscar_productos($n);
    if ($ps) return ['intencion' => 'producto_ventas'] + chat_ventas_producto($ps[0], $n);

    return ['intencion' => 'desconocida'] + chat_resp('No identifiqué la métrica que buscas.', 'Prueba con “ventas de este mes”, “más vendidos”, “inventario bajo” o “ventas por día”.') + ['sugerencias' => ['Resumen de ventas', 'Productos más vendidos', 'Ayuda']];
}

/** Ingresos simulados por tipo dentro de un periodo (excluye reembolsos y compras a clientes). */
function chat_ingresos(string $desde, string $hasta): array {
    $r = fila("SELECT COALESCE(SUM(CASE WHEN pedido_id IS NOT NULL THEN total END),0) pedidos, COALESCE(SUM(CASE WHEN reparacion_id IS NOT NULL THEN total END),0) reparaciones, COALESCE(SUM(CASE WHEN suscripcion_id IS NOT NULL THEN total END),0) suscripciones, COUNT(*) pagos FROM rf_payments WHERE estado='pagado' AND oferta_id IS NULL AND creado>=? AND creado<?", [$desde, $hasta]);
    $r = array_map('intval', $r);
    $r['total'] = $r['pedidos'] + $r['reparaciones'] + $r['suscripciones'];
    return $r;
}

function chat_ventas(string $n, ?string $solo = null): array {
    [$desde, $hasta, $etq] = chat_periodo($n);
    $ing = chat_ingresos($desde, $hasta);
    $ped = fila("SELECT COUNT(*) n, COALESCE(SUM(total),0) monto FROM rf_orders WHERE estado<>'cancelado' AND creado>=? AND creado<?", [$desde, $hasta]);
    $unidades = (int)consulta("SELECT COALESCE(SUM(i.cantidad),0) FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id WHERE o.estado<>'cancelado' AND o.creado>=? AND o.creado<?", [$desde, $hasta])->fetchColumn();
    $cancel = (int)consulta("SELECT COUNT(*) FROM rf_orders WHERE estado='cancelado' AND creado>=? AND creado<?", [$desde, $hasta])->fetchColumn();
    $subs = fila("SELECT COUNT(*) n, COALESCE(SUM(total),0) monto FROM rf_subscriptions WHERE estado<>'cancelada' AND creado>=? AND creado<?", [$desde, $hasta]);
    if ($solo === 'suscripcion') {
        $por = filas("SELECT plataforma, COUNT(*) n, SUM(total) monto FROM rf_subscriptions WHERE estado<>'cancelada' AND creado>=? AND creado<? GROUP BY plataforma ORDER BY monto DESC", [$desde, $hasta]);
        return chat_resp("Suscripciones en $etq: ".(int)$subs['n'].((int)$subs['n'] === 1 ? ' solicitud' : ' solicitudes').' por '.dinero($subs['monto']).'.', 'Cobrado (pagos simulados registrados): '.dinero($ing['suscripciones']).'.')
            + ($por ? ['grafica' => ['titulo' => 'Importe por plataforma', 'datos' => array_map(fn($p) => [$p['plataforma'], (int)$p['monto']], $por), 'moneda' => true]] : [])
            + ['sugerencias' => ['Resumen de ventas', 'Planes más vendidos'], 'enlaces' => [['Entregas digitales', ruta('mis_suscripciones')]]];
    }
    $resp = chat_resp("Resumen de $etq:", $ing['total'] ? 'Ingresos simulados cobrados: '.dinero($ing['total']).' en '.$ing['pagos'].' '.($ing['pagos'] === 1 ? 'pago' : 'pagos').'.' : 'Aún no hay pagos registrados en este periodo.');
    $resp['tabla'] = ['columnas' => ['Indicador', 'Valor'], 'filas' => [
        ['Pedidos de videojuegos', (int)$ped['n'].' · '.dinero($ped['monto'])],
        ['Unidades vendidas', (string)$unidades],
        ['Pedidos cancelados', (string)$cancel],
        ['Suscripciones solicitadas', (int)$subs['n'].' · '.dinero($subs['monto'])],
        ['Cobrado en videojuegos', dinero($ing['pedidos'])],
        ['Cobrado en reparaciones', dinero($ing['reparaciones'])],
        ['Cobrado en suscripciones', dinero($ing['suscripciones'])],
    ]];
    if ($ing['total']) $resp['grafica'] = ['titulo' => 'Ingresos por línea de negocio', 'datos' => [['Videojuegos', $ing['pedidos']], ['Reparaciones', $ing['reparaciones']], ['Suscripciones', $ing['suscripciones']]], 'moneda' => true];
    $resp['texto'][] = 'Montos de demostración: no son movimientos bancarios.';
    $resp['sugerencias'] = ['Comparar con el mes pasado', 'Productos más vendidos', 'Ventas por día', 'Ticket promedio'];
    $resp['enlaces'] = [['Abrir reportes', ruta('reportes')]];
    return $resp;
}

function chat_top_productos(string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n, '90');
    $limite = preg_match('/top (\d{1,2})|(\d{1,2}) mas vendid/', $n, $m) ? max(1, min(15, (int)($m[1] ?: $m[2]))) : 5;
    $plat = chat_plataforma($n);
    $sql = "SELECT i.titulo, i.plataforma, SUM(i.cantidad) unidades, SUM(i.cantidad*i.precio) monto FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id WHERE o.estado<>'cancelado' AND o.creado>=? AND o.creado<?";
    $params = [$desde, $hasta];
    if ($plat) { $sql .= ' AND i.plataforma LIKE ?'; $params[] = $plat[1]; }
    $rows = filas($sql." GROUP BY i.producto_id, i.titulo, i.plataforma ORDER BY unidades DESC, monto DESC LIMIT $limite", $params);
    if (!$rows) return chat_resp("No hay ventas de videojuegos en $etq".($plat ? ' para '.$plat[0] : '').'.') + ['sugerencias' => ['Más vendidos de todo el historial', 'Resumen de ventas']];
    $top = $rows[0];
    return chat_resp("Top $limite de $etq".($plat ? ' en '.$plat[0] : '').'. El líder es '.$top['titulo'].' con '.$top['unidades'].' '.((int)$top['unidades'] === 1 ? 'unidad' : 'unidades').' ('.dinero($top['monto']).').') + [
        'grafica' => ['titulo' => 'Unidades vendidas', 'datos' => array_map(fn($r) => [$r['titulo'], (int)$r['unidades']], $rows)],
        'tabla' => ['columnas' => ['#', 'Juego', 'Plataforma', 'Unidades', 'Importe'], 'filas' => array_map(fn($r, $i) => [(string)($i + 1), $r['titulo'], $r['plataforma'], (string)$r['unidades'], dinero($r['monto'])], $rows, array_keys($rows))],
        'sugerencias' => ['Ventas por plataforma', 'Inventario bajo', 'Más vendidos de este mes'],
    ];
}

function chat_por_plataforma(string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n, '90');
    $rows = filas("SELECT i.plataforma, SUM(i.cantidad) unidades, SUM(i.cantidad*i.precio) monto FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id WHERE o.estado<>'cancelado' AND o.creado>=? AND o.creado<? GROUP BY i.plataforma ORDER BY monto DESC", [$desde, $hasta]);
    if (!$rows) return chat_resp("No hay ventas de videojuegos en $etq.");
    $total = array_sum(array_map(fn($r) => (int)$r['monto'], $rows));
    return chat_resp("Ventas de videojuegos por plataforma en $etq. ".$rows[0]['plataforma'].' concentra el '.round((int)$rows[0]['monto'] * 100 / max(1, $total)).' % del importe.') + [
        'grafica' => ['titulo' => 'Importe por plataforma', 'datos' => array_map(fn($r) => [$r['plataforma'], (int)$r['monto']], $rows), 'moneda' => true],
        'tabla' => ['columnas' => ['Plataforma', 'Unidades', 'Importe', 'Participación'], 'filas' => array_map(fn($r) => [$r['plataforma'], (string)$r['unidades'], dinero($r['monto']), round((int)$r['monto'] * 100 / max(1, $total)).' %'], $rows)],
        'sugerencias' => ['Productos más vendidos', 'Inventario bajo'],
    ];
}

function chat_tendencia(string $n): array {
    $dias = preg_match('/(\d{1,3}) dias?/', $n, $m) ? max(2, min(90, (int)$m[1])) : (chat_tiene($n, ['mes']) ? 30 : 14);
    $desde = (new DateTimeImmutable('today'))->modify('-'.($dias - 1).' days');
    $datos = [];
    foreach (filas("SELECT DATE(creado) d, SUM(total) monto FROM rf_payments WHERE estado='pagado' AND oferta_id IS NULL AND creado>=? GROUP BY DATE(creado)", [$desde->format('Y-m-d')]) as $r) $datos[$r['d']] = (int)$r['monto'];
    $serie = []; $total = 0; $mejor = ['', 0];
    for ($i = 0; $i < $dias; $i++) {
        $d = $desde->modify("+$i days"); $v = $datos[$d->format('Y-m-d')] ?? 0; $total += $v;
        $serie[] = [$d->format('d/m'), $v];
        if ($v > $mejor[1]) $mejor = [$d->format('d/m'), $v];
    }
    $resp = chat_resp("Ingresos cobrados por día en los últimos $dias días: ".dinero($total).' en total, '.dinero(intdiv($total, $dias)).' de promedio diario.', $mejor[1] ? 'El mejor día fue el '.$mejor[0].' con '.dinero($mejor[1]).'.' : 'No hubo cobros en este periodo.');
    $resp['grafica'] = ['titulo' => 'Ingresos por día', 'datos' => $serie, 'moneda' => true, 'tipo' => 'columnas'];
    $resp['sugerencias'] = ['Ventas por día de los últimos 30 días', 'Comparar con el mes pasado', 'Resumen de ventas'];
    return $resp;
}

function chat_comparar(): array {
    $hoy = new DateTimeImmutable('today');
    $iniA = $hoy->modify('first day of this month'); $man = $hoy->modify('+1 day');
    $iniB = $hoy->modify('first day of last month');
    // Mismo número de días transcurridos para comparar de forma justa.
    $finB = $iniB->modify('+'.((int)$hoy->format('j')).' days');
    if ($finB > $iniA) $finB = $iniA;
    $a = chat_ingresos($iniA->format('Y-m-d'), $man->format('Y-m-d'));
    $b = chat_ingresos($iniB->format('Y-m-d'), $finB->format('Y-m-d'));
    $pa = (int)consulta("SELECT COUNT(*) FROM rf_orders WHERE estado<>'cancelado' AND creado>=? AND creado<?", [$iniA->format('Y-m-d'), $man->format('Y-m-d')])->fetchColumn();
    $pb = (int)consulta("SELECT COUNT(*) FROM rf_orders WHERE estado<>'cancelado' AND creado>=? AND creado<?", [$iniB->format('Y-m-d'), $finB->format('Y-m-d')])->fetchColumn();
    $var = fn(int $x, int $y) => $y === 0 ? ($x > 0 ? 'nuevo' : 'sin cambio') : (($x >= $y ? '+' : '').round(($x - $y) * 100 / $y, 1).' %');
    $dias = (int)$hoy->format('j');
    $resp = chat_resp('Comparación '.($dias === 1 ? 'del primer día' : "de los primeros $dias días").' de este mes contra el mismo tramo del mes pasado.', $a['total'] >= $b['total'] ? 'Vamos '.($b['total'] ? 'arriba' : 'mejor').' en ingresos: '.$var($a['total'], $b['total']).'.' : 'Vamos abajo en ingresos: '.$var($a['total'], $b['total']).'.');
    $resp['tabla'] = ['columnas' => ['Indicador', 'Este mes', 'Mes pasado', 'Variación'], 'filas' => [
        ['Ingresos totales', dinero($a['total']), dinero($b['total']), $var($a['total'], $b['total'])],
        ['Videojuegos', dinero($a['pedidos']), dinero($b['pedidos']), $var($a['pedidos'], $b['pedidos'])],
        ['Reparaciones', dinero($a['reparaciones']), dinero($b['reparaciones']), $var($a['reparaciones'], $b['reparaciones'])],
        ['Suscripciones', dinero($a['suscripciones']), dinero($b['suscripciones']), $var($a['suscripciones'], $b['suscripciones'])],
        ['Pedidos', (string)$pa, (string)$pb, $var($pa, $pb)],
    ]];
    $resp['grafica'] = ['titulo' => 'Ingresos', 'datos' => [['Mes pasado', $b['total']], ['Este mes', $a['total']]], 'moneda' => true];
    $resp['sugerencias'] = ['Ventas por día', 'Productos más vendidos de este mes'];
    return $resp;
}

function chat_inventario(): array {
    $bajos = filas('SELECT id,titulo,plataforma,stock,precio FROM rf_products WHERE activo=1 AND stock<=2 ORDER BY stock, titulo');
    $tot = fila('SELECT COUNT(*) n, COALESCE(SUM(stock),0) unidades, COALESCE(SUM(stock*precio),0) valor FROM rf_products WHERE activo=1');
    $resp = chat_resp('Inventario visible: '.$tot['n'].' títulos, '.$tot['unidades'].' unidades, valor de venta '.dinero($tot['valor']).'.');
    if (!$bajos) { $resp['texto'][] = 'Ningún título está agotado ni con 2 unidades o menos.'; }
    else {
        $agot = count(array_filter($bajos, fn($b) => (int)$b['stock'] === 0));
        $resp['texto'][] = count($bajos).' '.(count($bajos) === 1 ? 'título necesita' : 'títulos necesitan').' atención'.($agot ? " ($agot agotados)" : '').'.';
        $resp['tabla'] = ['columnas' => ['Juego', 'Plataforma', 'Stock', 'Precio'], 'filas' => array_map(fn($b) => [$b['titulo'], $b['plataforma'], (int)$b['stock'] === 0 ? 'Agotado' : (string)$b['stock'], dinero($b['precio'])], $bajos)];
    }
    $rot = filas("SELECT p.titulo, SUM(i.cantidad) u FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id JOIN rf_products p ON p.id=i.producto_id WHERE o.estado<>'cancelado' AND o.creado>=? AND p.activo=1 AND p.stock<=3 GROUP BY p.id,p.titulo ORDER BY u DESC LIMIT 3", [(new DateTimeImmutable('-30 days'))->format('Y-m-d')]);
    if ($rot) $resp['lista'] = array_map(fn($r) => 'Prioridad para resurtir: '.$r['titulo'].' ('.$r['u'].' vendidos en 30 días, poco stock).', $rot);
    $resp['enlaces'] = [['Abrir inventario', ruta('inventario')]];
    $resp['sugerencias'] = ['Productos más vendidos', 'Ventas por plataforma'];
    return $resp;
}

function chat_ticket(string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n);
    $r = fila("SELECT COUNT(*) n, COALESCE(AVG(total),0) prom, COALESCE(MAX(total),0) maxi FROM rf_orders WHERE estado<>'cancelado' AND creado>=? AND creado<?", [$desde, $hasta]);
    $u = (float)consulta("SELECT COALESCE(AVG(x.u),0) FROM (SELECT SUM(i.cantidad) u FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id WHERE o.estado<>'cancelado' AND o.creado>=? AND o.creado<? GROUP BY o.id) x", [$desde, $hasta])->fetchColumn();
    $rep = (int)consulta("SELECT COALESCE(AVG(total),0) FROM rf_payments WHERE estado='pagado' AND reparacion_id IS NOT NULL AND creado>=? AND creado<?", [$desde, $hasta])->fetchColumn();
    if (!(int)$r['n']) return chat_resp("No hay pedidos en $etq para calcular el ticket promedio.") + ['sugerencias' => ['Ticket promedio de todo el historial']];
    return chat_resp("Ticket promedio de videojuegos en $etq: ".dinero((int)round((float)$r['prom'])).'.') + ['tabla' => ['columnas' => ['Indicador', 'Valor'], 'filas' => [['Pedidos', (string)$r['n']], ['Ticket promedio', dinero((int)round((float)$r['prom']))], ['Pedido más alto', dinero($r['maxi'])], ['Juegos por pedido', number_format($u, 1)], ['Cobro promedio por reparación', $rep ? dinero($rep) : 'Sin datos']]], 'sugerencias' => ['Mejores clientes', 'Métodos de pago']];
}

function chat_metodos(string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n, '90');
    $rows = filas("SELECT metodo, COUNT(*) n, SUM(total) monto FROM rf_payments WHERE estado='pagado' AND oferta_id IS NULL AND creado>=? AND creado<? GROUP BY metodo ORDER BY monto DESC", [$desde, $hasta]);
    if (!$rows) return chat_resp("No hay pagos registrados en $etq.");
    return chat_resp("Métodos de pago (simulados) en $etq. El más usado por importe es ".mb_strtolower($rows[0]['metodo']).'.') + ['grafica' => ['titulo' => 'Importe por método', 'datos' => array_map(fn($r) => [$r['metodo'], (int)$r['monto']], $rows), 'moneda' => true], 'tabla' => ['columnas' => ['Método', 'Pagos', 'Importe'], 'filas' => array_map(fn($r) => [$r['metodo'], (string)$r['n'], dinero($r['monto'])], $rows)]];
}

function chat_clientes(string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n, '90');
    $rows = filas("SELECT u.nombre, COUNT(*) pagos, SUM(p.total) monto FROM rf_payments p JOIN rf_users u ON u.id=COALESCE((SELECT cliente_id FROM rf_orders WHERE id=p.pedido_id),(SELECT cliente_id FROM rf_repairs WHERE id=p.reparacion_id),(SELECT cliente_id FROM rf_subscriptions WHERE id=p.suscripcion_id)) WHERE p.estado='pagado' AND p.oferta_id IS NULL AND p.creado>=? AND p.creado<? GROUP BY u.id,u.nombre ORDER BY monto DESC LIMIT 5", [$desde, $hasta]);
    if (!$rows) return chat_resp("No hay compras pagadas en $etq.");
    return chat_resp("Clientes con mayor consumo en $etq:") + ['tabla' => ['columnas' => ['Cliente', 'Pagos', 'Importe'], 'filas' => array_map(fn($r) => [$r['nombre'], (string)$r['pagos'], dinero($r['monto'])], $rows)], 'grafica' => ['titulo' => 'Importe por cliente', 'datos' => array_map(fn($r) => [$r['nombre'], (int)$r['monto']], $rows), 'moneda' => true]];
}

function chat_resenas(): array {
    $r = fila('SELECT COUNT(*) n, COALESCE(AVG(estrellas),0) prom FROM rf_reviews');
    if (!(int)$r['n']) return chat_resp('Todavía no hay reseñas de clientes.');
    $dist = filas('SELECT estrellas, COUNT(*) n FROM rf_reviews GROUP BY estrellas ORDER BY estrellas DESC');
    $ult = filas('SELECT r.estrellas, r.comentario, u.nombre FROM rf_reviews r JOIN rf_users u ON u.id=r.cliente_id ORDER BY r.id DESC LIMIT 3');
    return chat_resp('Calificación promedio: '.number_format((float)$r['prom'], 1).' / 5 en '.$r['n'].' '.((int)$r['n'] === 1 ? 'reseña' : 'reseñas').'.') + ['grafica' => ['titulo' => 'Distribución', 'datos' => array_map(fn($d) => [$d['estrellas'].' ★', (int)$d['n']], $dist)], 'lista' => array_map(fn($x) => str_repeat('★', (int)$x['estrellas']).' “'.mb_strimwidth($x['comentario'], 0, 80, '…').'” · '.$x['nombre'], $ult)];
}

function chat_taller(): array {
    $rows = filas('SELECT estado, COUNT(*) n FROM rf_repairs GROUP BY estado');
    $map = array_column($rows, 'n', 'estado');
    $prom = fila("SELECT AVG(TIMESTAMPDIFF(HOUR, r.creado, h.creado))/24 d FROM rf_repairs r JOIN rf_history h ON h.reparacion_id=r.id AND h.nuevo='entregada'");
    $activos = array_sum(array_map('intval', array_intersect_key($map, array_flip(['asignada', 'diagnostico', 'reparando', 'pruebas']))));
    $resp = chat_resp('Estado del taller: '.$activos.' '.($activos === 1 ? 'reparación activa' : 'reparaciones activas').', '.(int)($map['recibida'] ?? 0).' por cotizar, '.((int)($map['cotizada'] ?? 0) + (int)($map['pausada'] ?? 0)).' esperando autorización y '.(int)($map['terminada'] ?? 0).' listas para entregar.');
    if ($prom && $prom['d'] !== null) $resp['texto'][] = 'Tiempo promedio de solicitud a entrega: '.number_format((float)$prom['d'], 1).' días.';
    if ($rows) $resp['grafica'] = ['titulo' => 'Expedientes por estado', 'datos' => array_map(fn($r) => [etiqueta($r['estado']), (int)$r['n']], $rows)];
    $carga = filas("SELECT u.nombre, COUNT(r.id) n FROM rf_users u LEFT JOIN rf_repairs r ON r.tecnico_id=u.id AND r.estado IN ('asignada','diagnostico','reparando','pruebas','pausada') WHERE u.rol='especialista' AND u.activo=1 GROUP BY u.id,u.nombre ORDER BY n DESC");
    if ($carga) $resp['lista'] = array_map(fn($c) => 'Carga de '.$c['nombre'].': '.$c['n'].' '.((int)$c['n'] === 1 ? 'trabajo' : 'trabajos'), $carga);
    $resp['enlaces'] = [['Solicitudes', ruta('solicitudes')], ['Reparaciones', ruta('reparaciones')]];
    $resp['sugerencias'] = ['Reseñas', 'Resumen de ventas'];
    return $resp;
}

function chat_usados(string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n, '90');
    $est = filas('SELECT estado, COUNT(*) n FROM rf_offers WHERE creado>=? AND creado<? GROUP BY estado', [$desde, $hasta]);
    $pag = (int)consulta("SELECT COALESCE(SUM(total),0) FROM rf_payments WHERE estado='pagado' AND oferta_id IS NOT NULL AND creado>=? AND creado<?", [$desde, $hasta])->fetchColumn();
    if (!$est) return chat_resp("No hay ofertas de juegos usados en $etq.");
    return chat_resp("Compra de usados en $etq: pagado a clientes ".dinero($pag).' (salida simulada).') + ['tabla' => ['columnas' => ['Estado', 'Ofertas'], 'filas' => array_map(fn($e) => [etiqueta($e['estado']), (string)$e['n']], $est)], 'enlaces' => [['Compra de usados', ruta('ofertas')]]];
}

function chat_ventas_producto(array $p, string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n, '90');
    $r = fila("SELECT COALESCE(SUM(i.cantidad),0) u, COALESCE(SUM(i.cantidad*i.precio),0) m FROM rf_order_items i JOIN rf_orders o ON o.id=i.pedido_id WHERE i.producto_id=? AND o.estado<>'cancelado' AND o.creado>=? AND o.creado<?", [$p['id'], $desde, $hasta]);
    return chat_resp($p['titulo'].' ('.$p['plataforma']."): {$r['u']} unidades vendidas en $etq por ".dinero($r['m']).'.', 'Stock actual: '.$p['stock'].' · Precio: '.dinero($p['precio']).'.') + ['enlaces' => [['Editar producto', ruta('producto_editar', ['id' => $p['id']])]], 'sugerencias' => ['Productos más vendidos', 'Inventario bajo']];
}

function chat_stats_chat(string $n): array {
    [$desde, $hasta, $etq] = chat_periodo($n, '30');
    $nombres = ['producto' => 'Descripción de juegos', 'producto_varios' => 'Búsqueda de juegos', 'catalogo' => 'Catálogo y filtros', 'recomendar' => 'Recomendaciones', 'planes' => 'Suscripciones', 'falla' => 'Fallas de consolas', 'servicios' => 'Servicios del taller', 'mis_reparaciones' => 'Estado de reparaciones', 'folio' => 'Consulta por folio', 'mis_pedidos' => 'Estado de pedidos', 'vender' => 'Vender usados', 'pagos' => 'Pagos', 'desconocida' => 'No entendidas', 'saludo' => 'Saludos', 'ayuda' => 'Ayuda', 'citas' => 'Citas y horarios', 'como_comprar' => 'Cómo comprar', 'cuenta' => 'Cuenta', 'entregas' => 'Entregas', 'tiempos' => 'Tiempos'];
    try { $rows = filas("SELECT intencion, COUNT(*) n FROM rf_chat_log WHERE bot='cliente' AND creado>=? AND creado<? GROUP BY intencion ORDER BY n DESC LIMIT 8", [$desde, $hasta]); }
    catch (Throwable $e) { $rows = []; }
    if (!$rows) return chat_resp("Aún no hay conversaciones de clientes en $etq.");
    $total = array_sum(array_map(fn($r) => (int)$r['n'], $rows));
    $resp = chat_resp("Los clientes hicieron $total preguntas al asistente en $etq. Esto es lo que más consultan:") + ['grafica' => ['titulo' => 'Temas consultados', 'datos' => array_map(fn($r) => [$nombres[$r['intencion']] ?? $r['intencion'], (int)$r['n']], $rows)]];
    try { $ult = filas("SELECT pregunta FROM rf_chat_log WHERE bot='cliente' AND intencion='desconocida' ORDER BY id DESC LIMIT 3"); } catch (Throwable $e) { $ult = []; }
    if ($ult) $resp['lista'] = array_map(fn($u) => 'Sin respuesta clara: “'.mb_strimwidth($u['pregunta'], 0, 80, '…').'”', $ult);
    return $resp;
}

function chat_especialista(string $n, array $u): array {
    if ($n === '' || (preg_match('/^(hola|buenas|buenos dias|hey|que tal)\b/', $n) && mb_strlen($n) < 25)) return ['intencion' => 'saludo'] + chat_bienvenida('equipo', $u);
    if (chat_tiene($n, ['ayuda','que puedes','opciones'])) return ['intencion' => 'ayuda'] + chat_resp('Puedo ayudarte con:') + ['lista' => ['“Mis trabajos pendientes”: tu cola por etapa y cuál conviene seguir.', '“Próximas citas”: recepciones y entregas de tus expedientes.', '“RF-00001”: el estado y la bitácora de un folio asignado.', '“Resumen del taller”: carga general sin datos de ventas.'], 'sugerencias' => ['Mis trabajos pendientes', 'Próximas citas']];
    if (chat_tiene($n, ['resumen del taller','taller','general'])) return ['intencion' => 'taller'] + chat_taller();
    if (chat_tiene($n, ['venta','ingreso','vendid','inventario','ganancia','cliente'])) return ['intencion' => 'restringido'] + chat_resp('Las estadísticas de ventas son exclusivas de administración.', 'Puedo ayudarte con tus trabajos asignados y tu agenda.') + ['sugerencias' => ['Mis trabajos pendientes', 'Próximas citas']];
    if (chat_tiene($n, ['cita','agenda','hoy','manana','proxima'])) {
        $citas = filas("SELECT a.fecha,a.tipo,c.marca,c.modelo,r.id FROM rf_appointments a JOIN rf_repairs r ON r.id=a.reparacion_id JOIN rf_consoles c ON c.id=r.consola_id WHERE r.tecnico_id=? AND a.estado='programada' AND a.fecha>=NOW() ORDER BY a.fecha LIMIT 6", [$u['id']]);
        if (!$citas) return ['intencion' => 'citas'] + chat_resp('No tienes citas próximas en tus expedientes.') + ['enlaces' => [['Agenda', ruta('citas')]]];
        return ['intencion' => 'citas'] + chat_resp('Tus próximas citas:') + ['tabla' => ['columnas' => ['Fecha', 'Motivo', 'Consola', 'Folio'], 'filas' => array_map(fn($c) => [date('d/m H:i', strtotime($c['fecha'])), $c['tipo'], $c['marca'].' '.$c['modelo'], folio('reparacion', (int)$c['id'])], $citas)]];
    }
    if (preg_match('/\brf[\s-]?0*(\d{1,7})\b/', $n, $m)) return ['intencion' => 'folio'] + chat_folio('reparacion', (int)$m[1], $u);
    $rows = filas("SELECT r.id,r.estado,r.servicio,r.actualizado,c.marca,c.modelo FROM rf_repairs r JOIN rf_consoles c ON c.id=r.consola_id WHERE r.tecnico_id=? AND r.estado NOT IN ('entregada','cancelada') ORDER BY FIELD(r.estado,'pruebas','reparando','diagnostico','asignada','pausada','terminada'), r.actualizado", [$u['id']]);
    if (!$rows) return ['intencion' => 'trabajos'] + chat_resp('No tienes trabajos abiertos. ¡Mesa limpia!') + ['sugerencias' => ['Próximas citas']];
    $por = array_count_values(array_column($rows, 'estado'));
    $resumen = implode(', ', array_map(fn($e, $c) => "$c ".mb_strtolower(etiqueta($e)), array_keys($por), $por));
    $viejo = $rows[0];
    return ['intencion' => 'trabajos'] + chat_resp('Tienes '.count($rows).' '.(count($rows) === 1 ? 'trabajo abierto' : 'trabajos abiertos').": $resumen.", 'Sugerencia: continúa con '.folio('reparacion', (int)$viejo['id']).' ('.$viejo['marca'].' '.$viejo['modelo'].'), que está '.mb_strtolower(etiqueta($viejo['estado'])).'.') + [
        'tabla' => ['columnas' => ['Folio', 'Consola', 'Servicio', 'Estado'], 'filas' => array_map(fn($r) => [folio('reparacion', (int)$r['id']), $r['marca'].' '.$r['modelo'], $r['servicio'], etiqueta($r['estado'])], $rows)],
        'grafica' => ['titulo' => 'Trabajos por etapa', 'datos' => array_map(fn($e, $c) => [etiqueta($e), $c], array_keys($por), $por)],
        'enlaces' => [['Abrir '.folio('reparacion', (int)$viejo['id']), ruta('detalle', ['tipo' => 'reparacion', 'id' => $viejo['id']])]],
        'sugerencias' => ['Próximas citas', 'Resumen del taller'],
    ];
}

/* ======================================================================
 *  API JSON
 * ====================================================================== */

function chat_bots_permitidos(?array $u): array {
    if (!$u || $u['rol'] === 'cliente') return ['cliente'];
    return ['equipo', 'cliente'];
}

function chat_api(): void {
    header('Content-Type: application/json; charset=utf-8');
    $salida = function (int $code, array $data): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; };
    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $salida(405, ['ok' => false, 'error' => 'Método no permitido.']);
        if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) $salida(419, ['ok' => false, 'error' => 'La sesión expiró. Recarga la página.']);
        $u = usuario();
        $bot = (string)($_POST['bot'] ?? 'cliente');
        if (!in_array($bot, chat_bots_permitidos($u), true)) $salida(403, ['ok' => false, 'error' => 'Este asistente no está disponible para tu cuenta.']);
        $clave = $bot.'_'.($u['id'] ?? 0);
        $hist = &$_SESSION['chat'][$clave];
        $hist ??= [];
        $op = (string)($_POST['op'] ?? 'mensaje');
        if ($op === 'reiniciar') {
            $hist = [];
            unset($_SESSION['chat_contexto'][$clave]);
            $_SESSION['chat_generacion'][$clave] = ($_SESSION['chat_generacion'][$clave] ?? 0) + 1;
        }
        if ($op === 'historial' || $op === 'reiniciar') {
            if (!$hist) $hist[] = ['b', chat_bienvenida($bot, $u)];
            $activo = ia_disponible();
            $salida(200, ['ok' => true, 'historial' => $hist, 'motor'=>$activo ? 'ia' : 'reglas', 'ia_activa'=>$activo]);
        }
        $msg = trim((string)($_POST['mensaje'] ?? ''));
        if ($msg === '' || mb_strlen($msg) > 400) $salida(422, ['ok' => false, 'error' => 'Escribe una pregunta de hasta 400 caracteres.']);
        $ahora = time();
        $_SESSION['chat_t'] = array_values(array_filter($_SESSION['chat_t'] ?? [], fn($t) => $t > $ahora - 60));
        if (count($_SESSION['chat_t']) >= CHAT_MAX_POR_MINUTO) $salida(429, ['ok' => false, 'error' => 'Vas muy rápido. Espera unos segundos.']);
        $_SESSION['chat_t'][] = $ahora;

        $completo = chat_completar($msg, $_SESSION['chat_contexto'][$clave] ?? []);
        $r = $bot === 'equipo' ? chat_equipo($completo, $u) : chat_cliente($completo, $u);
        // Una pregunta por otra plataforma conserva el juego, pero nunca atribuye
        // su precio o existencias a una versión que el catálogo no contiene.
        if ($bot === 'cliente' && $completo !== $msg && chat_plataforma(chat_normalizar($msg))) {
            $plataforma = chat_plataforma(chat_normalizar($msg))[0];
            $producto = $_SESSION['chat_contexto'][$clave]['producto'] ?? '';
            if ($producto !== '') {
                $coincidencias = array_filter(chat_buscar_productos(chat_normalizar($producto)), function ($p) use ($plataforma) {
                    return chat_plataforma(chat_normalizar($p['plataforma']))[0] === $plataforma;
                });
                if (!$coincidencias) $r = ['intencion'=>'producto'] + chat_resp("No hay una versión de $producto para $plataforma en el catálogo actual.");
            }
        }
        $intencion = (string)($r['intencion'] ?? 'desconocida'); unset($r['intencion']);
        $r['motor'] = 'reglas';
        $contexto = chat_recordar($completo, $intencion, []);
        chat_registrar($u, $bot, $msg, $intencion);
        $hechos = ia_hechos($r);
        $activo = config_ia()['activo'] && ia_disponible();
        if ($activo && $intencion === 'desconocida') $hechos .= "\n".chat_contexto_abierto($bot,$u);
        $previo = $hist;
        // Evita mantener bloqueada la sesión durante la generación del modelo.
        // php -S en Windows sigue siendo monohilo: usar Apache para concurrencia.
        $generacion = $_SESSION['chat_generacion'][$clave] ?? 0;
        session_write_close();
        if ($activo) $r = ia_redactar($r,$msg,$previo,$bot,$hechos);
        session_start();
        if (($_SESSION['uid'] ?? 0) == ($u['id'] ?? 0) && ($_SESSION['chat_generacion'][$clave] ?? 0) === $generacion) {
            $_SESSION['chat_contexto'][$clave] = $contexto;
            $_SESSION['chat'][$clave][] = ['u', $msg];
            $_SESSION['chat'][$clave][] = ['b', $r];
            $_SESSION['chat'][$clave] = array_slice($_SESSION['chat'][$clave], -CHAT_MAX_HISTORIAL);
        }
        $salida(200, ['ok' => true, 'respuesta' => $r, 'motor'=>$r['motor']]);
    } catch (Throwable $e) {
        error_log('RetroFix chat: '.$e->getMessage());
        $salida(500, ['ok' => false, 'error' => 'No pude consultar la información. Intenta de nuevo.']);
    }
}
