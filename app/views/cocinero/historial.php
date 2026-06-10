<?php requerir_rol(ROL_COCINERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>📋 Historial de hoy</h2>
  <a href="<?= BASE_URL ?>/cocinero/panel" class="btn btn-outline btn-sm">
    ← Volver al panel
  </a>
</div>

<?php if (empty($pedidos)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:40px">
    <p class="text-gris">No hay pedidos completados hoy.</p>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr><th>#</th><th>Mesa</th><th>Estado</th><th>Total</th><th>Hora</th></tr>
      </thead>
      <tbody>
      <?php
        $eb = ['listo'=>['badge-verde','Listo'],'entregado'=>['badge-azul','Entregado'],'cobrado'=>['badge-morado','Cobrado']];
      ?>
      <?php foreach ($pedidos as $p):
        $e = $eb[$p['estado']] ?? ['badge-gris',$p['estado']];
      ?>
      <tr>
        <td><strong>#<?= $p['id'] ?></strong></td>
        <td>Mesa <?= $p['mn'] ?></td>
        <td><span class="badge <?= $e[0] ?>"><?= $e[1] ?></span></td>
        <td><?= precio((float)$p['total']) ?></td>
        <td class="text-gris" style="font-size:.82rem">
          <?= date('H:i', strtotime($p['updated_at'])) ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>