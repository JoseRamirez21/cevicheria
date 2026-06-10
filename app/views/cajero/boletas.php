<?php
/** @var array $boletas */

?><?php requerir_rol(ROL_CAJERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>🧾 Historial de Boletas</h2>
</div>

<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr><th>Boleta</th><th>Mesa</th><th>Cajero</th><th>Método</th><th>Total</th><th>Fecha</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (empty($boletas)): ?>
      <tr><td colspan="7" class="text-center text-gris" style="padding:28px">Sin boletas registradas</td></tr>
      <?php endif; ?>
      <?php foreach ($boletas as $b): ?>
      <tr>
        <td><strong><?= $b['serie'] ?>-<?= str_pad($b['numero'],5,'0',STR_PAD_LEFT) ?></strong></td>
        <td>Mesa <?= $b['mn'] ?></td>
        <td class="text-gris"><?= htmlspecialchars($b['cajero']) ?></td>
        <td>
          <?php
            $ml = ['efectivo'=>'💵','yape'=>'📱','plin'=>'📲','tarjeta'=>'💳'];
          ?>
          <?= ($ml[$b['metodo_pago']] ?? '') . ' ' . ucfirst($b['metodo_pago']) ?>
        </td>
        <td><strong><?= precio((float)$b['total']) ?></strong></td>
        <td class="text-gris" style="font-size:.82rem">
          <?= date('d/m/Y H:i', strtotime($b['created_at'])) ?>
        </td>
        <td>
          <a href="<?= BASE_URL ?>/cajero/boleta?id=<?= $b['id'] ?>"
             class="btn btn-outline btn-sm">Ver</a>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>