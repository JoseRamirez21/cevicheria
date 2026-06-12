<?php requerir_rol(ROL_ADMIN); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<div class="page-header">
  <h2>📊 Reportes</h2>
  <a href="<?= BASE_URL ?>/admin/reporte_excel?desde=<?= $desde ?>&hasta=<?= $hasta ?>"
     class="btn btn-success btn-sm">
    📥 Exportar Excel (CSV)
  </a>
</div>

<!-- Filtro de fechas -->
<div class="card mb-3">
  <div class="card-body">
    <form method="GET" action="<?= BASE_URL ?>/admin/reportes" class="d-flex gap-2 align-center" style="flex-wrap:wrap">
      <div>
        <label class="form-label">Desde</label>
        <input type="date" name="desde" class="form-control" value="<?= htmlspecialchars($desde) ?>">
      </div>
      <div>
        <label class="form-label">Hasta</label>
        <input type="date" name="hasta" class="form-control" value="<?= htmlspecialchars($hasta) ?>">
      </div>
      <div style="align-self:flex-end">
        <button type="submit" class="btn btn-primary">🔍 Generar</button>
      </div>
      <div style="align-self:flex-end;display:flex;gap:6px">
        <a href="<?= BASE_URL ?>/admin/reportes?desde=<?= date('Y-m-d') ?>&hasta=<?= date('Y-m-d') ?>"
           class="btn btn-outline btn-sm">Hoy</a>
        <a href="<?= BASE_URL ?>/admin/reportes?desde=<?= date('Y-m-d',strtotime('-7 days')) ?>&hasta=<?= date('Y-m-d') ?>"
           class="btn btn-outline btn-sm">7 días</a>
        <a href="<?= BASE_URL ?>/admin/reportes?desde=<?= date('Y-m-01') ?>&hasta=<?= date('Y-m-d') ?>"
           class="btn btn-outline btn-sm">Este mes</a>
      </div>
    </form>
  </div>
</div>

<!-- Stat cards -->
<div class="grid g3 mb-3">
  <div class="stat-card">
    <div class="stat-ico s-dorado">💰</div>
    <div class="stat-info">
      <p>Total vendido</p>
      <h3><?= precio($total_general) ?></h3>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-azul">🧾</div>
    <div class="stat-info">
      <p>Boletas emitidas</p>
      <h3><?= $total_boletas ?></h3>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-verde">🎯</div>
    <div class="stat-info">
      <p>Ticket promedio</p>
      <h3><?= precio($ticket_prom) ?></h3>
    </div>
  </div>
</div>

<!-- Gráfica ventas por día -->
<div class="card mb-3">
  <div class="card-header"><h3>📈 Ventas por día</h3></div>
  <div class="card-body">
    <?php if (empty($ventas_dia)): ?>
    <p class="text-center text-gris" style="padding:30px">Sin datos en este período.</p>
    <?php else: ?>
    <canvas id="chartDias" height="100"></canvas>
    <?php endif; ?>
  </div>
</div>

<div class="grid g2 mb-3">

  <!-- Top platos -->
  <!-- Top Platos -->
<div class="card card-small">
    <div class="card-header">
        <h3>🏆 Top 10 platos más vendidos</h3>
    </div>

    <div class="card-body p-0">
        <?php if (empty($top_platos)): ?>
        <p class="text-center text-gris py-3">Sin datos.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="tabla tabla-top">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Plato</th>
                        <th>Cant.</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($top_platos as $i => $p): ?>
                    <tr>
                        <td>
                            <?php if ($i === 0): ?>🥇
                            <?php elseif ($i === 1): ?>🥈
                            <?php elseif ($i === 2): ?>🥉
                            <?php else: ?><?= $i+1 ?>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                        <td><span class="badge badge-azul"><?= (int)$p['cantidad'] ?></span></td>
                        <td><?= precio((float)$p['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Métodos de Pago -->
<div class="card card-small">
    <div class="card-header">
        <h3>💳 Por método de pago</h3>
    </div>

    <div class="card-body chart-donut-wrap">
        <?php if (empty($ventas_metodo)): ?>
            <p class="text-center text-gris">Sin datos.</p>
        <?php else: ?>
            <canvas id="chartMetodos"></canvas>
        <?php endif; ?>
    </div>
</div>
</div>

<div class="grid g2">

  <!-- Horas pico -->
  <div class="card">
    <div class="card-header"><h3>⏰ Horas pico</h3></div>
    <div class="card-body">
      <?php if (empty($horas_pico)): ?>
      <p class="text-center text-gris" style="padding:24px">Sin datos.</p>
      <?php else: ?>
      <canvas id="chartHoras" height="160"></canvas>
      <?php endif; ?>
    </div>
  </div>

  <!-- Rendimiento meseros -->
  <div class="card">
    <div class="card-header"><h3>👤 Rendimiento por mesero</h3></div>
    <div class="card-body" style="padding:0">
      <?php if (empty($por_mesero)): ?>
      <p class="text-center text-gris" style="padding:24px">Sin datos.</p>
      <?php else: ?>
      <table class="tabla">
        <thead><tr><th>Mesero</th><th>Pedidos</th><th>Total vendido</th></tr></thead>
        <tbody>
        <?php foreach ($por_mesero as $m): ?>
        <tr>
          <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
          <td><span class="badge badge-gris"><?= $m['pedidos'] ?></span></td>
          <td><?= precio((float)$m['total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
<?php if (!empty($ventas_dia)): ?>
// Gráfica ventas por día
new Chart(document.getElementById('chartDias'), {
  type: 'line',
  data: {
    labels: <?= json_encode(array_map(fn($v) => date('d/m', strtotime($v['fecha'])), $ventas_dia)) ?>,
    datasets: [{
      label: 'Ventas (S/.)',
      data: <?= json_encode(array_map(fn($v) => (float)$v['total'], $ventas_dia)) ?>,
      borderColor: '#1A3C5E',
      backgroundColor: 'rgba(26,60,94,.1)',
      fill: true,
      tension: .3,
      pointBackgroundColor: '#E8A020',
      pointRadius: 4,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { callback: v => 'S/.'+v } } }
  }
});
<?php endif; ?>

<?php if (!empty($ventas_metodo)): ?>
// Gráfica métodos de pago
new Chart(document.getElementById('chartMetodos'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_map(fn($m) => ucfirst($m['metodo_pago']), $ventas_metodo)) ?>,
    datasets: [{
      data: <?= json_encode(array_map(fn($m) => (float)$m['total'], $ventas_metodo)) ?>,
      backgroundColor: ['#1A3C5E','#E8A020','#27AE60','#C0392B'],
      borderWidth: 2,
      borderColor: '#fff'
    }]
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
<?php endif; ?>

<?php if (!empty($horas_pico)): ?>
// Gráfica horas pico
const horasData = <?= json_encode($horas_pico) ?>;
const horasLabels = Array.from({length:14}, (_,i) => i + 8); // 8am a 21pm
const horasValues = horasLabels.map(h => {
  const r = horasData.find(x => +x.hora === h);
  return r ? +r.cnt : 0;
});
new Chart(document.getElementById('chartHoras'), {
  type: 'bar',
  data: {
    labels: horasLabels.map(h => h + ':00'),
    datasets: [{
      label: 'Boletas emitidas',
      data: horasValues,
      backgroundColor: '#E8A020',
      borderRadius: 6,
    }]
  },
  options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%'
    }
});
<?php endif; ?>
</script>