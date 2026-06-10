<?php
/** @var array $items */
/** @var array $pedido  */
?>
<?php requerir_rol(ROL_MESERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>📋 Pedido — Mesa <?= $pedido['mn'] ?></h2>
  <div class="d-flex gap-1">
    <a href="<?= BASE_URL ?>/pedido/nuevo?mesa=<?= $pedido['mesa_id'] ?>"
       class="btn btn-dorado btn-sm">+ Agregar más</a>
    <a href="<?= BASE_URL ?>/mesero/mesas" class="btn btn-gris btn-sm">← Volver</a>
  </div>
</div>

<?php
  $hay_listo = false;
  foreach ($items as $it) {
    if ($it['estado_item'] === 'listo') { $hay_listo = true; break; }
  }
?>

<?php if ($hay_listo): ?>
<div style="background:linear-gradient(135deg,#27ae60,#2ecc71);color:#fff;
            border-radius:12px;padding:16px 20px;margin-bottom:16px;
            display:flex;align-items:center;justify-content:space-between">
  <div class="d-flex align-center gap-2">
    <span style="font-size:1.5rem">✅</span>
    <div>
      <strong>¡Platos listos en cocina!</strong>
      <p style="font-size:.82rem;opacity:.85;margin-top:2px">
        Recoge y entrega al cliente
      </p>
    </div>
  </div>
  <button class="btn" style="background:#fff;color:#27ae60;font-weight:600"
          onclick="confirmarEntrega(<?= $pedido['id'] ?>)">
    🚀 Confirmar entrega
  </button>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr>
          <th>Plato</th>
          <th>Notas</th>
          <th>Cant.</th>
          <th>Precio</th>
          <th>Estado</th>
        </tr>
      </thead>
      <tbody>
      <?php
        $est = [
          'pendiente'      => ['badge-gris',   'Pendiente'],
          'en_preparacion' => ['badge-dorado', 'Preparando...'],
          'listo'          => ['badge-verde',  '✅ Listo'],
          'entregado'      => ['badge-azul',   '🚀 Entregado'],
        ];
        $total = 0;
      ?>
      <?php foreach ($items as $it):
        $total += (float)$it['subtotal'];
        $e = $est[$it['estado_item']] ?? ['badge-gris',$it['estado_item']];
      ?>
      <tr style="<?= $it['estado_item']==='listo' ? 'background:#f0fff4' : '' ?>">
        <td><strong><?= htmlspecialchars($it['pnom']) ?></strong></td>
        <td class="text-gris" style="font-size:.8rem">
          <?= htmlspecialchars($it['perso'] ?: '—') ?>
        </td>
        <td><?= $it['cantidad'] ?></td>
        <td><?= precio((float)$it['subtotal']) ?></td>
        <td><span class="badge <?= $e[0] ?>"><?= $e[1] ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div style="padding:14px 22px;text-align:right;border-top:1px solid var(--crema-dk)">
    <strong style="font-size:1.1rem;color:var(--azul)">Total: <?= precio($total) ?></strong>
  </div>
</div>

<div class="mt-2 d-flex gap-1">
  <a href="<?= BASE_URL ?>/pedido/nuevo?mesa=<?= $pedido['mesa_id'] ?>"
     class="btn btn-dorado">+ Agregar más platos</a>
  <a href="<?= BASE_URL ?>/pedido/cancelar?id=<?= $pedido['id'] ?>"
     class="btn btn-danger btn-sm"
     onclick="return confirm('¿Cancelar este pedido?')">
    Cancelar pedido
  </a>
</div>

<script>
function confirmarEntrega(pedido_id) {
  if (!confirm('¿Confirmar que entregaste los platos al cliente?')) return;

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
      location.reload();
    }
  });
}
</script>