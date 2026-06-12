<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<!-- ENCABEZADO -->
<div class="page-header">
  <h2>🐟 Dashboard</h2>
  <div class="d-flex align-center gap-1">
    <span class="text-gris" style="font-size:.82rem">
      <i class="fas fa-calendar"></i> <?= date('d/m/Y · H:i') ?>
    </span>
    <a href="<?= BASE_URL ?>/admin/dashboard" class="btn btn-outline btn-sm">
      <i class="fas fa-rotate-right"></i> Actualizar
    </a>
  </div>
</div>

<!-- STAT CARDS -->
<div class="grid g4 mb-3">
  <div class="stat-card">
    <div class="stat-ico s-dorado"><i class="fas fa-sack-dollar"></i></div>
    <div class="stat-info">
      <p>Ventas de hoy</p>
      <h3><?= precio($ventas_hoy) ?></h3>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-azul"><i class="fas fa-clipboard-list"></i></div>
    <div class="stat-info">
      <p>Pedidos activos</p>
      <h3><?= $pedidos_activos ?></h3>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-verde"><i class="fas fa-border-all"></i></div>
    <div class="stat-info">
      <p>Mesas ocupadas</p>
      <h3><?= $mesas_ocupadas ?>/<?= $mesas_total ?></h3>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-ico s-rojo"><i class="fas fa-receipt"></i></div>
    <div class="stat-info">
      <p>Boletas hoy</p>
      <h3><?= $boletas_hoy ?></h3>
    </div>
  </div>
</div>

<!-- META DEL DÍA -->
<?php if ($meta > 0):
  $pct = min(100, round(($ventas_hoy / $meta) * 100));
?>
<div class="card mb-3">
  <div class="card-body" style="padding:16px 22px">
    <div class="d-flex justify-between align-center mb-1">
      <div class="d-flex align-center gap-1">
        <span style="font-size:1.1rem">🎯</span>
        <strong style="color:var(--azul)">Meta del día</strong>
        <span class="text-gris" style="font-size:.82rem">
          <?= precio($ventas_hoy) ?> / <?= precio($meta) ?>
        </span>
      </div>
      <span class="badge <?= $pct >= 100 ? 'badge-verde' : 'badge-dorado' ?>"
            style="font-size:.85rem;padding:4px 14px">
        <?= $pct ?>%
      </span>
    </div>
    <div class="meta-bg">
      <div class="meta-fill <?= $pct >= 100 ? 'ok' : '' ?>"
           style="width:<?= $pct ?>%"></div>
    </div>
    <?php if ($pct >= 100): ?>
    <p class="text-center mt-1" style="font-size:.85rem;color:#27ae60">
      🎉 ¡Meta alcanzada! ¡Excelente trabajo!
    </p>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="grid g2 mb-3">

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-chart-line"></i> Ventas por hora</h3>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="chartHoras"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-chart-pie"></i> Método de pago</h3>
        </div>
        <div class="card-body">
            <div class="chart-donut-container">
                <canvas id="chartMetodos"></canvas>
            </div>
        </div>
    </div>

</div>

