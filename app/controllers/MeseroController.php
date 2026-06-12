<?php
class MeseroController extends Controller {

    public function index(): void { $this->mesas(); }

    public function mesas(): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);
        $db = Database::get();

        $mesas = $db->query("
            SELECT m.*,
              (SELECT COUNT(*) FROM pedidos
               WHERE mesa_id=m.id
               AND estado NOT IN ('cobrado','cancelado')) as pedidos_activos,
              (SELECT SUM(total) FROM pedidos
               WHERE mesa_id=m.id
               AND estado NOT IN ('cobrado','cancelado')) as total_acum,
              (SELECT created_at FROM pedidos
               WHERE mesa_id=m.id
               AND estado NOT IN ('cobrado','cancelado')
               ORDER BY created_at LIMIT 1) as desde
            FROM mesas m
            WHERE m.activa=1
            ORDER BY m.numero
        ")->fetchAll();

        $reservas_hoy = $db->query("
            SELECT * FROM reservas
            WHERE fecha='".date('Y-m-d')."'
            AND estado IN ('pendiente','confirmada')
            ORDER BY hora
        ")->fetchAll();

        $titulo = 'Mesas';
        $this->view('mesero/mesas', compact('titulo','mesas','reservas_hoy'));
    }

    public function pedidos(): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);
        $db  = Database::get();
        $uid = (int)($_SESSION['usuario_id'] ?? 0);

        $pedidos = $db->prepare("
            SELECT pe.*, m.numero as mn
            FROM pedidos pe
            JOIN mesas m ON m.id = pe.mesa_id
            WHERE pe.mesero_id = ?
            AND DATE(pe.created_at) = ?
            ORDER BY pe.created_at DESC
        ");
        $pedidos->execute([$uid, date('Y-m-d')]);
        $pedidos = $pedidos->fetchAll();

        $titulo = 'Mis Pedidos';
        $this->view('mesero/pedidos', compact('titulo','pedidos'));
    }

    public function reservas(): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);
        $db = Database::get();

        $reservas = $db->query("
            SELECT r.*, m.numero as mn
            FROM reservas r
            LEFT JOIN mesas m ON m.id = r.mesa_id
            WHERE r.fecha = '".date('Y-m-d')."'
            ORDER BY r.hora
        ")->fetchAll();

        $mesas = $db->query("SELECT * FROM mesas WHERE activa=1 ORDER BY numero")->fetchAll();
        $flash = get_flash();
        $titulo = 'Reservas del día';
        $this->view('mesero/reservas', compact('titulo','reservas','mesas','flash'));
    }

    public function reserva_guardar(): void {
        requerir_rol(ROL_MESERO, ROL_ADMIN);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('mesero/reservas'); return; }

        $db = Database::get();
        $id = (int)($_POST['id'] ?? 0);
        $datos = [
            'cliente_nombre' => sanitize($_POST['cliente_nombre'] ?? ''),
            'telefono'       => sanitize($_POST['telefono']       ?? ''),
            'fecha'          => $_POST['fecha']    ?? date('Y-m-d'),
            'hora'           => $_POST['hora']     ?? '12:00',
            'personas'       => (int)($_POST['personas'] ?? 2),
            'mesa_id'        => !empty($_POST['mesa_id']) ? (int)$_POST['mesa_id'] : null,
            'estado'         => $_POST['estado']   ?? 'pendiente',
            'observaciones'  => sanitize($_POST['observaciones'] ?? ''),
        ];

        if ($id > 0) {
            $sets = implode(',', array_map(fn($k) => "`{$k}`=?", array_keys($datos)));
            $vals = array_values($datos); $vals[] = $id;
            $db->prepare("UPDATE reservas SET {$sets} WHERE id=?")->execute($vals);
            flash('success', 'Reserva actualizada.');
        } else {
            $datos['creado_por'] = $_SESSION['usuario_id'] ?? null;
            $cols = implode(',', array_map(fn($k) => "`{$k}`", array_keys($datos)));
            $phs  = implode(',', array_fill(0, count($datos), '?'));
            $db->prepare("INSERT INTO reservas({$cols}) VALUES({$phs})")->execute(array_values($datos));
            flash('success', 'Reserva creada.');
        }
        $this->redirect('mesero/reservas');
    }

    public function notificaciones(): void {
    requerir_rol(ROL_MESERO, ROL_ADMIN);
    $db = Database::get();

    $notifs = $db->query("
        SELECT n.*, m.numero as mesa_num
        FROM notificaciones n
        LEFT JOIN pedidos pe ON pe.id = n.pedido_id
        LEFT JOIN mesas m ON m.id = pe.mesa_id
        WHERE n.destinatario_rol = 2
        ORDER BY n.created_at DESC LIMIT 50
    ")->fetchAll();

    $db->query("UPDATE notificaciones SET leido=1 WHERE destinatario_rol=2");

    $titulo = 'Notificaciones';
    $this->view('mesero/notificaciones', compact('titulo','notifs'));
}
    public function ver_pedido(): void {
    requerir_rol(ROL_MESERO, ROL_ADMIN);
    $mesa_id = (int)($_GET['mesa'] ?? 0);
    $db = Database::get();

    $s = $db->prepare("
        SELECT pe.*, m.numero as mn
        FROM pedidos pe
        JOIN mesas m ON m.id = pe.mesa_id
        WHERE pe.mesa_id=?
        AND pe.estado NOT IN ('cobrado','cancelado')
        LIMIT 1
    ");
    $s->execute([$mesa_id]);
    $pedido = $s->fetch();

    if (!$pedido) {
        flash('error','No hay pedido activo en esta mesa.');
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
}