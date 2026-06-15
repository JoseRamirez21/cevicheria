<?php
class AdminController extends Controller {

    public function index(): void { $this->dashboard(); }

    // ── DASHBOARD ─────────────────────────────────────────────
    public function dashboard(): void {
        requerir_rol(ROL_ADMIN);
        $db  = Database::get();
        $hoy = date('Y-m-d');

        $s = $db->prepare("SELECT COALESCE(SUM(total),0) FROM boletas WHERE DATE(created_at)=?");
        $s->execute([$hoy]); $ventas_hoy = (float)$s->fetchColumn();

        $pedidos_activos = (int)$db->query("SELECT COUNT(*) FROM pedidos WHERE estado NOT IN ('cobrado','cancelado')")->fetchColumn();
        $mesas_ocupadas  = (int)$db->query("SELECT COUNT(*) FROM mesas WHERE estado='ocupada'")->fetchColumn();
        $mesas_total     = (int)$db->query("SELECT COUNT(*) FROM mesas WHERE activa=1")->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM boletas WHERE DATE(created_at)=?");
        $s->execute([$hoy]); $boletas_hoy = (int)$s->fetchColumn();

        $s = $db->prepare("SELECT p.nombre, SUM(dp.cantidad) as total FROM detalle_pedido dp JOIN platos p ON p.id=dp.plato_id JOIN pedidos pe ON pe.id=dp.pedido_id WHERE DATE(pe.created_at)=? GROUP BY dp.plato_id ORDER BY total DESC LIMIT 1");
        $s->execute([$hoy]); $plato_top = $s->fetch();

        $s = $db->prepare("SELECT HOUR(created_at) as hora, SUM(total) as total FROM boletas WHERE DATE(created_at)=? GROUP BY HOUR(created_at) ORDER BY hora");
        $s->execute([$hoy]); $ventas_hora = $s->fetchAll();

        $s = $db->prepare("SELECT metodo_pago, SUM(total) as total FROM boletas WHERE DATE(created_at)=? GROUP BY metodo_pago");
        $s->execute([$hoy]); $ventas_metodo = $s->fetchAll();

        $s = $db->prepare("SELECT meta FROM metas_dia WHERE fecha=?");
        $s->execute([$hoy]); $meta = (float)($s->fetchColumn() ?: 0);

        $recientes = $db->query("
            SELECT pe.*, m.numero as mn, u.nombre as mesero
            FROM pedidos pe
            JOIN mesas m ON m.id = pe.mesa_id
            JOIN usuarios u ON u.id = pe.mesero_id
            WHERE pe.estado NOT IN ('cobrado','cancelado')
            ORDER BY pe.created_at DESC LIMIT 8
        ")->fetchAll();

        $titulo = 'Dashboard';
        $this->view('admin/dashboard', compact(
            'titulo','ventas_hoy','pedidos_activos','mesas_ocupadas',
            'mesas_total','boletas_hoy','plato_top','ventas_hora',
            'ventas_metodo','meta','recientes'
        ));
    }

    // ── USUARIOS ─────────────────────────────────────────────
    public function usuarios(): void {
        requerir_rol(ROL_ADMIN);
        require_once APP_PATH . '/models/UsuarioModel.php';
        $usuarios = (new UsuarioModel())->todos_con_rol();
        $roles    = Database::get()->query("SELECT * FROM roles ORDER BY id")->fetchAll();
        $flash    = get_flash();
        $titulo   = 'Usuarios';
        $this->view('admin/usuarios', compact('titulo','usuarios','roles','flash'));
    }

    public function usuario_guardar(): void {
        requerir_rol(ROL_ADMIN);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('admin/usuarios'); return; }
        require_once APP_PATH . '/models/UsuarioModel.php';
        $m      = new UsuarioModel();
        $id     = (int)($_POST['id']     ?? 0);
        $nombre = sanitize($_POST['nombre'] ?? '');
        $email  = sanitize($_POST['email']  ?? '');
        $rol_id = (int)($_POST['rol_id']    ?? 2);
        if ($id > 0) {
            $datos = ['nombre'=>$nombre,'email'=>$email,'rol_id'=>$rol_id];
            if (!empty($_POST['password']))
                $datos['password'] = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $m->actualizar($id, $datos);
            flash('success','Usuario actualizado.');
        } else {
            if (empty($_POST['password'])) {
                flash('error','La contraseña es requerida.');
                $this->redirect('admin/usuarios'); return;
            }
            $m->crear($nombre, $email, $_POST['password'], $rol_id);
            flash('success','Usuario creado.');
        }
        bitacora('guardar_usuario','usuarios',$id);
        $this->redirect('admin/usuarios');
    }

