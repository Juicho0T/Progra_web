<?php
declare(strict_types=1);

/** Contexto separado por bot y usuario, sin ampliar los permisos de las consultas. */
function chat_completar(string $mensaje, array $contexto): string {
    $normal = chat_normalizar($mensaje);
    if (!preg_match('/^(y\b|cuanto cuesta|hay en|hay mas|ese\b|eso\b|esa\b)/', $normal)) return $mensaje;
    $parts = [$mensaje];
    $platform = chat_plataforma($normal);
    if (!empty($contexto['producto'])) $parts[] = $contexto['producto'];
    if (!$platform && !empty($contexto['plataforma'])) $parts[] = $contexto['plataforma'];
    if (!empty($contexto['folio'])) $parts[] = $contexto['folio'];
    $intencion = $contexto['intencion'] ?? '';
    $metricas = ['ventas'=>'ventas','tendencia'=>'ventas por dia','top_productos'=>'productos mas vendidos','suscripciones'=>'ventas de suscripciones','ticket'=>'ticket promedio','metodos'=>'metodos de pago'];
    if (isset($metricas[$intencion])) {
        $parts[] = $metricas[$intencion];
        if (!preg_match('/mes|hoy|ayer|semana|dias|ano|histor/', $normal)) $parts[] = $contexto['periodo'] ?? '';
    }
    return implode(' ', array_filter($parts));
}

function chat_recordar(string $mensaje, string $intencion, array $anterior): array {
    $normal = chat_normalizar($mensaje);
    $contexto = ['intencion'=>$intencion];
    $products = chat_buscar_productos($normal);
    if ($products) $contexto['producto'] = $products[0]['titulo'];
    $platform = chat_plataforma($normal);
    if ($platform) $contexto['plataforma'] = $platform[0];
    if (preg_match('/\b(rf|pv|su|of)[\s-]?0*(\d{1,7})\b/', $normal, $match)) $contexto['folio'] = strtoupper($match[1]).'-'.$match[2];
    if (preg_match('/mes pasado|mes anterior|este mes|hoy|ayer|esta semana|ultimos \d+ dias|este ano/', $normal, $match)) $contexto['periodo'] = $match[0];
    return $contexto;
}

function chat_contexto_abierto(string $bot, ?array $usuario): string {
    if ($bot === 'cliente') {
        // Sólo información pública, incluso cuando Rifi lo abre un administrador.
        $publico = [
            'texto'=>['Servicios: diagnóstico, mantenimiento, reparación electrónica, pantallas, controles y restauración. Pagos simulados, entrega en taller y citas de 30 minutos.'],
            'tabla'=>['columnas'=>['Título','Plataforma','Condición','Precio','Existencias'], 'filas'=>[]],
        ];
        foreach (filas('SELECT titulo,plataforma,condicion,precio,stock FROM rf_products WHERE activo=1 ORDER BY id LIMIT 20') as $p) {
            $publico['tabla']['filas'][] = [$p['titulo'],$p['plataforma'],$p['condicion'],dinero($p['precio']),$p['stock']];
        }
        foreach (filas('SELECT nombre,plataforma,precio,duracion,region FROM rf_plans WHERE disponible=1 LIMIT 10') as $p) {
            $publico['texto'][] = implode(' | ', [$p['nombre'],$p['plataforma'],dinero($p['precio']),$p['duracion'],$p['region']]);
        }
        return ia_hechos($publico);
    }
    if (($usuario['rol'] ?? '') === 'administrador') return ia_hechos(chat_ventas('ultimos 30 dias'));
    return ''; // Para especialistas se usa únicamente el resultado ya autorizado.
}
