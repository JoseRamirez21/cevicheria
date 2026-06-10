<?php
require_once APP_PATH . '/models/UsuarioModel.php';

class AuthController extends Controller {

    public function index(): void {
        $this->login();
    }

    public function login(): void {
        // Verificar sesión de forma segura
        if (esta_logueado() && !empty($_SESSION['usuario']['rol_id'])) {
            $this->ir_segun_rol((int)$_SESSION['usuario']['rol_id']);
        }
        $flash  = get_flash();
        $titulo = 'Iniciar Sesión';
        $this->view('auth/login', compact('flash', 'titulo'), 'auth');
    }

    public function procesar(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('auth/login'); return;
        }

        $email = sanitize($_POST['email']    ?? '');
        $pw    = $_POST['password'] ?? '';

        if (!$email || !$pw) {
            flash('error', 'Completa todos los campos.');
            $this->redirect('auth/login'); return;
        }

        $m      = new UsuarioModel();
        $usuario = $m->por_email($email);

        if (!$usuario || !password_verify($pw, $usuario['password'])) {
            flash('error', 'Correo o contraseña incorrectos.');
            bitacora('login_fallido', 'usuarios', 0, "Email: {$email}");
            $this->redirect('auth/login'); return;
        }

        if (!$usuario['activo']) {
            flash('error', 'Cuenta desactivada. Contacta al administrador.');
            $this->redirect('auth/login'); return;
        }

        // Limpiar sesión anterior por si había datos viejos
        session_unset();

        $_SESSION['usuario_id'] = (int)$usuario['id'];
        $_SESSION['usuario']    = [
            'id'     => (int)$usuario['id'],
            'nombre' => $usuario['nombre'],
            'email'  => $usuario['email'],
            'rol_id' => (int)$usuario['rol_id'],
            'rol'    => $usuario['rol_nombre'],
        ];

        $m->actualizar((int)$usuario['id'], ['ultimo_acceso' => date('Y-m-d H:i:s')]);
        bitacora('login', 'usuarios', (int)$usuario['id'], 'Acceso exitoso');

        $this->ir_segun_rol((int)$usuario['rol_id']);
    }

    public function logout(): void {
        bitacora('logout', 'usuarios', (int)($_SESSION['usuario_id'] ?? 0));
        session_unset();
        session_destroy();
        $this->redirect('auth/login');
    }

    public function sin_acceso(): void {
        $titulo = 'Sin acceso';
        $this->view('auth/sin_acceso', compact('titulo'), 'auth');
    }

    private function ir_segun_rol(int $rol): void {
        $rutas = [
            ROL_ADMIN    => 'admin/dashboard',
            ROL_MESERO   => 'mesero/mesas',
            ROL_COCINERO => 'cocinero/panel',
            ROL_CAJERO   => 'cajero/cobros',
        ];
        $this->redirect($rutas[$rol] ?? 'auth/login');
    }
}