    public function usuario_toggle(): void {
        requerir_rol(ROL_ADMIN);
        $id = (int)($_GET['id'] ?? 0);
        if ($id === ($_SESSION['usuario_id'] ?? 0)) {
            flash('error','No puedes desactivarte a ti mismo.');
            $this->redirect('admin/usuarios'); return;
        }
        require_once APP_PATH . '/models/UsuarioModel.php';
        (new UsuarioModel())->toggle_activo($id);
        flash('success','Estado actualizado.');
        $this->redirect('admin/usuarios');
    }

    // ── CARTA ─────────────────────────────────────────────────
    public function carta(): void {
        requerir_rol(ROL_ADMIN);
        $db         = Database::get();
        $platos     = $db->query("SELECT p.*, c.nombre as cat_nombre FROM platos p JOIN categorias c ON c.id=p.categoria_id ORDER BY c.orden, p.nombre")->fetchAll();
        $categorias = $db->query("SELECT * FROM categorias ORDER BY orden")->fetchAll();
        $flash      = get_flash();
        $titulo     = 'Carta';
        $this->view('admin/carta', compact('titulo','platos','categorias','flash'));
    }

    public function plato_guardar(): void {
        requerir_rol(ROL_ADMIN);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('admin/carta'); return; }

        $db   = Database::get();
        $id   = (int)($_POST['id'] ?? 0);
        $datos = [
            'nombre'       => sanitize($_POST['nombre']      ?? ''),
            'descripcion'  => sanitize($_POST['descripcion'] ?? ''),
            'categoria_id' => (int)($_POST['categoria_id']   ?? 1),
            'precio_base'  => (float)($_POST['precio_base']  ?? 0),
            'activo'       => (int)isset($_POST['activo']),
            'es_especial'  => (int)isset($_POST['es_especial']),
        ];

        // ── Subir foto ─────────────────────────────────────────
        if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $ext       = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png','webp'];
            if (in_array($ext, $permitidos) && $_FILES['foto']['size'] <= 2 * 1024 * 1024) {
                $destino = ROOT_PATH . '/public/img/platos/';
                if (!is_dir($destino)) mkdir($destino, 0755, true);
                $nombre_archivo = uniqid('plato_', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino . $nombre_archivo)) {
                    $datos['foto'] = 'img/platos/' . $nombre_archivo;
                }
            }
        }

        if ($id > 0) {
            $sets = implode(',', array_map(fn($k) => "`{$k}`=?", array_keys($datos)));
            $vals = array_values($datos);
            $vals[] = $id;
            $db->prepare("UPDATE platos SET {$sets} WHERE id=?")->execute($vals);
            flash('success','Plato actualizado.');
        } else {
            $cols = implode(',', array_map(fn($k) => "`{$k}`", array_keys($datos)));
            $phs  = implode(',', array_fill(0, count($datos), '?'));
            $db->prepare("INSERT INTO platos({$cols}) VALUES({$phs})")->execute(array_values($datos));
            flash('success','Plato creado.');
        }

        bitacora('guardar_plato','platos',$id);
        $this->redirect('admin/carta');
    }

    public function plato_toggle(): void {
        requerir_rol(ROL_ADMIN);
        $id = (int)($_GET['id'] ?? 0);
        Database::get()->prepare("UPDATE platos SET activo=NOT activo WHERE id=?")->execute([$id]);
        flash('success','Estado del plato actualizado.');
        $this->redirect('admin/carta');
    }

    public function categoria_guardar(): void {
        requerir_rol(ROL_ADMIN);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('admin/carta'); return; }
        $db     = Database::get();
        $id     = (int)($_POST['id']     ?? 0);
        $nombre = sanitize($_POST['nombre'] ?? '');
        $orden  = (int)($_POST['orden']  ?? 0);
        if ($id > 0)
            $db->prepare("UPDATE categorias SET nombre=?,orden=? WHERE id=?")->execute([$nombre,$orden,$id]);
        else
            $db->prepare("INSERT INTO categorias(nombre,orden) VALUES(?,?)")->execute([$nombre,$orden]);
        flash('success','Categoría guardada.');
        $this->redirect('admin/carta');
    }

    // ── MESAS ─────────────────────────────────────────────────
    public function mesas(): void {
        requerir_rol(ROL_ADMIN);
        $mesas  = Database::get()->query("SELECT * FROM mesas ORDER BY numero")->fetchAll();
        $flash  = get_flash();
        $titulo = 'Mesas';
        $this->view('admin/mesas', compact('titulo','mesas','flash'));
    }

    public function mesa_guardar(): void {
        requerir_rol(ROL_ADMIN);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('admin/mesas'); return; }
        $db     = Database::get();
        $id     = (int)($_POST['id']       ?? 0);
        $numero = (int)($_POST['numero']   ?? 0);
        $cap    = (int)($_POST['capacidad']?? 4);
        if ($id > 0) {
            $db->prepare("UPDATE mesas SET numero=?,capacidad=? WHERE id=?")->execute([$numero,$cap,$id]);
            flash('success','Mesa actualizada.');
        } else {
            $db->prepare("INSERT INTO mesas(numero,capacidad) VALUES(?,?)")->execute([$numero,$cap]);
            flash('success','Mesa creada.');
        }
        $this->redirect('admin/mesas');
    }

    public function mesa_toggle(): void {
        requerir_rol(ROL_ADMIN);
        $id = (int)($_GET['id'] ?? 0);
        Database::get()->prepare("UPDATE mesas SET activa=NOT activa WHERE id=?")->execute([$id]);
        flash('success','Estado de mesa actualizado.');
        $this->redirect('admin/mesas');
    }
    // ── CAJA (vista admin) ──────────────────────────────────────
