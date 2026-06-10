<?php
class PedidoController extends Controller {

    public function nuevo(?string $param = null): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);

        $mesa_id = (int)($_GET['mesa'] ?? 0);
        if (!$mesa_id) { $this->redirect('mesero/mesas'); return; }

        $db = Database::get();

        $s = $db->prepare("SELECT * FROM mesas WHERE id=? AND activa=1");
        $s->execute([$mesa_id]);
        $mesa = $s->fetch();
        if (!$mesa) { $this->redirect('mesero/mesas'); return; }

        $categorias = $db->query("
            SELECT * FROM categorias WHERE activa=1 ORDER BY orden
        ")->fetchAll();

        $platos = $db->query("
            SELECT p.*, c.nombre as cat_nombre
            FROM platos p
            JOIN categorias c ON c.id = p.categoria_id
            WHERE p.activo = 1
            ORDER BY c.orden, p.nombre
        ")->fetchAll();

        $variantes_raw = $db->query("
            SELECT * FROM variantes_plato WHERE activa=1 ORDER BY precio
        ")->fetchAll();
        $variantes = [];
        foreach ($variantes_raw as $v) {
            $variantes[$v['plato_id']][] = $v;
        }

        $opciones_raw = $db->query("
            SELECT op.*, GROUP_CONCAT(ov.valor ORDER BY ov.id SEPARATOR '||') as valores
            FROM opciones_personalizacion op
            LEFT JOIN opciones_valores ov ON ov.opcion_id = op.id
            GROUP BY op.id
        ")->fetchAll();
        $opciones = [];
        foreach ($opciones_raw as $op) {
            $opciones[$op['plato_id']][] = $op;
        }

        $s = $db->prepare("
            SELECT * FROM pedidos
            WHERE mesa_id=? AND estado NOT IN ('cobrado','cancelado')
            ORDER BY created_at DESC LIMIT 1
        ");
        $s->execute([$mesa_id]);
        $pedido_activo = $s->fetch();

        $items_activos = [];
        if ($pedido_activo) {
            $s = $db->prepare("
                SELECT dp.*, p.nombre as pnom, p.foto,
                       GROUP_CONCAT(dper.valor_elegido SEPARATOR ', ') as perso
                FROM detalle_pedido dp
                JOIN platos p ON p.id = dp.plato_id
                LEFT JOIN detalle_personalizacion dper ON dper.detalle_id = dp.id
                WHERE dp.pedido_id = ?
                GROUP BY dp.id
            ");
            $s->execute([$pedido_activo['id']]);
            $items_activos = $s->fetchAll();
        }

        $promo = $db->query("
            SELECT pr.*, p.nombre as pnom
            FROM promociones pr
            JOIN platos p ON p.id = pr.plato_id
            WHERE pr.activa=1
            AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= CURDATE())
            LIMIT 1
        ")->fetch();

        $titulo = 'Tomar Pedido — Mesa ' . $mesa['numero'];
        $this->view('mesero/nuevo_pedido', compact(
            'titulo','mesa','categorias','platos',
            'variantes','opciones','pedido_activo',
            'items_activos','promo'
        ));
    }

    public function confirmar(?string $param = null): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('mesero/mesas'); return;
        }

        $mesa_id = (int)($_POST['mesa_id'] ?? 0);
        $items   = json_decode($_POST['items'] ?? '[]', true);
        $nota    = isset($_POST['nota']) ? htmlspecialchars(trim($_POST['nota']), ENT_QUOTES, 'UTF-8') : '';

        if (!$mesa_id || empty($items)) {
            flash('error', 'No hay platos en el pedido.');
            $this->redirect('pedido/nuevo?mesa=' . $mesa_id);
            return;
        }

        $db    = Database::get();
        $total = 0;
        foreach ($items as $it) {
            $total += (float)$it['precio'] * (int)$it['cantidad'];
        }

        // Buscar pedido activo o crear nuevo
        $s = $db->prepare("
            SELECT id FROM pedidos
            WHERE mesa_id=? AND estado NOT IN ('cobrado','cancelado')
            LIMIT 1
        ");
        $s->execute([$mesa_id]);
        $pedido_id = $s->fetchColumn();

        if ($pedido_id) {
            $db->prepare("
                UPDATE pedidos
                SET total=total+?, nota_interna=?, updated_at=NOW()
                WHERE id=?
            ")->execute([$total, $nota ?: null, $pedido_id]);
        } else {
            $db->prepare("
                INSERT INTO pedidos(mesa_id, mesero_id, estado, nota_interna, total)
                VALUES(?, ?, 'en_cocina', ?, ?)
            ")->execute([
                $mesa_id,
                $_SESSION['usuario_id'],
                $nota ?: null,
                $total
            ]);
            $pedido_id = (int)$db->lastInsertId();
        }

        // Guardar ítems y personalizaciones
        foreach ($items as $it) {
            $sub = (float)$it['precio'] * (int)$it['cantidad'];
            $db->prepare("
                INSERT INTO detalle_pedido
                (pedido_id, plato_id, variante_id, cantidad, precio_unit, subtotal)
                VALUES(?,?,?,?,?,?)
            ")->execute([
                $pedido_id,
                (int)$it['plato_id'],
                !empty($it['variante_id']) ? (int)$it['variante_id'] : null,
                (int)$it['cantidad'],
                (float)$it['precio'],
                $sub,
            ]);
            $detalle_id = (int)$db->lastInsertId();

            if (!empty($it['perso']) && is_array($it['perso'])) {
                foreach ($it['perso'] as $op_id => $valor) {
                    if (trim((string)$valor) === '') continue;
                    $db->prepare("
                        INSERT INTO detalle_personalizacion
                        (detalle_id, opcion_id, valor_elegido)
                        VALUES(?,?,?)
                    ")->execute([
                        $detalle_id,
                        (int)$op_id,
                        htmlspecialchars(trim((string)$valor), ENT_QUOTES, 'UTF-8')
                    ]);
                }
            }
        }

        // Actualizar mesa
        $db->prepare("UPDATE mesas SET estado='ocupada' WHERE id=?")
           ->execute([$mesa_id]);

        // Notificar al cocinero (INSERT directo, sin función helper)
        $s = $db->prepare("SELECT numero FROM mesas WHERE id=?");
        $s->execute([$mesa_id]);
        $num = $s->fetchColumn();

        $db->prepare("
            INSERT INTO notificaciones(tipo, mensaje, pedido_id, destinatario_rol)
            VALUES('pedido_nuevo', ?, ?, ?)
        ")->execute(["🍽️ Nuevo pedido — Mesa {$num}", $pedido_id, ROL_COCINERO]);

        // Bitácora (INSERT directo)
        $db->prepare("
            INSERT INTO bitacora(usuario_id, accion, tabla, registro_id, detalle, ip)
            VALUES(?,?,?,?,?,?)
        ")->execute([
            $_SESSION['usuario_id'] ?? null,
            'nuevo_pedido', 'pedidos', $pedido_id,
            "Mesa {$mesa_id}",
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);

        flash('success', '¡Pedido enviado a cocina! 🍽️');
        $this->redirect('mesero/mesas');
    }

    public function ver(?string $param = null): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);
        $mesa_id = (int)($_GET['mesa'] ?? 0);
        $db = Database::get();

        $s = $db->prepare("
            SELECT pe.*, m.numero as mn
            FROM pedidos pe
            JOIN mesas m ON m.id = pe.mesa_id
            WHERE pe.mesa_id=? AND pe.estado NOT IN ('cobrado','cancelado')
            LIMIT 1
        ");
        $s->execute([$mesa_id]);
        $pedido = $s->fetch();

        if (!$pedido) {
            flash('error', 'No hay pedido activo en esta mesa.');
            $this->redirect('mesero/mesas');
            return;
        }

        $s = $db->prepare("
            SELECT dp.*, p.nombre as pnom,
                   GROUP_CONCAT(dper.valor_elegido SEPARATOR ', ') as perso
            FROM detalle_pedido dp
            JOIN platos p ON p.id = dp.plato_id
            LEFT JOIN detalle_personalizacion dper ON dper.detalle_id = dp.id
            WHERE dp.pedido_id = ?
            GROUP BY dp.id
        ");
        $s->execute([$pedido['id']]);
        $items = $s->fetchAll();

        $titulo = 'Pedido — Mesa ' . $pedido['mn'];
        $this->view('mesero/ver_pedido', compact('titulo','pedido','items'));
    }

    public function cancelar(?string $param = null): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);
        $id = (int)($_GET['id'] ?? 0);
        $db = Database::get();

        $s = $db->prepare("SELECT mesa_id FROM pedidos WHERE id=?");
        $s->execute([$id]);
        $p = $s->fetch();

        $db->prepare("UPDATE pedidos SET estado='cancelado' WHERE id=?")
           ->execute([$id]);

        if ($p) {
            $db->prepare("UPDATE mesas SET estado='libre' WHERE id=?")
               ->execute([$p['mesa_id']]);
        }

        $db->prepare("
            INSERT INTO bitacora(usuario_id, accion, tabla, registro_id, ip)
            VALUES(?,?,?,?,?)
        ")->execute([
            $_SESSION['usuario_id'] ?? null,
            'cancelar_pedido', 'pedidos', $id,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);

        flash('success', 'Pedido cancelado.');
        $this->redirect('mesero/mesas');
    }
    public function entregar(?string $param = null): void {
    requerir_rol(ROL_MESERO, ROL_ADMIN);

    $pedido_id = (int)($_POST['pedido_id'] ?? 0);
    $db        = Database::get();

    // Marcar ítems como entregados
    $db->prepare("
        UPDATE detalle_pedido SET estado_item='entregado'
        WHERE pedido_id=? AND estado_item='listo'
    ")->execute([$pedido_id]);

    // Marcar pedido como entregado
    $db->prepare("UPDATE pedidos SET estado='entregado' WHERE id=?")
       ->execute([$pedido_id]);

    // Notificar al cocinero que fue entregado
    $s = $db->prepare("
        SELECT m.numero FROM pedidos pe
        JOIN mesas m ON m.id = pe.mesa_id
        WHERE pe.id=?
    ");
    $s->execute([$pedido_id]);
    $mn = $s->fetchColumn();

    $db->prepare("
        INSERT INTO notificaciones(tipo, mensaje, pedido_id, destinatario_rol)
        VALUES('sistema', ?, ?, ?)
    ")->execute(["🚀 Entregado — Mesa {$mn}", $pedido_id, ROL_COCINERO]);

    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit;
}
}