<?php
/** @var array $boleta */
/** @var array $cfg */
/** @var array $detalles */

?><?php requerir_rol(ROL_CAJERO, ROL_ADMIN); ?>

<!-- Botones (no se imprimen) -->
<div class="d-flex gap-2 mb-3 no-print">
  <button class="btn btn-primary" onclick="window.print()">🖨️ Imprimir</button>
  <a href="<?= BASE_URL ?>/cajero/cobros" class="btn btn-gris">← Nueva venta</a>
  <a href="<?= BASE_URL ?>/cajero/boletas" class="btn btn-outline">Ver historial</a>
</div>

<!-- BOLETA -->
<div id="boleta" style="max-width:380px;margin:0 auto;background:#fff;
     padding:28px 24px;border-radius:12px;box-shadow:var(--sombra);
     font-family:'Courier New',monospace">

  <!-- Header -->
  <div style="text-align:center;margin-bottom:16px">
    <h2 style="font-family:'Courier New',monospace;font-size:1.1rem;
               font-weight:700;margin-bottom:4px">
      <?= htmlspecialchars($cfg['nombre']) ?>
    </h2>
    <?php if ($cfg['ruc']): ?>
    <p style="font-size:.82rem">RUC: <?= htmlspecialchars($cfg['ruc']) ?></p>
    <?php endif; ?>
    <p style="font-size:.78rem;color:#666"><?= htmlspecialchars($cfg['direccion']) ?></p>
    <?php if ($cfg['telefono']): ?>
    <p style="font-size:.78rem;color:#666">Tel: <?= htmlspecialchars($cfg['telefono']) ?></p>
    <?php endif; ?>
  </div>

  <div style="border-top:1px dashed #ccc;border-bottom:1px dashed #ccc;
              padding:10px 0;margin-bottom:12px;text-align:center">
    <strong style="font-size:1rem">BOLETA DE VENTA</strong><br>
    <span style="font-size:.9rem">
      <?= $boleta['serie'] ?>-<?= str_pad($boleta['numero'],5,'0',STR_PAD_LEFT) ?>
    </span>
  </div>

  <div style="font-size:.8rem;margin-bottom:12px">
    <div style="display:flex;justify-content:space-between">
      <span>Fecha:</span>
      <span><?= date('d/m/Y H:i', strtotime($boleta['created_at'])) ?></span>
    </div>
    <div style="display:flex;justify-content:space-between">
      <span>Mesa:</span>
      <span><?= $boleta['mn'] ?></span>
    </div>
    <div style="display:flex;justify-content:space-between">
      <span>Cajero:</span>
      <span><?= htmlspecialchars($boleta['cajero']) ?></span>
    </div>
  </div>

  <div style="border-top:1px dashed #ccc;padding-top:10px;margin-bottom:10px">
    <div style="display:flex;justify-content:space-between;
                font-size:.75rem;font-weight:700;margin-bottom:6px;color:#666">
      <span>DESCRIPCIÓN</span>
      <div style="display:flex;gap:20px">
        <span>CANT</span><span>P.UNIT</span><span>TOTAL</span>
      </div>
    </div>
    <?php foreach ($detalles as $d): ?>
    <div style="font-size:.82rem;margin-bottom:5px">
      <span><?= htmlspecialchars($d['descripcion']) ?></span>
      <div style="display:flex;justify-content:flex-end;gap:16px">
        <span><?= $d['cantidad'] ?></span>
        <span><?= number_format($d['precio_unit'],2) ?></span>
        <span><?= number_format($d['subtotal'],2) ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div style="border-top:2px solid #333;padding-top:10px">
    <div style="display:flex;justify-content:space-between;font-size:.9rem">
      <strong>TOTAL S/.</strong>
      <strong style="font-size:1.1rem"><?= number_format($boleta['total'],2) ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:.8rem;margin-top:4px;color:#666">
      <span>Método de pago:</span>
      <span><?= ucfirst($boleta['metodo_pago']) ?></span>
    </div>
    <?php if ($boleta['monto_recibido']): ?>
    <div style="display:flex;justify-content:space-between;font-size:.8rem;color:#666">
      <span>Recibido:</span>
      <span>S/. <?= number_format($boleta['monto_recibido'],2) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($boleta['vuelto'] > 0): ?>
    <div style="display:flex;justify-content:space-between;font-size:.8rem;color:#666">
      <span>Vuelto:</span>
      <span>S/. <?= number_format($boleta['vuelto'],2) ?></span>
    </div>
    <?php endif; ?>
  </div>

  <div style="text-align:center;margin-top:16px;font-size:.75rem;color:#999">
    <p>¡Gracias por su visita!</p>
    <p>Vuelva pronto 🐟</p>
  </div>
</div>

<style>
@media print {
  .no-print, .sidebar, .topbar { display:none !important }
  .main-content { margin-left:0 !important }
  .page-content { padding:0 !important }
  #boleta { box-shadow:none !important; border:none !important }
}
</style>