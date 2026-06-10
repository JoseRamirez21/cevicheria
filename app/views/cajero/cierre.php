<?php
/** @var array $mesas_atendidas */
/** @var array $totales */
/** @var array $plato_top */
/** @var array $ya_cerrada */
/** @var array $total_gral */

?><?php requerir_rol(ROL_CAJERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>📊 Cierre de Caja</h2>
  <span class="text-gris" style="font-size:.82rem"><?= date('d/m/Y') ?></span>
</div>

<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="grid g2">

  <!-- Resumen del día -->
  <div class="card">
    <div class="card-header"><h3>💰 Resumen del día</h3></div>
    <div class="card-body">

      <?php
        $metodos_lbl = [
          'efectivo' => ['💵','Efectivo'],
          'yape'     => ['📱','Yape'],
          'plin'     => ['📲','Plin'],
          'tarjeta'  => ['💳','Tarjeta'],
        ];
      ?>
      <?php foreach ($metodos_lbl as $key => [$ico,$lbl]): ?>
      <div style="display:flex;justify-content:space-between;align-items:center;
                  padding:12px 0;border-bottom:1px solid var(--crema-dk)">
        <span style="font-size:.9rem"><?= $ico ?> <?= $lbl ?></span>
        <strong style="font-size:1.1rem;color:var(--azul)">
          <?= precio($totales[$key]) ?>
        </strong>
      </div>
      <?php endforeach; ?>

      <div style="display:flex;justify-content:space-between;align-items:center;
                  padding:16px 0;margin-top:4px">
        <strong style="font-size:1rem">TOTAL GENERAL</strong>
        <strong style="font-size:1.5rem;color:var(--azul)"><?= precio($total_gral) ?></strong>
      </div>

      <div style="background:var(--crema);border-radius:10px;padding:14px;margin-top:8px">
        <div style="display:flex;justify-content:space-between;font-size:.85rem;margin-bottom:6px">
          <span class="text-gris">Mesas atendidas</span>
          <strong><?= $mesas_atendidas ?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:.85rem;margin-bottom:6px">
          <span class="text-gris">Boletas emitidas</span>
          <strong><?= $boletas_count ?></strong>
        </div>
        <?php if ($plato_top): ?>
        <div style="display:flex;justify-content:space-between;font-size:.85rem">
          <span class="text-gris">Plato top del día</span>
          <strong style="color:var(--dorado)">🏆 <?= htmlspecialchars($plato_top['nombre']) ?></strong>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Formulario cierre -->
  <div class="card">
    <div class="card-header"><h3>🔒 Cerrar caja</h3></div>
    <div class="card-body">
      <?php if ($ya_cerrada): ?>
        <div class="alert alert-success">
          ✅ La caja del día de hoy ya fue cerrada.
        </div>
        <a href="<?= BASE_URL ?>/cajero/boletas" class="btn btn-outline btn-block">
          Ver boletas del día
        </a>
      <?php else: ?>
        <p class="text-gris" style="font-size:.85rem;margin-bottom:16px">
          Al cerrar la caja se registra el resumen del día.
          Esta acción no elimina ningún dato.
        </p>
        <form method="POST" action="<?= BASE_URL ?>/cajero/cierre_guardar">
          <div class="form-group">
            <label class="form-label">Observaciones (opcional)</label>
            <textarea name="observaciones" class="form-control" rows="3"
                      placeholder="Notas del día, diferencias, etc."></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-block"
                  onclick="return confirm('¿Confirmar cierre de caja del día?')">
            🔒 Cerrar caja del día
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>