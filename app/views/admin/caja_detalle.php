<?php
/** @var array $boletas */
/** @var array $cierre */
?><?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>📊 Cierre — <?= date('d/m/Y', strtotime($cierre['fecha'])) ?></h2>
  <a href="<?= BASE_URL ?>/admin/caja" class="btn btn-outline btn-sm">← Volver</a>
</div>

<div class="grid g4 mb-3">
  <div class="stat-card">
    <div class="stat-ico s-verde">💵</div>
    <div class="stat-info"><p>Efectivo</p><h3><?= precio((float)$cierre['total_efectivo']) ?></h3></div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-dorado">📱</div>
    <div class="stat-info"><p>Yape</p><h3><?= precio((float)$cierre['total_yape']) ?></h3></div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-azul">📲</div>
    <div class="stat-info"><p>Plin</p><h3><?= precio((float)$cierre['total_plin']) ?></h3></div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-rojo">💳</div>
    <div class="stat-info"><p>Tarjeta</p><h3><?= precio((float)$cierre['total_tarjeta']) ?></h3></div>
  </div>
</div>

<div class="card mb-3">
  <div class="card-body" style="text-align:center;padding:24px">
    <p class="text-gris" style="font-size:.85rem">Total General del día</p>
    <strong style="font-size:2rem;color:var(--azul)">
      <?= precio((float)$cierre['total_general']) ?>
    </strong>
    <div class="d-flex justify-between mt-2" style="max-width:400px;margin:16px auto 0">
      <div>
        <p class="text-gris" style="font-size:.78rem">Mesas atendidas</p>
        <strong><?= $cierre['mesas_atendidas'] ?></strong>
      </div>
      <div>
        <p class="text-gris" style="font-size:.78rem">Boletas emitidas</p>
        <strong><?= $cierre['boletas_emitidas'] ?></strong>
      </div>
      <?php if ($cierre['plato_top']): ?>
      <div>
        <p class="text-gris" style="font-size:.78rem">Plato top</p>
        <strong style="color:var(--dorado)">🏆 <?= htmlspecialchars($cierre['plato_top']) ?></strong>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($cierre['observaciones']): ?>
    <div style="margin-top:16px;background:var(--crema);border-radius:8px;padding:12px;text-align:left">
      <p style="font-size:.78rem;color:var(--gris);margin-bottom:4px">📝 Observaciones:</p>
      <p style="font-size:.88rem"><?= htmlspecialchars($cierre['observaciones']) ?></p>
    </div>
    <?php endif; ?>
    <p class="text-gris mt-2" style="font-size:.8rem">
      Cerrado por <?= htmlspecialchars($cierre['cajero']) ?>
    </p>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>🧾 Boletas del día</h3></div>
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr><th>Boleta</th><th>Mesa</th><th>Método</th><th>Total</th><th>Hora</th></tr>
      </thead>
      <tbody>
      <?php foreach ($boletas as $b): ?>
      <tr>
        <td><strong><?= $b['serie'] ?>-<?= str_pad($b['numero'],5,'0',STR_PAD_LEFT) ?></strong></td>
        <td>Mesa <?= $b['mn'] ?></td>
        <td><?= ucfirst($b['metodo_pago']) ?></td>
        <td><?= precio((float)$b['total']) ?></td>
        <td class="text-gris" style="font-size:.82rem"><?= date('H:i',strtotime($b['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>