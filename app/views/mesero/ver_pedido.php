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

<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr><th>Plato</th><th>Personalización</th><th>Cant.</th><th>Precio</th><th>Estado</th></tr>
      </thead>
      <tbody>
      <?php
        $est = ['pendiente'=>'badge-gris','en_preparacion'=>'badge-dorado',
                'listo'=>'badge-verde','entregado'=>'badge-azul'];
        $total = 0;
      ?>
      <?php foreach ($items as $it):
        $total += (float)$it['subtotal'];
      ?>
      <tr>
        <td><strong><?= htmlspecialchars($it['pnom']) ?></strong></td>
        <td class="text-gris" style="font-size:.82rem">
          <?= htmlspecialchars($it['perso'] ?: '—') ?>
        </td>
        <td><?= $it['cantidad'] ?></td>
        <td><?= precio((float)$it['subtotal']) ?></td>
        <td>
          <span class="badge <?= $est[$it['estado_item']] ?? 'badge-gris' ?>">
            <?= ucfirst(str_replace('_',' ',$it['estado_item'])) ?>
          </span>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div style="padding:16px 22px;text-align:right;border-top:1px solid var(--crema-dk)">
    <strong style="font-size:1.1rem;color:var(--azul)">
      Total: <?= precio($total) ?>
    </strong>
  </div>
</div>

<div class="mt-2">
  <a href="<?= BASE_URL ?>/pedido/cancelar?id=<?= $pedido['id'] ?>"
     class="btn btn-danger btn-sm"
     onclick="return confirm('¿Cancelar este pedido?')">
    Cancelar pedido
  </a>
</div>