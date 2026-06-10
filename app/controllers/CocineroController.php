<?php
class CocineroController extends Controller {

    public function index(): void { $this->panel(); }

    public function panel(): void {
        requerir_rol(ROL_COCINERO, ROL_ADMIN);
        $db = Database::get();

        $pedidos = $db->query("
            SELECT pe.*, m.numero as mn, u.nombre as mesero
            FROM pedidos pe
            JOIN mesas m ON m.id = pe.mesa_id
            JOIN usuarios u ON u.id = pe.mesero_id
            WHERE pe.estado IN ('en_cocina','listo')
            ORDER BY pe.created_at ASC
        ")->fetchAll();

        foreach ($pedidos as &$p) {
            $s = $db->prepare("
                SELECT dp.*, pl.nombre as pnom,
                       GROUP_CONCAT(dper.valor_elegido
                           ORDER BY dper.id SEPARATOR ', ') as perso
                FROM detalle_pedido dp
                JOIN platos pl ON pl.id = dp.plato_id
                LEFT JOIN detalle_personalizacion dper
                       ON dper.detalle_id = dp.id
                WHERE dp.pedido_id = ?
                GROUP BY dp.id
            ");
            $s->execute([$p['id']]);
            $p['items'] = $s->fetchAll();

            $mins       = round((time() - strtotime($p['created_at'])) / 60);
            $p['mins']  = $mins;
            $p['clase'] = $mins < 10 ? 'nuevo' : ($mins < 20 ? 'prep' : 'tarde');
        }
        unset($p);

        $titulo = 'Panel de Cocina';
        $this->view('cocinero/panel', compact('titulo','pedidos'));
    }

    public function marcar_item(): void {
        requerir_rol(ROL_COCINERO, ROL_ADMIN);
        if (!$this->es_ajax()) { $this->redirect('cocinero/panel'); return; }

        $id     = (int)($_POST['id']     ?? 0);
        $estado = $_POST['estado'] ?? '';

        if (!in_array($estado, ['en_preparacion','listo'])) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['ok'=>false,'error'=>'Estado inválido']);
            exit;
        }

        $db = Database::get();
        $db->prepare("UPDATE detalle_pedido SET estado_item=? WHERE id=?")
           ->execute([$estado, $id]);

        // Obtener pedido
        $s = $db->prepare("SELECT pedido_id FROM detalle_pedido WHERE id=?");
        $s->execute([$id]);
        $pid = (int)$s->fetchColumn();

        // Verificar si todos listos
        $s = $db->prepare("
            SELECT COUNT(*) FROM detalle_pedido
            WHERE pedido_id=?
            AND estado_item NOT IN ('listo','entregado')
        ");
        $s->execute([$pid]);
        $pendientes = (int)$s->fetchColumn();

        if ($pendientes === 0) {
            $db->prepare("UPDATE pedidos SET estado='listo' WHERE id=?")
               ->execute([$pid]);

            $s = $db->prepare("
                SELECT m.numero FROM pedidos pe
                JOIN mesas m ON m.id = pe.mesa_id
                WHERE pe.id=?
            ");
            $s->execute([$pid]);
            $mn = $s->fetchColumn();

            // Notificar al mesero (INSERT directo)
            $db->prepare("
                INSERT INTO notificaciones(tipo, mensaje, pedido_id, destinatario_rol)
                VALUES('plato_listo', ?, ?, ?)
            ")->execute(["✅ Pedido listo — Mesa {$mn}", $pid, ROL_MESERO]);
        }

        header('Content-Type: application/json');
        echo json_encode(['ok'=>true,'pendientes'=>$pendientes]);
        exit;
    }

    public function marcar_todo(): void {
        requerir_rol(ROL_COCINERO, ROL_ADMIN);
        if (!$this->es_ajax()) { $this->redirect('cocinero/panel'); return; }

        $pid = (int)($_POST['pedido_id'] ?? 0);
        $db  = Database::get();

        $db->prepare("
            UPDATE detalle_pedido SET estado_item='listo' WHERE pedido_id=?
        ")->execute([$pid]);

        $db->prepare("UPDATE pedidos SET estado='listo' WHERE id=?")
           ->execute([$pid]);

        $s = $db->prepare("
            SELECT m.numero FROM pedidos pe
            JOIN mesas m ON m.id = pe.mesa_id
            WHERE pe.id=?
        ");
        $s->execute([$pid]);
        $mn = $s->fetchColumn();

        // Notificar al mesero (INSERT directo)
        $db->prepare("
            INSERT INTO notificaciones(tipo, mensaje, pedido_id, destinatario_rol)
            VALUES('plato_listo', ?, ?, ?)
        ")->execute(["✅ Pedido listo — Mesa {$mn}", $pid, ROL_MESERO]);

        header('Content-Type: application/json');
        echo json_encode(['ok'=>true,'mesa'=>$mn]);
        exit;
    }

    public function historial(): void {
        requerir_rol(ROL_COCINERO, ROL_ADMIN);
        $db = Database::get();

        $pedidos = $db->query("
            SELECT pe.*, m.numero as mn
            FROM pedidos pe
            JOIN mesas m ON m.id = pe.mesa_id
            WHERE DATE(pe.created_at) = '".date('Y-m-d')."'
            AND pe.estado IN ('listo','entregado','cobrado')
            ORDER BY pe.updated_at DESC
        ")->fetchAll();

        $titulo = 'Historial de hoy';
        $this->view('cocinero/historial', compact('titulo','pedidos'));
    }
    public function entregar(): void {
    requerir_rol(ROL_COCINERO, ROL_ADMIN);
    if (!$this->es_ajax()) { $this->redirect('cocinero/panel'); return; }

    $pid = (int)($_POST['pedido_id'] ?? 0);
    $db  = Database::get();

    $db->prepare("UPDATE pedidos SET estado='entregado' WHERE id=?")
       ->execute([$pid]);
    $db->prepare("UPDATE detalle_pedido SET estado_item='entregado' WHERE pedido_id=?")
       ->execute([$pid]);

    header('Content-Type: application/json');
    echo json_encode(['ok'=>true]);
    exit;
}
}