<?php
/** @var array $items */
/** @var array $mesa */
/** @var array $qr_yape */
/** @var array $qr_plin */

?>
<?php requerir_rol(ROL_CAJERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>🧾 Mesa <?= $mesa['numero'] ?></h2>
  <a href="<?= BASE_URL ?>/cajero/cobros" class="btn btn-gris btn-sm">← Volver</a>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">

  <!-- Detalle consumo -->
  <div class="card">
    <div class="card-header"><h3>Consumo</h3></div>
    <div class="card-body" style="padding:0">
      <table class="tabla">
        <thead>
          <tr><th>Plato</th><th>Notas</th><th>Cant.</th><th>Precio</th><th>Sub.</th></tr>
        </thead>
        <tbody>
        <?php $total_calc = 0; ?>
        <?php foreach ($items as $it):
          $total_calc += (float)$it['subtotal'];
        ?>
        <tr>
          <td><strong><?= htmlspecialchars($it['pnom']) ?></strong></td>
          <td class="text-gris" style="font-size:.8rem">
            <?= htmlspecialchars($it['perso'] ?: '—') ?>
          </td>
          <td><?= $it['cantidad'] ?></td>
          <td><?= precio((float)$it['precio_unit']) ?></td>
          <td><strong><?= precio((float)$it['subtotal']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div style="padding:14px 22px;text-align:right;border-top:1px solid var(--crema-dk)">
      <span style="font-size:1.3rem;font-weight:700;color:var(--azul)">
        Total: <?= precio($total) ?>
      </span>
    </div>
  </div>

  <!-- Panel de cobro -->
  <div style="position:sticky;top:80px">
    <div class="card">
      <div class="card-header"><h3>Método de pago</h3></div>
      <form method="POST" action="<?= BASE_URL ?>/cajero/cobrar" id="form-cobro">
        <div class="modal-body" style="padding:20px">
          <input type="hidden" name="mesa_id" value="<?= $mesa['id'] ?>">

          <!-- Botones método de pago -->
          <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:16px">
            <?php
              $metodos = ['efectivo'=>'💵 Efectivo','yape'=>'📱 Yape',
                          'plin'=>'📲 Plin','tarjeta'=>'💳 Tarjeta'];
            ?>
            <?php foreach ($metodos as $val => $lbl): ?>
            <label style="cursor:pointer">
              <input type="radio" name="metodo_pago" value="<?= $val ?>"
                     <?= $val==='efectivo'?'checked':'' ?>
                     onchange="cambiarMetodo('<?= $val ?>')"
                     style="display:none">
              <div class="metodo-btn <?= $val==='efectivo'?'activo':'' ?>"
                   id="btn-<?= $val ?>"
                   style="border:2px solid var(--borde);border-radius:10px;
                          padding:12px 8px;text-align:center;font-size:.85rem;
                          font-weight:500;transition:.2s;cursor:pointer"
                   onclick="selMetodo('<?= $val ?>')">
                <?= $lbl ?>
              </div>
            </label>
            <?php endforeach; ?>
          </div>

          <!-- Campo vuelto (solo efectivo) -->
          <div id="div-efectivo" class="form-group">
            <label class="form-label">Monto recibido (S/.)</label>
            <input type="number" name="monto_recibido" id="monto-recibido"
                   class="form-control" step="0.50" min="0"
                   placeholder="0.00" oninput="calcVuelto()">
            <div id="div-vuelto" style="margin-top:8px;display:none;
                 background:var(--crema);padding:10px;border-radius:8px;text-align:center">
              <span style="font-size:.82rem;color:var(--gris)">Vuelto:</span>
              <strong id="vuelto-monto" style="color:var(--azul);font-size:1.1rem;margin-left:8px">
                S/. 0.00
              </strong>
            </div>
          </div>

          <!-- QR Yape/Plin -->
          <div id="div-qr" style="display:none;text-align:center">
            <p style="font-size:.85rem;color:var(--gris);margin-bottom:10px">
              Muestra este QR al cliente
            </p>
            <?php if ($qr_yape): ?>
            <div id="qr-yape">
              <img src="<?= BASE_URL ?>/<?= $qr_yape ?>"
                   style="max-width:180px;border-radius:10px;border:2px solid var(--borde)">
            </div>
            <?php endif; ?>
            <?php if ($qr_plin): ?>
            <div id="qr-plin" style="display:none">
              <img src="<?= BASE_URL ?>/<?= $qr_plin ?>"
                   style="max-width:180px;border-radius:10px;border:2px solid var(--borde)">
            </div>
            <?php endif; ?>
            <?php if (!$qr_yape && !$qr_plin): ?>
            <p class="text-gris" style="font-size:.82rem">
              Configura los QR en Configuración del sistema
            </p>
            <?php endif; ?>
          </div>

          <!-- Total grande -->
          <div style="background:var(--azul);color:#fff;border-radius:10px;
                      padding:16px;text-align:center;margin-top:16px">
            <p style="font-size:.78rem;opacity:.7;margin-bottom:4px">Total a cobrar</p>
            <strong style="font-size:1.8rem"><?= precio($total) ?></strong>
          </div>
        </div>

        <div style="padding:14px 20px;border-top:1px solid var(--crema-dk)">
          <button type="submit" class="btn btn-success btn-block btn-lg"
                  onclick="return confirm('¿Confirmar cobro de <?= precio($total) ?>?')">
            ✅ Cobrar y generar boleta
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const totalCobro = <?= $total ?>;

function selMetodo(metodo) {
  document.querySelector(`input[value="${metodo}"]`).checked = true;
  cambiarMetodo(metodo);
}

function cambiarMetodo(metodo) {
  // Reset estilos
  document.querySelectorAll('[id^="btn-"]').forEach(b => {
    b.style.borderColor  = 'var(--borde)';
    b.style.background   = '';
    b.style.color        = '';
  });
  // Activar seleccionado
  const btn = document.getElementById('btn-' + metodo);
  if (btn) {
    btn.style.borderColor = 'var(--azul)';
    btn.style.background  = 'var(--azul)';
    btn.style.color       = '#fff';
  }

  const divEfe = document.getElementById('div-efectivo');
  const divQr  = document.getElementById('div-qr');
  const qrYape = document.getElementById('qr-yape');
  const qrPlin = document.getElementById('qr-plin');

  divEfe.style.display = metodo === 'efectivo' ? 'block' : 'none';
  divQr.style.display  = (metodo === 'yape' || metodo === 'plin') ? 'block' : 'none';

  if (qrYape) qrYape.style.display = metodo === 'yape' ? 'block' : 'none';
  if (qrPlin) qrPlin.style.display = metodo === 'plin' ? 'block' : 'none';
}

function calcVuelto() {
  const recibido = parseFloat(document.getElementById('monto-recibido').value) || 0;
  const divV = document.getElementById('div-vuelto');
  if (recibido > 0) {
    const vuelto = Math.max(0, recibido - totalCobro);
    document.getElementById('vuelto-monto').textContent = 'S/. ' + vuelto.toFixed(2);
    divV.style.display = 'block';
  } else {
    divV.style.display = 'none';
  }
}

// Inicializar
cambiarMetodo('efectivo');
</script>