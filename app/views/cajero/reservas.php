<?php requerir_rol(ROL_CAJERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>📅 Reservas del día</h2>
</div>

<?php if (empty($reservas)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:40px">
    <p class="text-gris">No hay reservas para hoy.</p>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr><th>Hora</th><th>Cliente</th><th>Personas</th><th>Mesa</th><th>Estado</th></tr>
      </thead>
      <tbody>
      <?php
        $eb = ['pendiente'=>'badge-dorado','confirmada'=>'badge-verde',
               'completada'=>'badge-azul','cancelada'=>'badge-rojo'];
      ?>
      <?php foreach ($reservas as $r): ?>
      <tr>
        <td><strong><?= date('H:i',strtotime($r['hora'])) ?></strong></td>
        <td><?= htmlspecialchars($r['cliente_nombre']) ?></td>
        <td><?= $r['personas'] ?></td>
        <td><?= $r['mn'] ? 'Mesa '.$r['mn'] : '—' ?></td>
        <td>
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