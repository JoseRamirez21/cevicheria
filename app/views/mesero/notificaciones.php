<?php requerir_rol(ROL_MESERO); ?>

<div class="page-header">
  <h2>🔔 Notificaciones</h2>
  <a href="<?= BASE_URL ?>/mesero/mesas" class="btn btn-outline btn-sm">
    ← Volver a mesas
  </a>
</div>

<?php if (empty($notifs)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:40px">
    <div style="font-size:2.5rem;margin-bottom:12px">🔔</div>
    <p class="text-gris">No tienes notificaciones.</p>
  </div>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:10px">
<?php
  $iconos = [
    'plato_listo'   => '✅',
    'mesa_cobrar'   => '💰',
    'pedido_nuevo'  => '🍽️',
    'alerta_tiempo' => '⚠️',
    'sistema'       => 'ℹ️',
  ];
  $colores = [
    'plato_listo'   => '#e8f5e9',
    'mesa_cobrar'   => '#fff8e1',
    'pedido_nuevo'  => '#e3f2fd',
    'alerta_tiempo' => '#fff3e0',
    'sistema'       => '#f3f4f6',
  ];
?>
<?php foreach ($notifs as $n): ?>
<div style="background:<?= $colores[$n['tipo']] ?? '#f3f4f6' ?>;
            border-radius:10px;padding:14px 18px;
            display:flex;align-items:center;gap:14px;
            opacity:<?= $n['leido'] ? '.6' : '1' ?>">
  <span style="font-size:1.5rem;flex-shrink:0"><?= $iconos[$n['tipo']] ?? '🔔' ?></span>
  <div style="flex:1">
    <p style="font-size:.88rem;color:var(--texto);margin-bottom:2px">
      <?= htmlspecialchars($n['mensaje']) ?>
    </p>
    <span style="font-size:.75rem;color:var(--gris)">
      <?= date('H:i', strtotime($n['created_at'])) ?>
      <?= $n['leido'] ? '· Leída' : '· <strong>Nueva</strong>' ?>
    </span>
  </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>