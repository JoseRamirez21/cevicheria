<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($titulo ?? 'Panel') ?> — Cevichería Huanta</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/app.css">
</head>
<body>
<div class="app-wrapper">

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sb-logo">
      <div class="sb-ico">🐟</div>
      <div class="sb-txt">
        <h2><?= htmlspecialchars(get_config('nombre_negocio','Cevichería Huanta')) ?></h2>
        <span>Sistema PRO</span>
      </div>
    </div>

    <nav class="sb-nav">
    <?php
      $rol = $_SESSION['usuario']['rol_id'] ?? 0;
      $uri = $_SERVER['REQUEST_URI'];
      if (!function_exists('ni')) {
        function ni(string $ico, string $lbl, string $ruta, string $uri): void {
          $a = strpos($uri, $ruta) !== false ? 'activo' : '';
          echo "<a href='".BASE_URL."/{$ruta}' class='nav-item {$a}'>
                  <span class='ni'><i class='fas fa-{$ico}'></i></span>{$lbl}</a>";
        }
      }
    ?>

    <?php if ($rol === ROL_ADMIN): ?>
      <div class="nav-sec">Principal</div>
      <?php ni('chart-pie',      'Dashboard',     'admin/dashboard',  $uri) ?>
      <?php ni('utensils',       'Carta',          'admin/carta',      $uri) ?>
      <?php ni('border-all',     'Mesas',          'admin/mesas',      $uri) ?>
      <?php ni('users',          'Usuarios',       'admin/usuarios',   $uri) ?>
      <div class="nav-sec">Operación</div>
      <?php ni('calendar-days',  'Reservas',       'admin/reservas',   $uri) ?>
      <?php ni('receipt',        'Boletas',        'admin/boletas',    $uri) ?>
      <?php ni('cash-register',  'Caja',           'admin/caja',       $uri) ?>
      <div class="nav-sec">Análisis</div>
      <?php ni('chart-bar',      'Reportes',       'admin/reportes',   $uri) ?>
      <?php ni('list-check',     'Bitácora',       'admin/bitacora',   $uri) ?>
      <div class="nav-sec">Sistema</div>
      <?php ni('qrcode',         'Carta QR',       'admin/carta_qr',   $uri) ?>
      <?php ni('gear',           'Configuración',  'admin/config',     $uri) ?>

    <?php elseif ($rol === ROL_MESERO): ?>
      <div class="nav-sec">Mi área</div>
      <?php ni('border-all',     'Mesas',            'mesero/mesas',          $uri) ?>
      <?php ni('clipboard-list', 'Mis Pedidos',       'mesero/pedidos',        $uri) ?>
      <?php ni('calendar-days',  'Reservas del día',  'mesero/reservas',       $uri) ?>
      <?php ni('bell',           'Notificaciones',    'mesero/notificaciones', $uri) ?>

    <?php elseif ($rol === ROL_COCINERO): ?>
      <div class="nav-sec">Cocina</div>
      <?php ni('fire-burner',       'Panel Cocina', 'cocinero/panel',    $uri) ?>
      <?php ni('clock-rotate-left', 'Historial',    'cocinero/historial',$uri) ?>

    <?php elseif ($rol === ROL_CAJERO): ?>
      <div class="nav-sec">Caja</div>
      <?php ni('cash-register', 'Cobros',         'cajero/cobros',  $uri) ?>
      <?php ni('receipt',       'Boletas',        'cajero/boletas', $uri) ?>
      <?php ni('calendar-days', 'Reservas',       'cajero/reservas',$uri) ?>
      <?php ni('box-open',      'Cierre de Caja', 'cajero/cierre',  $uri) ?>
    <?php endif; ?>
    </nav>

    <div class="sb-footer">
      <a href="<?= BASE_URL ?>/auth/logout" class="nav-item" style="border-radius:8px">
        <span class="ni"><i class="fas fa-right-from-bracket"></i></span>
        Cerrar Sesión
      </a>
    </div>
  </aside>

  <!-- Overlay para cerrar sidebar en móvil -->
  <div class="sb-overlay" id="sb-overlay"></div>

  <!-- CONTENIDO -->
  <div class="main-content">

    <!-- TOPBAR -->
    <header class="topbar">
      <div class="d-flex align-center gap-1">
        <button class="notif-btn" id="btn-sb" style="font-size:.9rem">
          <i class="fas fa-bars"></i>
        </button>
        <span class="topbar-titulo">
          <?= htmlspecialchars($titulo ?? 'Panel') ?>
        </span>
      </div>
      <div class="topbar-right">
        <button class="notif-btn" id="btn-notif" title="Notificaciones">
          <i class="fas fa-bell"></i>
          <span class="notif-badge" id="notif-count" style="display:none">0</span>
        </button>
        <div class="user-chip">
          <i class="fas fa-circle-user" style="color:var(--azul);font-size:1rem"></i>
          <span><?= htmlspecialchars($_SESSION['usuario']['nombre'] ?? '') ?></span>
          <span class="badge badge-azul" style="font-size:.6rem">
            <?= htmlspecialchars($_SESSION['usuario']['rol'] ?? '') ?>
          </span>
        </div>
      </div>
    </header>

    <!-- PÁGINA -->
    <main class="page-content">
      <?php
        if (!empty($content_view) && file_exists($content_view)) {
          require $content_view;
        } else {
          echo "<div class='card'><div class='card-body text-center' style='padding:40px'>
                <p class='text-gris'>Vista no encontrada.</p>
                </div></div>";
        }
      ?>
    </main>

  </div>
</div>

<!-- TOASTS -->
<div class="toast-container" id="toast-container"></div>

<!-- PANTALLA DE REPOSO -->
<div id="reposo">
  <div class="reposo-fish">🐟</div>
  <div class="reposo-tit">Cevichería <span>Huanta</span></div>
  <p class="reposo-sub">Toca para continuar</p>
</div>

<script src="<?= BASE_URL ?>/js/app.js"></script>
<script>
// Sidebar móvil
const btnSb  = document.getElementById('btn-sb');
const sb     = document.getElementById('sidebar');
const sbOv   = document.getElementById('sb-overlay');

btnSb?.addEventListener('click', () => {
  sb?.classList.toggle('open');
  sbOv?.classList.toggle('activo');
});
sbOv?.addEventListener('click', () => {
  sb?.classList.remove('open');
  sbOv?.classList.remove('activo');
});
</script>
</body>
</html>