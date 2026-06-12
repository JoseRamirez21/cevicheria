<?php requerir_rol(ROL_MESERO, ROL_ADMIN); ?>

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
<div id="notif-<?= $n['id'] ?>"
     style="background:<?= $colores[$n['tipo']] ?? '#f3f4f6' ?>;
            border-radius:10px;padding:14px 18px;
            display:flex;align-items:center;gap:14px">
  <span style="font-size:1.5rem;flex-shrink:0">
    <?= $iconos[$n['tipo']] ?? '🔔' ?>
  </span>
  <div style="flex:1">
    <p style="font-size:.9rem;color:var(--texto);margin-bottom:2px;font-weight:500">
      <?= htmlspecialchars($n['mensaje']) ?>
    </p>
    <span style="font-size:.75rem;color:var(--gris)">
      <?= date('d/m H:i', strtotime($n['created_at'])) ?>
    </span>
  </div>

  <?php if ($n['tipo'] === 'plato_listo' && $n['pedido_id']): ?>
    <div id="accion-<?= $n['pedido_id'] ?>">
      <button class="btn btn-success btn-sm"
              onclick="confirmarEntregaNotif(<?= $n['pedido_id'] ?>, <?= $n['id'] ?>)">
        ✅ Confirmado
      </button>
    </div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<script>
function confirmarEntregaNotif(pedido_id, notif_id) {
  const btn = document.querySelector(`#accion-${pedido_id} button`);
  if (btn) { btn.disabled = true; btn.textContent = '⏳...'; }

  fetch('<?= BASE_URL ?>/pedido/entregar', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: `pedido_id=${pedido_id}`
  })
  .then(r => r.json())
  .then(d => {
    if (d.ok) {
      const accion = document.getElementById(`accion-${pedido_id}`);
      if (accion) {
        accion.innerHTML = '<span class="badge badge-azul">🚀 Entregado</span>';
      }
    } else {
      if (btn) { btn.disabled = false; btn.textContent = '✅ Confirmado'; }
    }
  })
  .catch(() => {
    if (btn) { btn.disabled = false; btn.textContent = '✅ Confirmado'; }
  });
}
</script>