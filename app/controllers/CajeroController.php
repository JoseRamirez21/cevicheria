<?php
class CajeroController extends Controller {

    public function index(): void { $this->cobros(); }

    public function cobros(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        $db = Database::get();

        $mesas = $db->query("
            SELECT m.*,
              (SELECT SUM(total) FROM pedidos
               WHERE mesa_id=m.id
               AND estado NOT IN ('cobrado','cancelado')) as total_acum,
              (SELECT COUNT(*) FROM pedidos
               WHERE mesa_id=m.id
               AND estado NOT IN ('cobrado','cancelado')) as num_pedidos,
              (SELECT created_at FROM pedidos
               WHERE mesa_id=m.id
               AND estado NOT IN ('cobrado','cancelado')
               ORDER BY created_at LIMIT 1) as desde
            FROM mesas m
            WHERE m.estado IN ('ocupada','por_cobrar','listo')
            ORDER BY m.numero
        ")->fetchAll();

        $qr_yape = get_config('qr_yape');
        $qr_plin = get_config('qr_plin');
        $titulo  = 'Cobros';
        $this->view('cajero/cobros', compact('titulo','mesas','qr_yape','qr_plin'));
    }

    public function ver_cuenta(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        $mesa_id = (int)($_GET['mesa'] ?? 0);
        $db = Database::get();

        $s = $db->prepare("SELECT * FROM mesas WHERE id=?");
        $s->execute([$mesa_id]);
        $mesa = $s->fetch();

        if (!$mesa) { $this->redirect('cajero/cobros'); return; }

        $pedidos = $db->prepare("
            SELECT pe.*, u.nombre as mesero
            FROM pedidos pe
            JOIN usuarios u ON u.id = pe.mesero_id
            WHERE pe.mesa_id=?
            AND pe.estado NOT IN ('cobrado','cancelado')
            ORDER BY pe.created_at
        ");
        $pedidos->execute([$mesa_id]);
        $pedidos = $pedidos->fetchAll();

        $items = [];
        foreach ($pedidos as $ped) {
            $s = $db->prepare("
                SELECT dp.*, pl.nombre as pnom,
                       GROUP_CONCAT(dper.valor_elegido SEPARATOR ', ') as perso
                FROM detalle_pedido dp
                JOIN platos pl ON pl.id = dp.plato_id
                LEFT JOIN detalle_personalizacion dper
                       ON dper.detalle_id = dp.id
                WHERE dp.pedido_id = ?
                GROUP BY dp.id
            ");
            $s->execute([$ped['id']]);
            foreach ($s->fetchAll() as $it) {
                $items[] = $it;
            }
        }

        $total   = array_sum(array_column($pedidos, 'total'));
        $qr_yape = get_config('qr_yape');
        $qr_plin = get_config('qr_plin');
        $titulo  = 'Cuenta — Mesa ' . $mesa['numero'];
        $this->view('cajero/ver_cuenta', compact(
            'titulo','mesa','pedidos','items','total','qr_yape','qr_plin'
        ));
    }

    public function cobrar(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('cajero/cobros'); return;
        }

        $mesa_id        = (int)($_POST['mesa_id']        ?? 0);
        $metodo         = $_POST['metodo_pago']           ?? 'efectivo';
        $monto_recibido = (float)($_POST['monto_recibido']?? 0);
        $db = Database::get();

        // Obtener pedidos activos
        $s = $db->prepare("
            SELECT * FROM pedidos
            WHERE mesa_id=? AND estado NOT IN ('cobrado','cancelado')
        ");
        $s->execute([$mesa_id]);
        $pedidos = $s->fetchAll();

        if (empty($pedidos)) {
            flash('error','No hay pedidos activos en esta mesa.');
            $this->redirect('cajero/cobros'); return;
        }

        $total = array_sum(array_column($pedidos, 'total'));

        // Número de boleta
        $ultimo = (int)get_config('ultimo_numero_boleta', '0');
        $nuevo  = $ultimo + 1;
        set_config('ultimo_numero_boleta', (string)$nuevo);
        $serie  = get_config('serie_boleta', 'B001');

        $vuelto = ($metodo === 'efectivo' && $monto_recibido > 0)
            ? max(0, $monto_recibido - $total)
            : null;

        // Crear boleta
        $db->prepare("
            INSERT INTO boletas
            (pedido_id,cajero_id,serie,numero,subtotal,igv,total,
             metodo_pago,monto_recibido,vuelto)
            VALUES(?,?,?,?,?,0,?,?,?,?)
        ")->execute([
            $pedidos[0]['id'],
            $_SESSION['usuario_id'],
            $serie, $nuevo,
            $total, $total,
            $metodo,
            $monto_recibido > 0 ? $monto_recibido : null,
            $vuelto,
        ]);
        $boleta_id = (int)$db->lastInsertId();

        // Detalle boleta
        foreach ($pedidos as $ped) {
            $s = $db->prepare("
                SELECT dp.*, pl.nombre
                FROM detalle_pedido dp
                JOIN platos pl ON pl.id = dp.plato_id
                WHERE dp.pedido_id = ?
            ");
            $s->execute([$ped['id']]);
            foreach ($s->fetchAll() as $it) {
                $db->prepare("
                    INSERT INTO boleta_detalle
                    (boleta_id,descripcion,cantidad,precio_unit,subtotal)
                    VALUES(?,?,?,?,?)
                ")->execute([
                    $boleta_id,
                    $it['nombre'],
                    $it['cantidad'],
                    $it['precio_unit'],
                    $it['subtotal'],
                ]);
            }
        }

        // Marcar pedidos como cobrados
        foreach ($pedidos as $p) {
            $db->prepare("UPDATE pedidos SET estado='cobrado' WHERE id=?")
               ->execute([$p['id']]);
            // Incrementar veces_pedido
            $db->prepare("
                UPDATE platos pl
                JOIN detalle_pedido dp ON dp.plato_id = pl.id
                SET pl.veces_pedido = pl.veces_pedido + dp.cantidad
                WHERE dp.pedido_id = ?
            ")->execute([$p['id']]);
        }

        // Liberar mesa
        $db->prepare("UPDATE mesas SET estado='libre' WHERE id=?")
           ->execute([$mesa_id]);

        notificar('mesa_cobrar',
            "💰 Mesa {$mesa_id} cobrada — {$serie}-".str_pad($nuevo,5,'0',STR_PAD_LEFT),
            ROL_ADMIN);

        bitacora('cobro','boletas',$boleta_id,"Mesa {$mesa_id} S/.{$total}");

        $this->redirect('cajero/boleta?id=' . $boleta_id);
    }

    public function boleta(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        $id = (int)($_GET['id'] ?? 0);
        $db = Database::get();

        $s = $db->prepare("
            SELECT b.*, u.nombre as cajero, m.numero as mn
            FROM boletas b
            JOIN usuarios u ON u.id = b.cajero_id
            JOIN pedidos pe ON pe.id = b.pedido_id
            JOIN mesas m ON m.id = pe.mesa_id
            WHERE b.id = ?
        ");
        $s->execute([$id]);
        $boleta = $s->fetch();

        if (!$boleta) { $this->redirect('cajero/cobros'); return; }

        $s = $db->prepare("SELECT * FROM boleta_detalle WHERE boleta_id=?");
        $s->execute([$id]);
        $detalles = $s->fetchAll();

        $cfg = [
            'nombre'   => get_config('nombre_negocio','Cevichería Huanta'),
            'ruc'      => get_config('ruc'),
            'direccion'=> get_config('direccion'),
            'telefono' => get_config('telefono'),
        ];

        $titulo = 'Boleta ' . $boleta['serie'] . '-' . str_pad($boleta['numero'],5,'0',STR_PAD_LEFT);
        $this->view('cajero/boleta', compact('titulo','boleta','detalles','cfg'));
    }

    public function boletas(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        $db = Database::get();

        $boletas = $db->query("
            SELECT b.*, u.nombre as cajero, m.numero as mn
            FROM boletas b
            JOIN usuarios u ON u.id = b.cajero_id
            JOIN pedidos pe ON pe.id = b.pedido_id
            JOIN mesas m ON m.id = pe.mesa_id
            ORDER BY b.created_at DESC LIMIT 60
        ")->fetchAll();

        $titulo = 'Boletas';
        $this->view('cajero/boletas', compact('titulo','boletas'));
    }

    public function reservas(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        $db = Database::get();

        $reservas = $db->query("
            SELECT r.*, m.numero as mn
            FROM reservas r
            LEFT JOIN mesas m ON m.id = r.mesa_id
            WHERE r.fecha = '".date('Y-m-d')."'
            ORDER BY r.hora
        ")->fetchAll();

        $titulo = 'Reservas del día';
        $this->view('cajero/reservas', compact('titulo','reservas'));
    }

    public function cierre(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        $db  = Database::get();
        $hoy = date('Y-m-d');

        $s = $db->prepare("
            SELECT metodo_pago, SUM(total) as total, COUNT(*) as cnt
            FROM boletas WHERE DATE(created_at)=?
            GROUP BY metodo_pago
        ");
        $s->execute([$hoy]);
        $por_metodo = $s->fetchAll();

        $totales = ['efectivo'=>0,'yape'=>0,'plin'=>0,'tarjeta'=>0];
        $boletas_count = 0;
        foreach ($por_metodo as $m) {
            $totales[$m['metodo_pago']] = (float)$m['total'];
            $boletas_count += $m['cnt'];
        }
        $total_gral = array_sum($totales);

        $mesas_atendidas = (int)$db->query("
            SELECT COUNT(DISTINCT mesa_id) FROM pedidos
            WHERE DATE(created_at)='$hoy' AND estado='cobrado'
        ")->fetchColumn();

        $s = $db->prepare("
            SELECT pl.nombre, SUM(dp.cantidad) as tot
            FROM detalle_pedido dp
            JOIN platos pl ON pl.id = dp.plato_id
            JOIN pedidos pe ON pe.id = dp.pedido_id
            WHERE DATE(pe.created_at)=?
            GROUP BY dp.plato_id
            ORDER BY tot DESC LIMIT 1
        ");
        $s->execute([$hoy]);
        $plato_top = $s->fetch();

        $ya_cerrada = $db->query("
            SELECT id FROM caja_diaria
            WHERE fecha='$hoy' AND estado='cerrada' LIMIT 1
        ")->fetch();

        $titulo = 'Cierre de Caja';
        $this->view('cajero/cierre', compact(
            'titulo','totales','total_gral','boletas_count',
            'mesas_atendidas','plato_top','ya_cerrada','hoy'
        ));
    }

    public function cierre_guardar(): void {
        requerir_rol(ROL_CAJERO, ROL_ADMIN);
        $hoy = date('Y-m-d');
        $db  = Database::get();

        $s = $db->prepare("
            SELECT metodo_pago, SUM(total) as total, COUNT(*) as cnt
            FROM boletas WHERE DATE(created_at)=?
            GROUP BY metodo_pago
        ");
        $s->execute([$hoy]);
        $pm = $s->fetchAll();

        $t  = ['efectivo'=>0,'yape'=>0,'plin'=>0,'tarjeta'=>0];
        $bc = 0;
        foreach ($pm as $m) { $t[$m['metodo_pago']] = (float)$m['total']; $bc += $m['cnt']; }

        $ma = (int)$db->query("
            SELECT COUNT(DISTINCT mesa_id) FROM pedidos
            WHERE DATE(created_at)='$hoy' AND estado='cobrado'
        ")->fetchColumn();

        $s = $db->prepare("
            SELECT pl.nombre FROM detalle_pedido dp
            JOIN platos pl ON pl.id=dp.plato_id
            JOIN pedidos pe ON pe.id=dp.pedido_id
            WHERE DATE(pe.created_at)=?
            GROUP BY dp.plato_id ORDER BY SUM(dp.cantidad) DESC LIMIT 1
        ");
        $s->execute([$hoy]);
        $pt = $s->fetchColumn();

        $obs = sanitize($_POST['observaciones'] ?? '');

        $db->prepare("
            INSERT INTO caja_diaria
            (cajero_id,fecha,total_efectivo,total_yape,total_plin,
             total_tarjeta,total_general,mesas_atendidas,
             boletas_emitidas,plato_top,estado,observaciones)
            VALUES(?,?,?,?,?,?,?,?,?,?,'cerrada',?)
            ON DUPLICATE KEY UPDATE
            estado='cerrada', observaciones=VALUES(observaciones),
            total_efectivo=VALUES(total_efectivo),
            total_yape=VALUES(total_yape),
            total_plin=VALUES(total_plin),
            total_tarjeta=VALUES(total_tarjeta),
            total_general=VALUES(total_general)
        ")->execute([
            $_SESSION['usuario_id'], $hoy,
            $t['efectivo'], $t['yape'], $t['plin'], $t['tarjeta'],
            array_sum($t), $ma, $bc, $pt ?: null, $obs,
        ]);

        bitacora('cierre_caja','caja_diaria',0,"Cierre $hoy total:".array_sum($t));
        flash('success','Caja cerrada correctamente.');
        $this->redirect('cajero/cierre');
    }
}