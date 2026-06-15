<?php
requerir_rol(ROL_ADMIN);
$boletas       = $boletas       ?? [];
$desde         = $desde         ?? date('Y-m-01');
$hasta         = $hasta         ?? date('Y-m-d');
$total_periodo = $total_periodo ?? 0;
$flash         = $flash         ?? null;
?>

<div class="page-header">
  <h2>🧾 Boletas</h2>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Filtro por fecha -->
<div class="card mb-3">
  <div class="card-body">
    <form method="GET" action="<?= BASE_URL ?>/admin/boletas"
          class="d-flex gap-2 align-center" style="flex-wrap:wrap">
      <div>
        <label class="form-label">Desde</label>
        <input type="date" name="desde" class="form-control"
               value="<?= htmlspecialchars($desde) ?>">
      </div>
      <div>
        <label class="form-label">Hasta</label>
        <input type="date" name="hasta" class="form-control"
               value="<?= htmlspecialchars($hasta) ?>">
      </div>
      <div style="align-self:flex-end">
        <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
      </div>
      <div style="align-self:flex-end">
        <a href="<?= BASE_URL ?>/admin/boletas" class="btn btn-gris">
          Mes actual
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Resumen -->
<div class="grid g3 mb-3">
  <div class="stat-card">
    <div class="stat-ico s-azul">🧾</div>
    <div class="stat-info">
      <p>Boletas emitidas</p>
      <h3><?= count($boletas) ?></h3>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-dorado">💰</div>
    <div class="stat-info">
      <p>Total del período</p>
      <h3><?= precio($total_periodo) ?></h3>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-verde">📅</div>
    <div class="stat-info">
      <p>Rango</p>
      <h3 style="font-size:.9rem">
        <?= date('d/m/Y', strtotime($desde)) ?>
        —
        <?= date('d/m/Y', strtotime($hasta)) ?>
      </h3>
    </div>
  </div>
</div>

<!-- Tabla -->
<div class="card">
  <div class="card-body" style="padding:0">
    <div class="tabla-wrap">
      <table class="tabla">
        <thead>
          <tr>
            <th>Boleta</th><th>Mesa</th><th>Cajero</th>
            <th>Método</th><th>Total</th><th>Fecha</th><th></th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($boletas)): ?>
        <tr>
          <td colspan="7" class="text-center text-gris" style="padding:30px">
            No hay boletas en este período.
          </td>
        </tr>
        <?php endif; ?>
        <?php
          $ml = ['efectivo'=>'💵','yape'=>'📱','plin'=>'📲','tarjeta'=>'💳'];
        ?>
        <?php foreach ($boletas as $b): ?>
        <tr>
          <td>
            <strong>
              <?= htmlspecialchars($b['serie']) ?>-<?= str_pad($b['numero'],5,'0',STR_PAD_LEFT) ?>
            </strong>
          </td>
          <td>Mesa <?= (int)$b['mn'] ?></td>
          <td class="text-gris"><?= htmlspecialchars($b['cajero']) ?></td>
          <td><?= ($ml[$b['metodo_pago']] ?? '') . ' ' . ucfirst($b['metodo_pago']) ?></td>
          <td><strong style="color:var(--azul)"><?= precio((float)$b['total']) ?></strong></td>
          <td class="text-gris" style="font-size:.82rem">
            <?= date('d/m/Y H:i', strtotime($b['created_at'])) ?>
          </td>
          <td>
            <a href="<?= BASE_URL ?>/cajero/boleta?id=<?= $b['id'] ?>"
               class="btn btn-outline btn-sm" target="_blank">Ver</a>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>