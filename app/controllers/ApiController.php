<?php
class ApiController extends Controller {

    // Respuestas JSON internas para no depender de functions.php
    private function ok(array $data = []): void {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function err(string $msg, int $code = 400): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ── Polling notificaciones (cada 5s) ──────────────────────
    public function notificaciones(): void {
        if (!esta_logueado()) {
            $this->err('No autorizado', 401);
        }

        $desde  = (int)($_GET['desde'] ?? 0);
        $rol_id = (int)($_SESSION['usuario']['rol_id'] ?? 0);
        $db     = Database::get();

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

        $s = $db->prepare("
            SELECT COUNT(*) FROM notificaciones
            WHERE destinatario_rol = ?
            AND leido = 0
        ");
        $s->execute([$rol_id]);
        $total = (int)$s->fetchColumn();

        $this->ok([
            'nuevas' => $nuevas,
            'total'  => $total,
        ]);
    }

    // ── Estado de mesas ───────────────────────────────────────
    public function estado_mesas(): void {
        if (!esta_logueado()) {
            $this->err('No autorizado', 401);
        }

        $mesas = Database::get()->query("
            SELECT id, numero, estado
            FROM mesas WHERE activa=1 ORDER BY numero
        ")->fetchAll();

        $this->ok(['mesas' => $mesas]);
    }

    // ── Pedidos en cocina ─────────────────────────────────────
    public function pedidos_cocina(): void {
        if (!esta_logueado()) {
            $this->err('No autorizado', 401);
        }

        $count = (int)Database::get()->query("
            SELECT COUNT(*) FROM pedidos WHERE estado='en_cocina'
        ")->fetchColumn();

        $this->ok(['count' => $count]);
    }

    // ── Marcar notificaciones leídas ──────────────────────────
    public function leer_notifs(): void {
        if (!esta_logueado()) {
            $this->err('No autorizado', 401);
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

        $this->ok();
    }
}