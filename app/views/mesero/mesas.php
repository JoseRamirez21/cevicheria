<?php
/** @var array $mesas */

?>
<?php requerir_rol(ROL_MESERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>🪑 Mesas</h2>
  <span class="text-gris" style="font-size:.82rem">
    <?= date('d/m/Y · H:i') ?>
  </span>
</div>

<!-- Leyenda -->
<div class="d-flex gap-2 mb-3" style="flex-wrap:wrap">
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:10px;height:10px;border-radius:50%;background:#27ae60;display:inline-block"></span> Libre
  </span>
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:10px;height:10px;border-radius:50%;background:var(--rojo);display:inline-block"></span> Ocupada
  </span>
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:10px;height:10px;border-radius:50%;background:#f39c12;display:inline-block"></span> Por cobrar
  </span>
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:10px;height:10px;border-radius:50%;background:#2980b9;display:inline-block"></span> Reservada
  </span>
</div>

<!-- Grid de mesas -->
<div class="mesa-grid mb-3">
<?php foreach ($mesas as $m): ?>
<div class="mesa-card <?= $m['estado'] ?>"
     onclick="accionMesa(<?= $m['id'] ?>, '<?= $m['estado'] ?>', <?= $m['numero'] ?>)"
     style="cursor:pointer">
  <div class="mesa-num"><?= $m['numero'] ?></div>
  <div class="mesa-lbl"><?= str_replace('_',' ', ucfirst($m['estado'])) ?></div>
  <div class="mesa-cap"><?= $m['capacidad'] ?> personas</div>

  <?php if ($m['pedidos_activos'] > 0): ?>
  <div style="margin-top:6px;font-size:.72rem;color:var(--gris)">
    <?= precio((float)($m['total_acum'] ?? 0)) ?>
  </div>
  <?php if ($m['desde']): ?>
  <div style="font-size:.68rem;color:var(--gris)">
    ⏱ <?= tiempo_desde($m['desde']) ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php endforeach; ?>
</div>

<!-- Reservas del día -->
<?php if (!empty($reservas_hoy)): ?>
<div class="card">
  <div class="card-header">
    <h3>📅 Reservas de hoy</h3>
    <a href="<?= BASE_URL ?>/mesero/reservas" class="btn btn-outline btn-sm">Ver todas</a>
  </div>
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr><th>Hora</th><th>Cliente</th><th>Personas</th><th>Mesa</th><th>Estado</th></tr>
      </thead>
      <tbody>
      <?php foreach ($reservas_hoy as $r): ?>
      <tr>
        <td><strong><?= date('H:i', strtotime($r['hora'])) ?></strong></td>
        <td><?= htmlspecialchars($r['cliente_nombre']) ?></td>
        <td><?= $r['personas'] ?> personas</td>
        <td><?= $r['mesa_id'] ? 'Mesa '.$r['mesa_id'] : '—' ?></td>
        <td>
          <?php
            $eb = ['pendiente'=>'badge-dorado','confirmada'=>'badge-verde','completada'=>'badge-azul','cancelada'=>'badge-rojo'];
          ?>
          <span class="badge <?= $eb[$r['estado']] ?? 'badge-gris' ?>">
            <?= ucfirst($r['estado']) ?>
          </span>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- MODAL acción mesa -->
<div class="modal-overlay" id="modal-mesa-accion">
  <div class="modal" style="max-width:360px">
    <div class="modal-header">
      <h3 id="modal-mesa-titulo">Mesa</h3>
      <button class="modal-close" onclick="cerrarModal('modal-mesa-accion')">✕</button>
    </div>
    <div class="modal-body" id="modal-mesa-body" style="display:flex;flex-direction:column;gap:10px">
    </div>
  </div>
</div>

<script>


function accionMesa(id, estado, numero) {
  document.getElementById('modal-mesa-titulo').textContent = 'Mesa ' + numero;
  const body = document.getElementById('modal-mesa-body');

  if (estado === 'libre') {
    body.innerHTML = `
      <p style="color:var(--gris);font-size:.88rem;text-align:center">
        Mesa libre — ¿qué deseas hacer?
      </p>
      <a href="<?= BASE_URL ?>/pedido/nuevo?mesa=${id}"
         class="btn btn-primary btn-block">
        🍽️ Tomar pedido
      </a>`;

  } else if (estado === 'ocupada') {
    // Verificar si hay platos listos en esta mesa
    fetch(`<?= BASE_URL ?>/api/estado_pedido?mesa=${id}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(d => {
      let btnListo = '';
      if (d.hay_listo) {
        btnListo = `
          <a href="<?= BASE_URL ?>/mesero/ver_pedido?mesa=${id}"
             class="btn btn-success btn-block"
             style="animation:pulsar .8s ease infinite alternate">
            ✅ ¡Platos listos! Confirmar entrega
          </a>`;
      }
      body.innerHTML = `
        ${btnListo}
        <a href="<?= BASE_URL ?>/pedido/nuevo?mesa=${id}"
           class="btn btn-dorado btn-block">
          ➕ Agregar más platos
        </a>
        <a href="<?= BASE_URL ?>/mesero/ver_pedido?mesa=${id}"
           class="btn btn-outline btn-block">
          👁️ Ver pedido actual
        </a>`;
    })
    .catch(() => {
      body.innerHTML = `
        <a href="<?= BASE_URL ?>/pedido/nuevo?mesa=${id}"
           class="btn btn-dorado btn-block">➕ Agregar más platos</a>
        <a href="<?= BASE_URL ?>/mesero/ver_pedido?mesa=${id}"
           class="btn btn-outline btn-block">👁️ Ver pedido actual</a>`;
    });

  } else if (estado === 'por_cobrar') {
    body.innerHTML = `
      <p style="color:var(--gris);font-size:.88rem;text-align:center">
        Mesa lista para cobrar
      </p>
      <a href="<?= BASE_URL ?>/cajero/ver_cuenta?mesa=${id}"
         class="btn btn-success btn-block">
        💰 Ir a cobrar
      </a>`;

  } else if (estado === 'reservada') {
    body.innerHTML = `
      <p style="color:var(--gris);font-size:.88rem;text-align:center">
        Mesa reservada
      </p>
      <a href="<?= BASE_URL ?>/pedido/nuevo?mesa=${id}"
         class="btn btn-primary btn-block">
        🍽️ Iniciar atención
      </a>`;
  }

  abrirModal('modal-mesa-accion');
}

// Auto-refresh cada 20 segundos
setTimeout(() => location.reload(), 20000);

// Revisar si hay pedidos listos para mostrar alerta especial
function revisarPedidosListos() {
  fetch('<?= BASE_URL ?>/api/notificaciones?desde=0', {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(d => {
    if (d.nuevas && d.nuevas.length > 0) {
      d.nuevas.filter(n => n.tipo === 'plato_listo').forEach(n => {
        // Ya lo maneja app.js con toast
      });
    }
  });
}
</script>