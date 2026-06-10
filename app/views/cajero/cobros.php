<?php requerir_rol(ROL_CAJERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>💰 Cobros</h2>
  <span class="text-gris" style="font-size:.82rem"><?= date('d/m/Y · H:i') ?></span>
</div>

<?php if (empty($mesas)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:60px">
    <div style="font-size:3rem;margin-bottom:12px">🎉</div>
    <h3 style="color:var(--azul);margin-bottom:6px">Sin mesas pendientes</h3>
    <p class="text-gris">No hay mesas listas para cobrar ahora mismo.</p>
  </div>
</div>
<?php else: ?>
<div class="mesa-grid">
<?php foreach ($mesas as $m): ?>
<div class="mesa-card <?= $m['estado'] ?>"
     onclick="window.location='<?= BASE_URL ?>/cajero/ver_cuenta?mesa=<?= $m['id'] ?>'"
     style="cursor:pointer">
  <div class="mesa-num"><?= $m['numero'] ?></div>
  <div class="mesa-lbl"><?= str_replace('_',' ',ucfirst($m['estado'])) ?></div>
  <?php if ($m['total_acum']): ?>
  <div style="margin-top:8px;font-size:1rem;font-weight:700;color:var(--azul)">
    <?= precio((float)$m['total_acum']) ?>
  </div>
  <?php endif; ?>
  <?php if ($m['desde']): ?>
  <div class="mesa-cap">⏱ <?= tiempo_desde($m['desde']) ?></div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>