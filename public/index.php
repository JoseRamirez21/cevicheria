<?php
// ── Cargar configuración y funciones PRIMERO ──────────────────
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/helpers/functions.php';  // ← DEBE IR AQUÍ

// ── Cargar clases base ────────────────────────────────────────
require_once dirname(__DIR__) . '/app/controllers/Controller.php';
require_once dirname(__DIR__) . '/app/models/Model.php';

// ── Leer URL ─────────────────────────────────────────────────
$uri    = str_replace('/cevicheria/public', '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$uri    = trim($uri, '/');
$partes = array_values(array_filter(explode('/', $uri)));

$ctrl   = isset($partes[0]) ? ucfirst(strtolower($partes[0])) . 'Controller' : 'AuthController';
$accion = $partes[1] ?? 'index';
$param  = $partes[2] ?? null;

if ($uri === '' || $uri === 'index.php') {
    $ctrl   = 'AuthController';
    $accion = 'index';
}

// ── Controladores disponibles ─────────────────────────────────
$disponibles = [
    'AuthController',
    'AdminController',
    'MeseroController',
    'CocineroController',
    'CajeroController',
    'PedidoController',
    'ReservaController',
    'NotificacionController',
    'ReporteController',
    'QrController',
    'ApiController',
];

$base = dirname(__DIR__) . '/app/controllers/';

if (in_array($ctrl, $disponibles)) {
    $archivo = $base . $ctrl . '.php';
    if (file_exists($archivo)) {
        require_once $archivo;
        $obj = new $ctrl();
        if (method_exists($obj, $accion)) {
            $obj->$accion($param);
        } else {
            http_response_code(404);
            echo "<div style='font-family:sans-serif;padding:40px'>
                  <h2>404 — Página no encontrada</h2>
                  <a href='" . BASE_URL . "'>← Volver</a></div>";
        }
    } else {
        echo "<div style='font-family:sans-serif;padding:40px;background:#fff8e1'>
              <h2>🚧 Módulo en desarrollo</h2>
              <p><b>{$ctrl}</b> se implementa en el siguiente paso.</p>
              <a href='" . BASE_URL . "'>← Volver</a></div>";
    }
} else {
    require_once $base . 'AuthController.php';
    (new AuthController())->index();
}
