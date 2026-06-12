<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>🗄️ Historial de Caja</h2>
</div>

<?php if (empty($cierres)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:40px">
    <div style="font-size:2.5rem;margin-bottom:12px">📊</div>
    <p class="text-gris">Aún no hay cierres de caja registrados.</p>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr>
          <th>Fecha</th><th>Cajero</th>
          <th>💵 Efectivo</th><th>📱 Yape</th>
          <th>📲 Plin</th><th>💳 Tarjeta</th>
          <th>Total</th><th>Mesas</th><th>Boletas</th>
          <th>Estado</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($cierres as $c): ?>
      <tr>
        <td><strong><?= date('d/m/Y', strtotime($c['fecha'])) ?></strong></td>
        <td class="text-gris"><?= htmlspecialchars($c['cajero']) ?></td>
        <td><?= precio((float)$c['total_efectivo']) ?></td>
        <td><?= precio((float)$c['total_yape']) ?></td>
        <td><?= precio((float)$c['total_plin']) ?></td>
        <td><?= precio((float)$c['total_tarjeta']) ?></td>
        <td><strong style="color:var(--azul)"><?= precio((float)$c['total_general']) ?></strong></td>
        <td><?= $c['mesas_atendidas'] ?></td>
        <td><?= $c['boletas_emitidas'] ?></td>
        <td>
          <span class="badge <?= $c['estado']==='cerrada'?'badge-verde':'badge-dorado' ?>">
            <?= ucfirst($c['estado']) ?>
          </span>
        </td>
        <td>
          <a href="<?= BASE_URL ?>/admin/caja_detalle?id=<?= $c['id'] ?>"
             class="btn btn-outline btn-sm">Ver</a>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>