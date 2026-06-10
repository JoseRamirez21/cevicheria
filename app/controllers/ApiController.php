<?php
class ApiController extends Controller {

    private function responder(array $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ── Último ID leído (para arrancar polling sin notifs viejas) ──
    public function notif_ultimo(): void {
        if (!esta_logueado()) {
            $this->responder(['ok'=>false,'error'=>'No autorizado'], 401);
        }

        $rol_id = (int)($_SESSION['usuario']['rol_id'] ?? 0);
        $db     = Database::get();

        // El último ID que existe para este rol (leído o no)
        // Así al cargar la página no se muestran notifs anteriores
        $s = $db->prepare("
            SELECT COALESCE(MAX(id), 0)
            FROM notificaciones
            WHERE destinatario_rol = ?
        ");
        $s->execute([$rol_id]);
        $ultimo_id = (int)$s->fetchColumn();

        $this->responder(['ok' => true, 'ultimo_id' => $ultimo_id]);
    }

    // ── Polling de notificaciones (cada 5s) ────────────────────
    public function notificaciones(): void {
        if (!esta_logueado()) {
            $this->responder(['ok'=>false,'error'=>'No autorizado'], 401);
        }

        $desde  = (int)($_GET['desde'] ?? 0);
        $rol_id = (int)($_SESSION['usuario']['rol_id'] ?? 0);
        $db     = Database::get();

        // Solo trae notifs nuevas no leídas con id > $desde
        $s = $db->prepare("
            SELECT * FROM notificaciones
            WHERE destinatario_rol = ?
            AND leido = 0
            AND id > ?
            ORDER BY id ASC
            LIMIT 10
        ");
        $s->execute([$rol_id, $desde]);
        $nuevas = $s->fetchAll();

        // Total no leídas (para el badge)
        $s = $db->prepare("
            SELECT COUNT(*) FROM notificaciones
            WHERE destinatario_rol = ?
            AND leido = 0
        ");
        $s->execute([$rol_id]);
        $total = (int)$s->fetchColumn();

        $this->responder([
            'ok'     => true,
            'nuevas' => $nuevas,
            'total'  => $total,
        ]);
    }

    // ── Marcar notificaciones leídas ───────────────────────────
    public function leer_notifs(): void {
        if (!esta_logueado()) {
            $this->responder(['ok'=>false,'error'=>'No autorizado'], 401);
        }

        $rol_id = (int)($_SESSION['usuario']['rol_id'] ?? 0);
        $id     = (int)($_POST['id'] ?? 0);
        $db     = Database::get();

        if ($id > 0) {
            $db->prepare("UPDATE notificaciones SET leido=1 WHERE id=?")
               ->execute([$id]);
        } else {
            $db->prepare("UPDATE notificaciones SET leido=1 WHERE destinatario_rol=?")
               ->execute([$rol_id]);
        }

        $this->responder(['ok' => true]);
    }

    // ── Estado de mesas ────────────────────────────────────────
    public function estado_mesas(): void {
        if (!esta_logueado()) {
            $this->responder(['ok'=>false,'error'=>'No autorizado'], 401);
        }

        $mesas = Database::get()->query("
            SELECT id, numero, estado
            FROM mesas WHERE activa=1 ORDER BY numero
        ")->fetchAll();

        $this->responder(['ok' => true, 'mesas' => $mesas]);
    }

    // ── Estado de pedido por mesa (para modal mesero) ──────────
    public function estado_pedido(): void {
        if (!esta_logueado()) {
            $this->responder(['ok'=>false,'error'=>'No autorizado'], 401);
        }

        $mesa_id = (int)($_GET['mesa'] ?? 0);
        $db      = Database::get();

        $s = $db->prepare("
            SELECT COUNT(*) FROM detalle_pedido dp
            JOIN pedidos pe ON pe.id = dp.pedido_id
            WHERE pe.mesa_id = ?
            AND pe.estado NOT IN ('cobrado','cancelado')
            AND dp.estado_item = 'listo'
        ");
        $s->execute([$mesa_id]);
        $hay_listo = (int)$s->fetchColumn() > 0;

        // Obtener pedido_id activo
        $s = $db->prepare("
            SELECT id FROM pedidos
            WHERE mesa_id = ?
            AND estado NOT IN ('cobrado','cancelado')
            LIMIT 1
        ");
        $s->execute([$mesa_id]);
        $pedido_id = (int)$s->fetchColumn();

        $this->responder([
            'ok'        => true,
            'hay_listo' => $hay_listo,
            'pedido_id' => $pedido_id,
        ]);
    }

    // ── Pedidos en cocina (badge cocinero) ─────────────────────
    public function pedidos_cocina(): void {
        if (!esta_logueado()) {
            $this->responder(['ok'=>false,'error'=>'No autorizado'], 401);
        }

        $count = (int)Database::get()->query("
            SELECT COUNT(*) FROM pedidos WHERE estado='en_cocina'
        ")->fetchColumn();

        $this->responder(['ok' => true, 'count' => $count]);
    }
}