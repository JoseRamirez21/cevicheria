<?php
/** @var array $flash */
/** @var array $cfg */
?><?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>⚙️ Configuración del Sistema</h2>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/admin/config_guardar" enctype="multipart/form-data">

  <div class="grid g2">

    <!-- DATOS DEL NEGOCIO -->
    <div class="card mb-3">
      <div class="card-header"><h3>🏪 Datos del Negocio</h3></div>
      <div class="card-body">
        <div class="form-group">
          <label class="form-label">Nombre del negocio</label>
          <input type="text" name="nombre_negocio" class="form-control"
                 value="<?= htmlspecialchars($cfg['nombre_negocio'] ?: 'Cevichería Huanta') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">RUC</label>
          <input type="text" name="ruc" class="form-control"
                 value="<?= htmlspecialchars($cfg['ruc']) ?>" placeholder="20123456789">
        </div>
        <div class="form-group">
          <label class="form-label">Dirección</label>
          <input type="text" name="direccion" class="form-control"
                 value="<?= htmlspecialchars($cfg['direccion']) ?>"
                 placeholder="Jr. Dos de Mayo 123, Huanta">
        </div>
        <div class="form-group">
          <label class="form-label">Teléfono</label>
          <input type="text" name="telefono" class="form-control"
                 value="<?= htmlspecialchars($cfg['telefono']) ?>" placeholder="966123456">
        </div>
      </div>
    </div>

    <!-- LOGO -->
    <div class="card mb-3">
      <div class="card-header"><h3>🖼️ Logo del Negocio</h3></div>
      <div class="card-body text-center">
        <?php if ($cfg['logo']): ?>
        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['logo']) ?>"
             style="max-width:160px;max-height:160px;border-radius:12px;
                    border:2px solid var(--borde);margin-bottom:14px;
                    object-fit:contain;padding:8px">
        <?php else: ?>
        <div style="width:120px;height:120px;background:var(--crema-dk);
                    border-radius:12px;display:flex;align-items:center;
                    justify-content:center;font-size:2.5rem;margin:0 auto 14px">
          🐟
        </div>
        <?php endif; ?>
        <div class="form-group">
          <label class="form-label">Subir nuevo logo</label>
          <input type="file" name="logo" class="form-control" accept="image/*">
          <p class="text-gris mt-1" style="font-size:.75rem">
            Formatos: JPG, PNG, WEBP. Máx 2MB.
          </p>
        </div>
      </div>
    </div>

    <!-- BOLETA -->
    <div class="card mb-3">
      <div class="card-header"><h3>🧾 Facturación</h3></div>
      <div class="card-body">
        <div class="form-group">
          <label class="form-label">Serie de boleta</label>
          <input type="text" name="serie_boleta" class="form-control"
                 value="<?= htmlspecialchars($cfg['serie_boleta'] ?: 'B001') ?>"
                 placeholder="B001" maxlength="10">
          <p class="text-gris mt-1" style="font-size:.75rem">
            Las boletas se generarán como <?= htmlspecialchars($cfg['serie_boleta'] ?: 'B001') ?>-00001, 00002, etc.
          </p>
        </div>
        <div class="form-group">
          <label class="form-label">🎯 Meta de ventas de hoy (S/.)</label>
          <input type="number" name="meta_dia" class="form-control"
                 value="<?= htmlspecialchars($cfg['meta_dia']) ?>"
                 step="10" min="0" placeholder="500">
          <p class="text-gris mt-1" style="font-size:.75rem">
            Aparece en el dashboard con una barra de progreso.
          </p>
        </div>
      </div>
    </div>

    <!-- TIEMPOS Y SISTEMA -->
    <div class="card mb-3">
      <div class="card-header"><h3>⏱️ Tiempos del Sistema</h3></div>
      <div class="card-body">
        <div class="form-group">
          <label class="form-label">Minutos para alertar mesa demorada</label>
          <input type="number" name="minutos_alerta_mesa" class="form-control"
                 value="<?= htmlspecialchars($cfg['minutos_alerta_mesa'] ?: '20') ?>"
                 min="5" max="60">
          <p class="text-gris mt-1" style="font-size:.75rem">
            Si un pedido tarda más, se muestra en rojo en cocina.
          </p>
        </div>
        <div class="form-group">
          <label class="form-label">Minutos de inactividad para pantalla de reposo</label>
          <input type="number" name="minutos_reposo" class="form-control"
                 value="<?= htmlspecialchars($cfg['minutos_reposo'] ?: '5') ?>"
                 min="1" max="30">
        </div>
        <div class="form-group">
          <label class="form-label">PIN del modo kiosco (4 dígitos)</label>
          <input type="text" name="pin_kiosco" class="form-control"
                 value="<?= htmlspecialchars($cfg['pin_kiosco'] ?: '0000') ?>"
                 maxlength="4" pattern="[0-9]{4}" placeholder="1234">
          <p class="text-gris mt-1" style="font-size:.75rem">
            Necesario para salir del modo pantalla completa (próximamente).
          </p>
        </div>
      </div>
    </div>

  </div>

  <!-- QR DE PAGOS -->
  <div class="card mb-3">
    <div class="card-header"><h3>💳 QR de Pagos Digitales</h3></div>
    <div class="card-body">
      <div class="grid g2">

        <!-- QR Yape -->
        <div style="text-align:center">
          <p style="font-weight:600;color:var(--azul);margin-bottom:10px">📱 Yape</p>
          <?php if ($cfg['qr_yape']): ?>
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['qr_yape']) ?>"
               style="max-width:180px;border-radius:10px;
                      border:2px solid var(--borde);margin-bottom:12px">
          <?php else: ?>
          <div style="width:180px;height:180px;background:var(--crema-dk);
                      border-radius:10px;display:flex;align-items:center;
                      justify-content:center;font-size:2.5rem;margin:0 auto 12px">
            📱
          </div>
          <?php endif; ?>
          <input type="file" name="qr_yape" class="form-control" accept="image/*">
        </div>

        <!-- QR Plin -->
        <div style="text-align:center">
          <p style="font-weight:600;color:var(--azul);margin-bottom:10px">📲 Plin</p>
          <?php if ($cfg['qr_plin']): ?>
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['qr_plin']) ?>"
               style="max-width:180px;border-radius:10px;
                      border:2px solid var(--borde);margin-bottom:12px">
          <?php else: ?>
          <div style="width:180px;height:180px;background:var(--crema-dk);
                      border-radius:10px;display:flex;align-items:center;
                      justify-content:center;font-size:2.5rem;margin:0 auto 12px">
            📲
          </div>
          <?php endif; ?>
          <input type="file" name="qr_plin" class="form-control" accept="image/*">
        </div>

      </div>
      <p class="text-gris mt-2" style="font-size:.78rem;text-align:center">
        Estos QR se mostrarán al cajero al momento de cobrar con Yape o Plin.
      </p>
    </div>
  </div>

  <button type="submit" class="btn btn-primary btn-lg btn-block">
    💾 Guardar toda la configuración
  </button>
</form>