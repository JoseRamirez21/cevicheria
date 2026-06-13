<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>📱 Carta QR</h2>
  <a href="<?= htmlspecialchars($url_carta) ?>" target="_blank"
     class="btn btn-primary btn-sm">
    👁️ Ver carta pública
  </a>
</div>

<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="grid g2 mb-3">

  <!-- QR de la carta -->
  <div class="card">
    <div class="card-header"><h3>📲 Código QR de tu carta</h3></div>
    <div class="card-body text-center">
      <div style="background:#fff;border-radius:12px;padding:16px;
                  display:inline-block;border:2px solid var(--borde);margin-bottom:14px">
        <img src="https://api.qrserver.com/v1/create-qr-code/?data=<?= urlencode($url_carta) ?>&size=200x200&bgcolor=ffffff&color=1A3C5E&margin=10"
             style="display:block;border-radius:8px" alt="QR Carta"
             onerror="this.parentElement.innerHTML='<p style=\'color:var(--gris);font-size:.82rem;padding:20px\'>Sin conexión a internet para generar QR</p>'">
      </div>
      <p class="text-gris" style="font-size:.8rem;margin-bottom:10px">
        Imprime este QR y ponlo en cada mesa
      </p>
      <div style="background:var(--crema);border-radius:8px;padding:10px;
                  font-size:.75rem;color:var(--gris);word-break:break-all;margin-bottom:12px">
        <?= htmlspecialchars($url_carta) ?>
      </div>
      <div class="d-flex gap-1" style="justify-content:center;flex-wrap:wrap">
        <a href="https://api.qrserver.com/v1/create-qr-code/?data=<?= urlencode($url_carta) ?>&size=400x400&bgcolor=ffffff&color=1A3C5E"
           target="_blank" class="btn btn-outline btn-sm">
          📥 Descargar QR grande
        </a>
        <a href="<?= htmlspecialchars($url_carta) ?>" target="_blank"
           class="btn btn-primary btn-sm">
          👁️ Abrir carta
        </a>
      </div>
    </div>
  </div>

  <!-- Resumen de la carta -->
  <div class="card">
    <div class="card-header"><h3>📊 Estado de la carta</h3></div>
    <div class="card-body">
      <div class="grid g2 mb-3">
        <div style="background:var(--crema);border-radius:10px;padding:16px;text-align:center">
          <div style="font-size:2rem;font-weight:700;color:var(--azul)"><?= $total_platos ?></div>
          <div style="font-size:.8rem;color:var(--gris)">Platos activos</div>
        </div>
        <div style="background:var(--crema);border-radius:10px;padding:16px;text-align:center">
          <div style="font-size:2rem;font-weight:700;color:var(--azul)"><?= $total_cats ?></div>
          <div style="font-size:.8rem;color:var(--gris)">Categorías</div>
        </div>
      </div>

      <?php if ($promo_activa): ?>
      <div style="background:#fff8e1;border-radius:10px;padding:14px;
                  border-left:4px solid var(--dorado);margin-bottom:14px">
        <div style="font-size:.75rem;color:var(--gris);margin-bottom:3px">
          🔥 Promoción activa ahora
        </div>
        <strong><?= htmlspecialchars($promo_activa['pnom']) ?></strong>
        <span style="color:var(--rojo);font-weight:700;margin-left:8px">
          S/. <?= number_format((float)$promo_activa['precio_promo'],2) ?>
        </span>
        <br>
        <small class="text-gris"><?= htmlspecialchars($promo_activa['descripcion']) ?></small>
        <div class="mt-2">
          <a href="<?= BASE_URL ?>/admin/promo_desactivar?id=<?= $promo_activa['id'] ?>"
             class="btn btn-danger btn-sm"
             onclick="return confirm('¿Desactivar esta promoción?')">
            Desactivar
          </a>
        </div>
      </div>
      <?php else: ?>
      <div style="background:var(--crema);border-radius:10px;padding:14px;
                  text-align:center;color:var(--gris);font-size:.85rem;margin-bottom:14px">
        Sin promoción activa hoy
      </div>
      <?php endif; ?>

      <!-- QR de pagos -->
      <?php if ($cfg['qr_yape'] || $cfg['qr_plin']): ?>
      <div class="d-flex gap-2" style="justify-content:center">
        <?php if ($cfg['qr_yape']): ?>
        <div style="text-align:center">
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['qr_yape']) ?>"
               style="width:70px;height:70px;border-radius:8px;object-fit:contain">
          <p style="font-size:.7rem;color:var(--gris);margin-top:3px">📱 Yape</p>
        </div>
        <?php endif; ?>
        <?php if ($cfg['qr_plin']): ?>
        <div style="text-align:center">
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['qr_plin']) ?>"
               style="width:70px;height:70px;border-radius:8px;object-fit:contain">
          <p style="font-size:.7rem;color:var(--gris);margin-top:3px">📲 Plin</p>
        </div>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <p style="font-size:.8rem;color:var(--gris);text-align:center">
        <a href="<?= BASE_URL ?>/admin/config">⚙️ Configura los QR de Yape/Plin</a>
      </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- CATEGORÍAS DE LA CARTA -->
