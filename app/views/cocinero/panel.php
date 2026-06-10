<?php
/** @var array $pedidos */

?>
<?php requerir_rol(ROL_COCINERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>👨‍🍳 Panel de Cocina</h2>
  <div class="d-flex align-center gap-2">
    <span class="badge badge-azul" id="total-pedidos">
      <?= count($pedidos) ?> pedidos
    </span>
    <span class="text-gris" style="font-size:.8rem" id="reloj"></span>
  </div>
</div>

<!-- Leyenda -->
<div class="d-flex gap-2 mb-3" style="flex-wrap:wrap">
  <span style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--gris)">
    <span style="width:12px;height:4px;background:#27ae60;border-radius:2px;display:inline-block"></span>
    Nuevo (&lt;10 min)
  </span>
  <span style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--gris)">
    <span style="width:12px;height:4px;background:var(--dorado);border-radius:2px;display:inline-block"></span>
    En preparación (10-20 min)
  </span>
  <span style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--gris)">
    <span style="width:12px;height:4px;background:var(--rojo);border-radius:2px;display:inline-block"></span>
    Tardando (&gt;20 min)
  </span>
</div>

<?php if (empty($pedidos)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:60px">
    <div style="font-size:3rem;margin-bottom:12px">✅</div>
    <h3 style="color:var(--azul);margin-bottom:6px">Todo al día</h3>
    <p class="text-gris">No hay pedidos pendientes en cocina.</p>
  </div>
</div>
<?php else: ?>

<div class="kds-grid" id="kds-grid">
<?php foreach ($pedidos as $p): ?>
<div class="kds-card <?= $p['clase'] ?>" id="pedido-<?= $p['id'] ?>">

  <!-- Header de la tarjeta -->
  <div class="kds-head">
    <div>
      <span class="kds-mesa">Mesa <?= $p['mn'] ?></span>
      <span class="badge badge-gris" style="font-size:.65rem;margin-left:6px">
        #<?= $p['id'] ?>
      </span>
    </div>
    <div style="text-align:right">
      <span class="kds-tiempo" id="tiempo-<?= $p['id'] ?>">
        ⏱ <?= $p['mins'] ?> min
      </span>
      <br>
      <small class="text-gris" style="font-size:.7rem">
        <?= htmlspecialchars($p['mesero']) ?>
      </small>
    </div>
  </div>

  <?php if ($p['nota_interna']): ?>
  <div style="padding:6px 14px;background:#fff8e1;font-size:.78rem;color:#e65100">
    📝 <?= htmlspecialchars($p['nota_interna']) ?>
  </div>
  <?php endif; ?>

  <!-- Items -->
  <div class="kds-items">
  <?php foreach ($p['items'] as $it): ?>
  <div class="kds-item" id="item-<?= $it['id'] ?>">
    <div class="d-flex justify-between align-center">
      <div>
        <span class="kds-item-nom">
          <?= $it['cantidad'] ?>× <?= htmlspecialchars($it['pnom']) ?>
        </span>
        <?php if ($it['perso']): ?>
        <div class="kds-item-pers" style="margin-top:3px">
          <?php foreach (explode(', ', $it['perso']) as $tag): ?>
            <?php if (trim($tag) && $tag !== 'No'): ?>
            <span class="tag"><?= htmlspecialchars(trim($tag)) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Botón de estado del ítem -->
      <div style="flex-shrink:0;margin-left:8px">
        <?php if ($it['estado_item'] === 'pendiente'): ?>
          <button class="btn btn-dorado btn-sm"
                  onclick="marcarItem(<?= $it['id'] ?>, 'en_preparacion')">
            Preparar
          </button>
        <?php elseif ($it['estado_item'] === 'en_preparacion'): ?>
          <button class="btn btn-success btn-sm"
                  onclick="marcarItem(<?= $it['id'] ?>, 'listo')">
            Listo ✅
          </button>
        <?php else: ?>
          <span class="badge badge-verde">Listo</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
  </div>

  <!-- Footer: marcar todo listo -->
  <div class="kds-foot">
  <?php if ($p['estado'] === 'entregado'): ?>
    <span class="badge badge-azul btn-block text-center" style="padding:8px">
      🚀 Entregado al cliente
    </span>
  <?php elseif ($p['estado'] === 'listo'): ?>
    <span class="badge badge-verde btn-block text-center" style="padding:8px;display:block">
      ✅ Listo — esperando que mesero confirme
    </span>
  <?php else: ?>
    <button class="btn btn-primary btn-block btn-sm"
            onclick="marcarTodo(<?= $p['id'] ?>)">
      ✅ Todo listo
    </button>
  <?php endif; ?>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<style>
.kds-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:16px }
.kds-card { background:var(--blanco); border-radius:var(--radio); box-shadow:var(--sombra); border-top:4px solid #ccc; overflow:hidden }
.kds-card.nuevo { border-top-color:#27ae60 }
.kds-card.prep  { border-top-color:var(--dorado) }
.kds-card.tarde { border-top-color:var(--rojo) }
.kds-head  { padding:12px 14px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid var(--crema-dk) }
.kds-mesa  { font-weight:700; font-size:1rem; color:var(--azul) }
.kds-tiempo{ font-size:.78rem; color:var(--gris) }
.kds-items { padding:10px 14px }
.kds-item  { padding:8px 0; border-bottom:1px dashed var(--crema-dk) }
.kds-item:last-child { border-bottom:none }
.kds-item-nom  { font-weight:600; font-size:.88rem }
.kds-item-pers { font-size:.75rem; color:var(--gris) }
.kds-item-pers .tag { background:var(--crema-dk); padding:1px 7px; border-radius:10px; margin-right:3px; display:inline-block }
.kds-foot  { padding:10px 14px; background:var(--crema) }
</style>

<script>
// Reloj en tiempo real
function actualizarReloj() {
  const ahora = new Date();
  document.getElementById('reloj').textContent =
    ahora.toLocaleTimeString('es-PE', {hour:'2-digit',minute:'2-digit'});
}
actualizarReloj();
setInterval(actualizarReloj, 1000);

// Marcar ítem individual
function marcarItem(id, estado) {
  fetch('<?= BASE_URL ?>/cocinero/marcar_item', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: `id=${id}&estado=${estado}`
  })
  .then(r => r.json())
  .then(d => {
    if (!d.ok) return;
    // Actualizar botón del ítem
    const itemDiv = document.getElementById('item-' + id);
    if (itemDiv) {
      const btn = itemDiv.querySelector('button');
      if (estado === 'en_preparacion') {
        btn.className   = 'btn btn-success btn-sm';
        btn.textContent = 'Listo ✅';
        btn.onclick     = () => marcarItem(id, 'listo');
      } else {
        btn.outerHTML = '<span class="badge badge-verde">Listo</span>';
      }
    }
    // Si todos listos → recargar para mostrar estado final
    if (d.pendientes === 0) {
      setTimeout(() => location.reload(), 800);
    }
  });
}

// Marcar pedido completo como listo
function marcarTodo(pedido_id) {
  fetch('<?= BASE_URL ?>/cocinero/marcar_todo', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: `pedido_id=${pedido_id}`
  })
  .then(r => r.json())
  .then(d => {
    if (d.ok) setTimeout(() => location.reload(), 400);
  });
}

// Auto-refresh cada 8 segundos
setInterval(() => location.reload(), 8000);
</script>