<!-- PEDIDOS ACTIVOS + RESUMEN -->
<div class="grid g2">
  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-fire"></i> Pedidos activos</h3>
    </div>
    <div class="card-body" style="padding:0">
      <?php if (empty($recientes)): ?>
        <p class="text-center text-gris" style="padding:28px;font-size:.85rem">
          Sin pedidos activos ahora mismo
        </p>
      <?php else: ?>
      <table class="tabla">
        <thead>
          <tr>
            <th>#</th><th>Mesa</th><th>Mesero</th>
            <th>Estado</th><th>Total</th><th>Tiempo</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $estados = [
            'pendiente' => ['badge-gris',  'Pendiente'],
            'en_cocina' => ['badge-dorado','En cocina'],
            'listo'     => ['badge-verde', 'Listo'],
            'entregado' => ['badge-azul',  'Entregado'],
          ];
        ?>
        <?php foreach ($recientes as $p):
          $e = $estados[$p['estado']] ?? ['badge-gris', $p['estado']];
        ?>
        <tr>
          <td><strong>#<?= $p['id'] ?></strong></td>
          <td>Mesa <?= $p['mn'] ?></td>
          <td><?= htmlspecialchars($p['mesero']) ?></td>
          <td><span class="badge <?= $e[0] ?>"><?= $e[1] ?></span></td>
          <td><strong><?= precio($p['total']) ?></strong></td>
          <td class="text-gris" style="font-size:.8rem">
            <?= tiempo_desde($p['created_at']) ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h3><i class="fas fa-star"></i> Resumen del día</h3>
    </div>
    <div class="card-body">

      <?php if ($plato_top): ?>
      <div class="d-flex align-center gap-2 mb-3"
           style="background:var(--crema);border-radius:10px;padding:14px">
        <span style="font-size:1.8rem">🏆</span>
        <div>
          <p style="font-size:.75rem;color:var(--gris)">Plato más pedido hoy</p>
          <strong style="color:var(--azul)">
            <?= htmlspecialchars($plato_top['nombre']) ?>
          </strong>
          <span class="badge badge-dorado" style="margin-left:6px">
            <?= $plato_top['total'] ?> pedidos
          </span>
        </div>
      </div>
      <?php endif; ?>

      <?php
        $lbl = ['efectivo'=>'💵 Efectivo','yape'=>'📱 Yape',
                'plin'=>'📲 Plin','tarjeta'=>'💳 Tarjeta'];
      ?>
      <?php foreach ($ventas_metodo as $vm): ?>
      <div class="d-flex justify-between align-center"
           style="padding:8px 0;border-bottom:1px solid var(--crema-dk)">
        <span style="font-size:.88rem">
          <?= $lbl[$vm['metodo_pago']] ?? $vm['metodo_pago'] ?>
        </span>
        <strong style="color:var(--azul)"><?= precio($vm['total']) ?></strong>
      </div>
      <?php endforeach; ?>

      <?php if (empty($ventas_metodo)): ?>
      <p class="text-center text-gris" style="padding:16px;font-size:.85rem">
        Sin ventas registradas hoy
      </p>
      <?php endif; ?>

      <div class="mt-3">
        <a href="<?= BASE_URL ?>/admin/config" class="btn btn-outline btn-sm btn-block">
          <i class="fas fa-bullseye"></i> Configurar meta del día
        </a>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPTS GRÁFICAS -->
<script>
// Gráfica ventas por hora
const horasData = <?= json_encode($ventas_hora) ?>;
const horas  = Array.from({length:12}, (_,i) => i + 8);
const totales = horas.map(h => {
  const r = horasData.find(x => +x.hora === h);
  return r ? parseFloat(r.total) : 0;
});
new Chart(document.getElementById('chartHoras'), {
  type: 'bar',
  data: {
    labels: horas.map(h => `${h}:00`),
    datasets: [{
      label: 'Ventas (S/.)',
      data: totales,
      backgroundColor: 'rgba(26,60,94,.75)',
      borderRadius: 6
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true,
      ticks: { callback: v => 'S/.' + v }
    }}
  }
});

// Gráfica métodos de pago
const metodosData = <?= json_encode($ventas_metodo) ?>;
if (metodosData.length > 0) {
  const labels = metodosData.map(m =>
    ({efectivo:'Efectivo',yape:'Yape',plin:'Plin',tarjeta:'Tarjeta'}[m.metodo_pago] || m.metodo_pago)
  );
  const valores = metodosData.map(m => parseFloat(m.total));
  new Chart(document.getElementById('chartMetodos'), {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: valores,
        backgroundColor: ['#1A3C5E','#E8A020','#27AE60','#C0392B'],
        borderWidth: 2,
        borderColor: '#fff'
      }]
    },
    options: {
    responsive: true,
    maintainAspectRatio: false
}
  });
} else {
  document.getElementById('chartMetodos').parentElement.innerHTML =
    '<p class="text-center text-gris" style="padding:30px;font-size:.85rem">Sin ventas hoy</p>';
}

// Auto-refresh cada 30 segundos
setTimeout(() => location.reload(), 30000);
</script>