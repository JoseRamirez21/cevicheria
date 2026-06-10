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
}
