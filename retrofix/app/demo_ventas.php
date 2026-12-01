<?php
// Datos de ventas de demostración para probar el asistente de estadísticas en LOCAL.
// Uso (desde la carpeta retrofix):  php app/demo_ventas.php
// Crea pedidos entregados y pagados en los últimos 75 días. Es idempotente y no modifica existencias:
// representa ventas pasadas ya resurtidas. No lo ejecutes en una base con datos reales.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/bootstrap.php';
if (fila("SELECT valor FROM rf_meta WHERE clave='ventas_demo'")) { echo "Las ventas de demostración ya existen.\n"; exit; }
$clientes = array_column(filas("SELECT id FROM rf_users WHERE rol='cliente' AND activo=1"), 'id');
$admin = fila("SELECT id FROM rf_users WHERE rol='administrador' ORDER BY id LIMIT 1");
$productos = filas('SELECT * FROM rf_products WHERE activo=1');
$planes = filas('SELECT * FROM rf_plans WHERE disponible=1');
if (!$clientes || !$admin || !$productos) { fwrite(STDERR, "Ejecuta primero php app/install.php.\n"); exit(1); }
mt_srand(2026);
// Algunos títulos se venden más para que el ranking sea interesante.
$pesos = []; foreach ($productos as $i => $p) $pesos = array_merge($pesos, array_fill(0, max(1, 6 - $i), $p));
$metodos = ['Tarjeta', 'Tarjeta', 'Efectivo', 'Transferencia'];
db()->beginTransaction();
try {
    $pedidos = 0; $subs = 0;
    for ($d = 75; $d >= 1; $d--) {
        $n = mt_rand(0, 100) < 35 ? 0 : mt_rand(1, $d < 30 ? 3 : 2);
        for ($k = 0; $k < $n; $k++) {
            $fecha = (new DateTimeImmutable("-$d days"))->setTime(mt_rand(10, 19), [0, 15, 30, 45][mt_rand(0, 3)])->format('Y-m-d H:i:s');
            $cliente = $clientes[array_rand($clientes)];
            $items = []; $lineas = mt_rand(1, 100) < 75 ? 1 : 2;
            for ($l = 0; $l < $lineas; $l++) { $p = $pesos[array_rand($pesos)]; $items[$p['id']] = [$p, ($items[$p['id']][1] ?? 0) + 1]; }
            $total = array_sum(array_map(fn($x) => (int)$x[0]['precio'] * $x[1], $items));
            consulta("INSERT INTO rf_orders(cliente_id,total,estado,token,creado,entregado) VALUES(?,?,'entregado',?,?,?)", [$cliente, $total, 'DEMO-'.bin2hex(random_bytes(10)), $fecha, $fecha]);
            $oid = (int)db()->lastInsertId();
            foreach ($items as [$p, $c]) consulta('INSERT INTO rf_order_items(pedido_id,producto_id,titulo,plataforma,condicion,cantidad,precio) VALUES(?,?,?,?,?,?,?)', [$oid, $p['id'], $p['titulo'], $p['plataforma'], $p['condicion'], $c, $p['precio']]);
            consulta('INSERT INTO rf_payments(pedido_id,autor_id,total,metodo,referencia,creado) VALUES(?,?,?,?,?,?)', [$oid, $cliente, $total, $metodos[array_rand($metodos)], 'DEMO-'.strtoupper(bin2hex(random_bytes(4))), $fecha]);
            consulta('INSERT INTO rf_receipts(pago_id,creado) VALUES(?,?)', [(int)db()->lastInsertId(), $fecha]);
            $pedidos++;
        }
        if ($planes && mt_rand(0, 100) < 18) {
            $plan = $planes[array_rand($planes)]; $cliente = $clientes[array_rand($clientes)];
            $fecha = (new DateTimeImmutable("-$d days"))->setTime(mt_rand(10, 19), 0)->format('Y-m-d H:i:s');
            consulta("INSERT INTO rf_subscriptions(cliente_id,plan_id,plataforma,nombre,duracion,region,total,estado,referencia,token,creado,entregado) VALUES(?,?,?,?,?,?,?,'entregada',?,?,?,?)", [$cliente, $plan['id'], $plan['plataforma'], $plan['nombre'], $plan['duracion'], $plan['region'], $plan['precio'], 'DEMO-'.strtoupper(bin2hex(random_bytes(4))), 'DEMO-'.bin2hex(random_bytes(10)), $fecha, $fecha]);
            $sid = (int)db()->lastInsertId();
            consulta('INSERT INTO rf_payments(suscripcion_id,autor_id,total,metodo,referencia,creado) VALUES(?,?,?,?,?,?)', [$sid, $cliente, $plan['precio'], 'Tarjeta', 'DEMO-'.strtoupper(bin2hex(random_bytes(4))), $fecha]);
            consulta('INSERT INTO rf_receipts(pago_id,creado) VALUES(?,?)', [(int)db()->lastInsertId(), $fecha]);
            $subs++;
        }
    }
    consulta("INSERT INTO rf_meta VALUES('ventas_demo',?)", [date('c')]);
    db()->commit();
    echo "Listo: $pedidos pedidos y $subs suscripciones de demostración en los últimos 75 días.\n";
} catch (Throwable $e) { db()->rollBack(); fwrite(STDERR, $e->getMessage()."\n"); exit(1); }
