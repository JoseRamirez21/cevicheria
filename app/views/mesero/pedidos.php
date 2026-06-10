<?php requerir_rol(ROL_MESERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>📋 Mis Pedidos de hoy</h2>
  <a href="<?= BASE_URL ?>/mesero/mesas" class="btn btn-outline btn-sm">
    ← Volver a mesas
  </a>
</div>

<?php if (empty($pedidos)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:40px">
    <div style="font-size:2.5rem;margin-bottom:12px">📋</div>
    <p class="text-gris">No tienes pedidos registrados hoy.</p>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr>
          <th>#</th><th>Mesa</th><th>Estado</th>
          <th>Total</th><th>Hora</th>
        </tr>
      </thead>
      <tbody>
      <?php
        $estados = [
          'pendiente'  => ['badge-gris',   'Pendiente'],
          'en_cocina'  => ['badge-dorado', 'En cocina'],
          'listo'      => ['badge-verde',  'Listo ✅'],
          'entregado'  => ['badge-azul',   'Entregado'],
          'cobrado'    => ['badge-morado', 'Cobrado'],
          'cancelado'  => ['badge-rojo',   'Cancelado'],
        ];
      ?>
      <?php foreach ($pedidos as $p):
        $e = $estados[$p['estado']] ?? ['badge-gris', $p['estado']];
      ?>
      <tr>
        <td><strong>#<?= $p['id'] ?></strong></td>
        <td>Mesa <?= $p['mn'] ?></td>
        <td><span class="badge <?= $e[0] ?>"><?= $e[1] ?></span></td>
        <td><strong><?= precio((float)$p['total']) ?></strong></td>
        <td class="text-gris" style="font-size:.82rem">
          <?= date('H:i', strtotime($p['created_at'])) ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>