public function caja(): void {
    requerir_rol(ROL_ADMIN);
    $db = Database::get();

    $cierres = $db->query("
        SELECT cd.*, u.nombre as cajero
        FROM caja_diaria cd
        JOIN usuarios u ON u.id = cd.cajero_id
        ORDER BY cd.fecha DESC LIMIT 30
    ")->fetchAll();

    $titulo = 'Caja';
    $this->view('admin/caja', compact('titulo','cierres'));
}

public function caja_detalle(): void {
    requerir_rol(ROL_ADMIN);
    $id = (int)($_GET['id'] ?? 0);
    $db = Database::get();

    $s = $db->prepare("
        SELECT cd.*, u.nombre as cajero
        FROM caja_diaria cd
        JOIN usuarios u ON u.id = cd.cajero_id
        WHERE cd.id=?
    ");
    $s->execute([$id]);
    $cierre = $s->fetch();

    if (!$cierre) { $this->redirect('admin/caja'); return; }

    $s = $db->prepare("
        SELECT b.*, u.nombre as cajero, m.numero as mn
        FROM boletas b
        JOIN usuarios u ON u.id = b.cajero_id
        JOIN pedidos pe ON pe.id = b.pedido_id
        JOIN mesas m ON m.id = pe.mesa_id
        WHERE DATE(b.created_at) = ?
        ORDER BY b.created_at
    ");
    $s->execute([$cierre['fecha']]);
    $boletas = $s->fetchAll();

    $titulo = 'Detalle Cierre — ' . date('d/m/Y', strtotime($cierre['fecha']));
    $this->view('admin/caja_detalle', compact('titulo','cierre','boletas'));
}
// ── CONFIGURACIÓN ────────────────────────────────────────────
public function config(): void {
    requerir_rol(ROL_ADMIN);

    $campos = [
        'nombre_negocio','ruc','direccion','telefono',
        'serie_boleta','meta_dia','minutos_alerta_mesa',
        'minutos_reposo','pin_kiosco',
        'logo','qr_yape','qr_plin',
    ];

    $cfg = [];
    foreach ($campos as $c) {
        $cfg[$c] = get_config($c);
    }

    $flash  = get_flash();
    $titulo = 'Configuración';
    $this->view('admin/config', compact('titulo','cfg','flash'));
}

public function config_guardar(): void {
    requerir_rol(ROL_ADMIN);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('admin/config'); return;
    }

    // Campos de texto
    $textos = [
        'nombre_negocio','ruc','direccion','telefono',
        'serie_boleta','minutos_alerta_mesa',
        'minutos_reposo','pin_kiosco',
    ];
    foreach ($textos as $campo) {
        if (isset($_POST[$campo])) {
            set_config($campo, sanitize($_POST[$campo]));
        }
    }

    // Meta del día (se guarda en metas_dia para hoy)
    if (isset($_POST['meta_dia'])) {
        $meta = (float)$_POST['meta_dia'];
        Database::get()->prepare("
            INSERT INTO metas_dia(fecha, meta)
            VALUES(CURDATE(), ?)
            ON DUPLICATE KEY UPDATE meta = VALUES(meta)
        ")->execute([$meta]);
        set_config('meta_dia', (string)$meta);
    }

    // Subir logo
    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ruta = $this->subir_archivo($_FILES['logo'], 'logos');
        if ($ruta) set_config('logo', $ruta);
    }

    // Subir QR Yape
    if (!empty($_FILES['qr_yape']['name']) && $_FILES['qr_yape']['error'] === UPLOAD_ERR_OK) {
        $ruta = $this->subir_archivo($_FILES['qr_yape'], 'qr');
        if ($ruta) set_config('qr_yape', $ruta);
    }

    // Subir QR Plin
    if (!empty($_FILES['qr_plin']['name']) && $_FILES['qr_plin']['error'] === UPLOAD_ERR_OK) {
        $ruta = $this->subir_archivo($_FILES['qr_plin'], 'qr');
        if ($ruta) set_config('qr_plin', $ruta);
    }

    bitacora('actualizar_config','configuracion',0);
    flash('success','Configuración guardada correctamente.');
    $this->redirect('admin/config');
}

// Helper interno para subir imágenes de configuración
private function subir_archivo(array $file, string $carpeta): ?string {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $permitidos = ['jpg','jpeg','png','webp'];

    if (!in_array($ext, $permitidos) || $file['size'] > 2 * 1024 * 1024) {
        return null;
    }

    $destino = ROOT_PATH . '/public/img/' . $carpeta . '/';
    if (!is_dir($destino)) mkdir($destino, 0755, true);

    $nombre = uniqid($carpeta . '_', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $destino . $nombre)) {
        return 'img/' . $carpeta . '/' . $nombre;
    }
    return null;
}
// ── BOLETAS (vista admin) ───────────────────────────────────
public function boletas(): void {
    requerir_rol(ROL_ADMIN);
    $db = Database::get();

    $desde         = isset($_GET['desde']) && $_GET['desde'] !== '' ? $_GET['desde'] : date('Y-m-01');
    $hasta         = isset($_GET['hasta']) && $_GET['hasta'] !== '' ? $_GET['hasta'] : date('Y-m-d');

    $s = $db->prepare("
        SELECT b.*, u.nombre as cajero, m.numero as mn
        FROM boletas b
        JOIN usuarios u ON u.id = b.cajero_id
        JOIN pedidos pe ON pe.id = b.pedido_id
        JOIN mesas m ON m.id = pe.mesa_id
        WHERE DATE(b.created_at) BETWEEN ? AND ?
        ORDER BY b.created_at DESC
    ");
    $s->execute([$desde, $hasta]);
    $boletas = $s->fetchAll();

    $total_periodo = 0;
    foreach ($boletas as $b) {
        $total_periodo += (float)$b['total'];
    }

    $flash  = get_flash();
    $titulo = 'Boletas';
    $this->view('admin/boletas', compact(
        'titulo','boletas','desde','hasta','total_periodo','flash'
    ));
}
// ── RESERVAS (vista admin) ───────────────────────────────────
public function reservas(): void {
    requerir_rol(ROL_ADMIN);
    $db = Database::get();

    $fecha = $_GET['fecha'] ?? date('Y-m-d');

    $s = $db->prepare("
        SELECT r.*, m.numero as mn, u.nombre as creado_por_nombre
        FROM reservas r
        LEFT JOIN mesas m ON m.id = r.mesa_id
        LEFT JOIN usuarios u ON u.id = r.creado_por
        WHERE r.fecha = ?
        ORDER BY r.hora
    ");
    $s->execute([$fecha]);
    $reservas = $s->fetchAll();

    $mesas = $db->query("SELECT * FROM mesas WHERE activa=1 ORDER BY numero")->fetchAll();

    $flash  = get_flash();
    $titulo = 'Reservas';
    $this->view('admin/reservas', compact('titulo','reservas','mesas','fecha','flash'));
}

public function reserva_guardar(): void {
    requerir_rol(ROL_ADMIN);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('admin/reservas'); return;
    }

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
        $vals = array_values($datos);
        $vals[] = $id;
        $db->prepare("UPDATE reservas SET {$sets} WHERE id=?")->execute($vals);
        flash('success', 'Reserva actualizada.');
    } else {
        $datos['creado_por'] = $_SESSION['usuario_id'] ?? null;
        $cols = implode(',', array_map(fn($k) => "`{$k}`", array_keys($datos)));
        $phs  = implode(',', array_fill(0, count($datos), '?'));
        $db->prepare("INSERT INTO reservas({$cols}) VALUES({$phs})")
           ->execute(array_values($datos));
        flash('success', 'Reserva creada.');
    }

    bitacora('guardar_reserva','reservas',$id);
    $this->redirect('admin/reservas?fecha=' . ($_POST['fecha'] ?? date('Y-m-d')));
}

public function reserva_eliminar(): void {
    requerir_rol(ROL_ADMIN);
    $id = (int)($_GET['id'] ?? 0);
    $db = Database::get();

    $s = $db->prepare("SELECT fecha FROM reservas WHERE id=?");
    $s->execute([$id]);
    $fecha = $s->fetchColumn();

    $db->prepare("DELETE FROM reservas WHERE id=?")->execute([$id]);

    bitacora('eliminar_reserva','reservas',$id);
    flash('success','Reserva eliminada.');
    $this->redirect('admin/reservas?fecha=' . ($fecha ?: date('Y-m-d')));
}
// ── REPORTES ──────────────────────────────────────────────────
public function reportes(): void {
    requerir_rol(ROL_ADMIN);
    $db = Database::get();

    $desde = $_GET['desde'] ?? date('Y-m-01');
    $hasta = $_GET['hasta'] ?? date('Y-m-d');

    // Ventas por día
    $s = $db->prepare("
        SELECT DATE(created_at) as fecha, SUM(total) as total, COUNT(*) as cnt
        FROM boletas
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY DATE(created_at)
        ORDER BY fecha
    ");
    $s->execute([$desde, $hasta]);
    $ventas_dia = $s->fetchAll();

    // Ventas por método de pago
    $s = $db->prepare("
        SELECT metodo_pago, SUM(total) as total, COUNT(*) as cnt
        FROM boletas
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY metodo_pago
    ");
    $s->execute([$desde, $hasta]);
    $ventas_metodo = $s->fetchAll();

    // Top platos más vendidos
    $s = $db->prepare("
        SELECT pl.nombre, pl.foto, SUM(dp.cantidad) as cantidad,
               SUM(dp.subtotal) as total
        FROM detalle_pedido dp
        JOIN platos pl ON pl.id = dp.plato_id
        JOIN pedidos pe ON pe.id = dp.pedido_id
        WHERE DATE(pe.created_at) BETWEEN ? AND ?
        GROUP BY dp.plato_id
        ORDER BY cantidad DESC
        LIMIT 10
    ");
    $s->execute([$desde, $hasta]);
    $top_platos = $s->fetchAll();

    // Horas pico (agregado de todo el rango)
    $s = $db->prepare("
        SELECT HOUR(created_at) as hora, COUNT(*) as cnt, SUM(total) as total
        FROM boletas
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY HOUR(created_at)
        ORDER BY hora
    ");
    $s->execute([$desde, $hasta]);
    $horas_pico = $s->fetchAll();

    // Rendimiento por mesero
    $s = $db->prepare("
        SELECT u.nombre, COUNT(DISTINCT pe.id) as pedidos, SUM(pe.total) as total
        FROM pedidos pe
        JOIN usuarios u ON u.id = pe.mesero_id
        WHERE DATE(pe.created_at) BETWEEN ? AND ?
        AND pe.estado = 'cobrado'
        GROUP BY pe.mesero_id
        ORDER BY total DESC
    ");
    $s->execute([$desde, $hasta]);
    $por_mesero = $s->fetchAll();

    // Totales generales
    $total_general = array_sum(array_column($ventas_dia, 'total'));
    $total_boletas = array_sum(array_column($ventas_dia, 'cnt'));
    $ticket_prom   = $total_boletas > 0 ? $total_general / $total_boletas : 0;

    $titulo = 'Reportes';
    $this->view('admin/reportes', compact(
        'titulo','desde','hasta','ventas_dia','ventas_metodo',
        'top_platos','horas_pico','por_mesero',
        'total_general','total_boletas','ticket_prom'
    ));
}

// Exportar reporte a Excel (CSV simple)
public function reporte_excel(): void {
    requerir_rol(ROL_ADMIN);
    $db = Database::get();

    $desde = $_GET['desde'] ?? date('Y-m-01');
    $hasta = $_GET['hasta'] ?? date('Y-m-d');

    $s = $db->prepare("
        SELECT b.serie, b.numero, m.numero as mesa, u.nombre as cajero,
               b.metodo_pago, b.total, b.created_at
        FROM boletas b
        JOIN pedidos pe ON pe.id = b.pedido_id
        JOIN mesas m ON m.id = pe.mesa_id
        JOIN usuarios u ON u.id = b.cajero_id
        WHERE DATE(b.created_at) BETWEEN ? AND ?
        ORDER BY b.created_at
    ");
    $s->execute([$desde, $hasta]);
    $rows = $s->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=reporte_' . $desde . '_a_' . $hasta . '.csv');

    $out = fopen('php://output', 'w');
    // BOM para que Excel lea UTF-8 correctamente
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

    fputcsv($out, ['Boleta','Mesa','Cajero','Método de pago','Total','Fecha']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['serie'] . '-' . str_pad($r['numero'],5,'0',STR_PAD_LEFT),
            'Mesa ' . $r['mesa'],
            $r['cajero'],
            ucfirst($r['metodo_pago']),
            number_format((float)$r['total'], 2),
            date('d/m/Y H:i', strtotime($r['created_at'])),
        ]);
    }
    fclose($out);
    exit;
}
// ── BITÁCORA ──────────────────────────────────────────────────
public function bitacora(): void {
    requerir_rol(ROL_ADMIN);
    $db = Database::get();

    $pagina  = max(1, (int)($_GET['pagina'] ?? 1));
    $por_pag = 30;
    $offset  = ($pagina - 1) * $por_pag;

    // Filtro opcional por acción
    $filtro_accion = $_GET['accion'] ?? '';

    $where  = '';
    $params = [];
    if ($filtro_accion) {
        $where = "WHERE b.accion = ?";
        $params[] = $filtro_accion;
    }

    // Total de registros
    $sCount = $db->prepare("SELECT COUNT(*) FROM bitacora b $where");
    $sCount->execute($params);
    $total = (int)$sCount->fetchColumn();
    $total_paginas = max(1, ceil($total / $por_pag));

    // Registros de la página actual
    $sql = "
        SELECT b.*, u.nombre as usuario
        FROM bitacora b
        LEFT JOIN usuarios u ON u.id = b.usuario_id
        $where
        ORDER BY b.created_at DESC
        LIMIT $por_pag OFFSET $offset
    ";
    $s = $db->prepare($sql);
    $s->execute($params);
    $registros = $s->fetchAll();

    // Lista de acciones distintas para el filtro
    $acciones = $db->query("
        SELECT DISTINCT accion FROM bitacora ORDER BY accion
    ")->fetchAll(PDO::FETCH_COLUMN);

    $titulo = 'Bitácora';
    $this->view('admin/bitacora', compact(
        'titulo','registros','pagina','total_paginas',
        'total','acciones','filtro_accion'
    ));
}
// ── VARIANTES DE PLATO ────────────────────────────────────────
public function variante_guardar(): void {
    requerir_rol(ROL_ADMIN);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('admin/carta'); return;
    }
    $db      = Database::get();
    $id      = (int)($_POST['id']       ?? 0);
    $plato   = (int)($_POST['plato_id'] ?? 0);
    $nombre  = sanitize($_POST['nombre']  ?? '');
    $precio  = (float)($_POST['precio']   ?? 0);
    $activa  = (int)isset($_POST['activa']);

    if ($id > 0) {
        $db->prepare("UPDATE variantes_plato SET nombre=?,precio=?,activa=? WHERE id=?")
           ->execute([$nombre, $precio, $activa, $id]);
    } else {
        $db->prepare("INSERT INTO variantes_plato(plato_id,nombre,precio,activa) VALUES(?,?,?,?)")
           ->execute([$plato, $nombre, $precio, $activa]);
    }
    flash('success','Variante guardada.');
    $this->redirect('admin/carta_detalle?id=' . $plato);
}

public function variante_eliminar(): void {
    requerir_rol(ROL_ADMIN);
    $id      = (int)($_GET['id']      ?? 0);
    $plato   = (int)($_GET['plato']   ?? 0);
    Database::get()->prepare("DELETE FROM variantes_plato WHERE id=?")->execute([$id]);
    flash('success','Variante eliminada.');
    $this->redirect('admin/carta_detalle?id=' . $plato);
}

// ── OPCIONES DE PERSONALIZACIÓN ───────────────────────────────
public function opcion_guardar(): void {
    requerir_rol(ROL_ADMIN);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('admin/carta'); return;
    }
    $db     = Database::get();
    $id     = (int)($_POST['id']       ?? 0);
    $plato  = (int)($_POST['plato_id'] ?? 0);
    $preg   = sanitize($_POST['pregunta'] ?? '');
    $tipo   = $_POST['tipo'] ?? 'sino';
    $vals   = sanitize($_POST['valores']  ?? '');

    if ($id > 0) {
        $db->prepare("UPDATE opciones_personalizacion SET pregunta=?,tipo=? WHERE id=?")
           ->execute([$preg, $tipo, $id]);
    } else {
        $db->prepare("
            INSERT INTO opciones_personalizacion(plato_id,pregunta,tipo)
            VALUES(?,?,?)
        ")->execute([$plato, $preg, $tipo]);
        $id = (int)$db->lastInsertId();
    }

    // Guardar valores si es tipo lista
    if ($tipo === 'lista' && $vals) {
        $db->prepare("DELETE FROM opciones_valores WHERE opcion_id=?")->execute([$id]);
        foreach (explode(',', $vals) as $v) {
            $v = trim($v);
            if ($v) {
                $db->prepare("INSERT INTO opciones_valores(opcion_id,valor) VALUES(?,?)")
                   ->execute([$id, $v]);
            }
        }
    }

    flash('success','Opción guardada.');
    $this->redirect('admin/carta_detalle?id=' . $plato);
}

public function opcion_eliminar(): void {
    requerir_rol(ROL_ADMIN);
    $id    = (int)($_GET['id']    ?? 0);
    $plato = (int)($_GET['plato'] ?? 0);
    $db    = Database::get();
    $db->prepare("DELETE FROM opciones_valores WHERE opcion_id=?")->execute([$id]);
    $db->prepare("DELETE FROM opciones_personalizacion WHERE id=?")->execute([$id]);
    flash('success','Opción eliminada.');
    $this->redirect('admin/carta_detalle?id=' . $plato);
}

// ── DETALLE DE PLATO (variantes + opciones) ───────────────────
public function carta_detalle(): void {
    requerir_rol(ROL_ADMIN);
    $id = (int)($_GET['id'] ?? 0);
    $db = Database::get();

    $s = $db->prepare("
        SELECT p.*, c.nombre as cat_nombre
        FROM platos p JOIN categorias c ON c.id=p.categoria_id
        WHERE p.id=?
    ");
    $s->execute([$id]);
    $plato = $s->fetch();

    if (!$plato) { $this->redirect('admin/carta'); return; }

    $s = $db->prepare("SELECT * FROM variantes_plato WHERE plato_id=? ORDER BY precio");
    $s->execute([$id]);
    $variantes = $s->fetchAll();

    $s = $db->prepare("
        SELECT op.*, GROUP_CONCAT(ov.valor ORDER BY ov.id SEPARATOR ',') as valores
        FROM opciones_personalizacion op
        LEFT JOIN opciones_valores ov ON ov.opcion_id=op.id
        WHERE op.plato_id=? GROUP BY op.id
    ");
    $s->execute([$id]);
    $opciones = $s->fetchAll();

    $flash  = get_flash();
    $titulo = 'Detalle: ' . $plato['nombre'];
    $this->view('admin/carta_detalle', compact('titulo','plato','variantes','opciones','flash'));
}
// ── CARTA QR (gestión desde admin) ───────────────────────────
public function carta_qr(): void {
    requerir_rol(ROL_ADMIN);
    $db = Database::get();

    // URL de la carta pública
    $url_carta = 'http://' . $_SERVER['HTTP_HOST'] . '/cevicheria/public/qr/carta';

    // Categorías con platos para preview
    $categorias = $db->query("
        SELECT c.*, COUNT(p.id) as total_platos
        FROM categorias c
        LEFT JOIN platos p ON p.categoria_id=c.id AND p.activo=1
        GROUP BY c.id
        ORDER BY c.orden
    ")->fetchAll();

    // Stats
    $total_platos  = (int)$db->query("SELECT COUNT(*) FROM platos WHERE activo=1")->fetchColumn();
    $total_cats    = (int)$db->query("SELECT COUNT(*) FROM categorias WHERE activa=1")->fetchColumn();
    $promo_activa  = $db->query("
        SELECT pr.*, p.nombre as pnom
        FROM promociones pr JOIN platos p ON p.id=pr.plato_id
        WHERE pr.activa=1 LIMIT 1
    ")->fetch();

    $cfg = [
        'nombre'   => get_config('nombre_negocio','Cevichería Huanta'),
        'qr_yape'  => get_config('qr_yape'),
        'qr_plin'  => get_config('qr_plin'),
        'logo'     => get_config('logo'),
    ];

   $titulo = 'Carta QR';
$this->view('admin/carta_qr', compact(
    'titulo','url_carta','categorias',
    'total_platos','total_cats','promo_activa','cfg'
));
}

// ── PROMOCIONES ───────────────────────────────────────────────
public function promo_guardar(): void {
    requerir_rol(ROL_ADMIN);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->redirect('admin/carta_qr'); return;
    }

    $db      = Database::get();
    $id      = (int)($_POST['id']       ?? 0);
    $activa  = (int)isset($_POST['activa']);
    $datos   = [
        'plato_id'     => (int)($_POST['plato_id']     ?? 0),
        'descripcion'  => sanitize($_POST['descripcion'] ?? ''),
        'precio_promo' => (float)($_POST['precio_promo'] ?? 0),
        'fecha_inicio' => $_POST['fecha_inicio']          ?? date('Y-m-d'),
        'fecha_fin'    => !empty($_POST['fecha_fin']) ? $_POST['fecha_fin'] : null,
        'activa'       => $activa,
    ];

    if ($id > 0) {
        $sets = implode(',', array_map(fn($k) => "`{$k}`=?", array_keys($datos)));
        $vals = array_values($datos); $vals[] = $id;
        $db->prepare("UPDATE promociones SET {$sets} WHERE id=?")->execute($vals);
        flash('success','Promoción actualizada.');
    } else {
        // Desactivar otras promos si se activa esta
        if ($activa) {
            $db->query("UPDATE promociones SET activa=0");
        }
        $cols = implode(',', array_map(fn($k) => "`{$k}`", array_keys($datos)));
        $phs  = implode(',', array_fill(0, count($datos), '?'));
        $db->prepare("INSERT INTO promociones({$cols}) VALUES({$phs})")
           ->execute(array_values($datos));
        flash('success','Promoción creada.');
    }

    $this->redirect('admin/carta_qr');
}

public function promo_toggle(): void {
    requerir_rol(ROL_ADMIN);
    $id = (int)($_GET['id'] ?? 0);
    $db = Database::get();
    // Solo una activa a la vez
    $db->query("UPDATE promociones SET activa=0");
    $db->prepare("UPDATE promociones SET activa=1 WHERE id=?")->execute([$id]);
    flash('success','Promoción activada.');
    $this->redirect('admin/carta_qr');
}

public function promo_desactivar(): void {
    requerir_rol(ROL_ADMIN);
    $id = (int)($_GET['id'] ?? 0);
    Database::get()->prepare("UPDATE promociones SET activa=0 WHERE id=?")
                   ->execute([$id]);
    flash('success','Promoción desactivada.');
    $this->redirect('admin/carta_qr');
}
}