<div class="card mb-3">
  <div class="card-header">
    <h3>🍽️ Categorías en la carta</h3>
    <a href="<?= BASE_URL ?>/admin/carta" class="btn btn-outline btn-sm">
      Gestionar carta
    </a>
  </div>
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr><th>Orden</th><th>Categoría</th><th>Platos activos</th><th>Estado</th></tr>
      </thead>
      <tbody>
      <?php foreach ($categorias as $cat): ?>
      <tr>
        <td class="text-gris"><?= $cat['orden'] ?></td>
        <td><strong><?= htmlspecialchars($cat['nombre']) ?></strong></td>
        <td>
          <span class="badge <?= $cat['total_platos']>0?'badge-verde':'badge-rojo' ?>">
            <?= $cat['total_platos'] ?> platos
          </span>
        </td>
        <td>
          <span class="badge <?= $cat['activa']?'badge-verde':'badge-gris' ?>">
            <?= $cat['activa']?'Activa':'Inactiva' ?>
          </span>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- GESTIÓN DE PROMOCIONES -->
<?php
$db       = Database::get();
$promos   = $db->query("
    SELECT pr.*, p.nombre as pnom
    FROM promociones pr
    JOIN platos p ON p.id=pr.plato_id
    ORDER BY pr.created_at DESC LIMIT 10
")->fetchAll();
$platos_activos = $db->query("
    SELECT id, nombre FROM platos WHERE activo=1 ORDER BY nombre
")->fetchAll();
?>

<div class="card">
  <div class="card-header">
    <h3>🔥 Promociones del día</h3>
    <button class="btn btn-primary btn-sm" onclick="abrirModal('modal-promo')">
      + Nueva Promo
    </button>
  </div>
  <div class="card-body" style="padding:0">
    <?php if (empty($promos)): ?>
    <p class="text-center text-gris" style="padding:24px">
      Sin promociones creadas aún.
    </p>
    <?php else: ?>
    <table class="tabla">
      <thead>
        <tr>
          <th>Plato</th><th>Precio promo</th><th>Descripción</th>
          <th>Válida hasta</th><th>Estado</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($promos as $pr): ?>
      <tr>
        <td><strong><?= htmlspecialchars($pr['pnom']) ?></strong></td>
        <td>
          <strong style="color:var(--rojo)">
            S/. <?= number_format((float)$pr['precio_promo'],2) ?>
          </strong>
        </td>
        <td class="text-gris" style="font-size:.82rem">
          <?= htmlspecialchars($pr['descripcion'] ?: '—') ?>
        </td>
        <td class="text-gris" style="font-size:.82rem">
          <?= $pr['fecha_fin'] ? date('d/m/Y',strtotime($pr['fecha_fin'])) : 'Sin límite' ?>
        </td>
        <td>
          <span class="badge <?= $pr['activa']?'badge-verde':'badge-gris' ?>">
            <?= $pr['activa']?'🔥 Activa':'Inactiva' ?>
          </span>
        </td>
        <td>
          <div class="d-flex gap-1">
            <?php if (!$pr['activa']): ?>
            <a href="<?= BASE_URL ?>/admin/promo_toggle?id=<?= $pr['id'] ?>"
               class="btn btn-success btn-sm">Activar</a>
            <?php else: ?>
            <a href="<?= BASE_URL ?>/admin/promo_desactivar?id=<?= $pr['id'] ?>"
               class="btn btn-danger btn-sm">Desactivar</a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<!-- MODAL PROMO -->
<div class="modal-overlay" id="modal-promo">
  <div class="modal" style="max-width:440px">
    <div class="modal-header">
      <h3>Nueva Promoción</h3>
      <button class="modal-close" onclick="cerrarModal('modal-promo')">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/promo_guardar">
      <div class="modal-body">
        <input type="hidden" name="id" value="0">

        <div class="form-group">
          <label class="form-label">Plato en promoción</label>
          <select name="plato_id" class="form-control" required>
            <option value="">— Selecciona un plato —</option>
            <?php foreach ($platos_activos as $pl): ?>
            <option value="<?= $pl['id'] ?>"><?= htmlspecialchars($pl['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="grid g2">
          <div class="form-group">
            <label class="form-label">Precio de promoción (S/.)</label>
            <input type="number" name="precio_promo" class="form-control"
                   step="0.50" min="0" required placeholder="0.00">
          </div>
          <div class="form-group">
            <label class="form-label">Válida hasta (opcional)</label>
            <input type="date" name="fecha_fin" class="form-control"
                   min="<?= date('Y-m-d') ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Descripción corta</label>
          <input type="text" name="descripcion" class="form-control"
                 placeholder="¡Hoy 20% off! Solo por el día del padre...">
        </div>

        <div class="form-group">
          <input type="hidden" name="fecha_inicio" value="<?= date('Y-m-d') ?>">
        </div>

        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.88rem">
          <input type="checkbox" name="activa" value="1" checked
                 style="width:16px;height:16px;accent-color:var(--azul)">
          Activar inmediatamente
          <small class="text-gris">(desactiva otras promos)</small>
        </label>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-promo')">Cancelar</button>
        <button type="submit" class="btn btn-primary">💾 Guardar</button>
      </div>
    </form>
  </div>
</div>