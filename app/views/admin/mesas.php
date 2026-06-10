<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>🪑 Mesas</h2>
  <button class="btn btn-primary" onclick="nuevaMesa()">
    + Nueva Mesa
  </button>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Leyenda -->
<div class="d-flex gap-2 mb-3" style="flex-wrap:wrap">
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:12px;height:12px;border-radius:50%;background:#27ae60;display:inline-block"></span> Libre
  </span>
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:12px;height:12px;border-radius:50%;background:var(--rojo);display:inline-block"></span> Ocupada
  </span>
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:12px;height:12px;border-radius:50%;background:#f39c12;display:inline-block"></span> Por cobrar
  </span>
  <span style="font-size:.82rem;color:var(--gris);display:flex;align-items:center;gap:5px">
    <span style="width:12px;height:12px;border-radius:50%;background:#2980b9;display:inline-block"></span> Reservada
  </span>
</div>

<!-- Grid mesas -->
<div class="mesa-grid">
<?php foreach ($mesas as $m): ?>
<div class="mesa-card <?= $m['estado'] ?>"
     style="<?= !$m['activa'] ? 'opacity:.5' : '' ?>"
     onclick="editarMesa(<?= htmlspecialchars(json_encode($m)) ?>)"
     title="Clic para editar">
  <div class="mesa-num"><?= $m['numero'] ?></div>
  <div class="mesa-lbl"><?= str_replace('_',' ', ucfirst($m['estado'])) ?></div>
  <div class="mesa-cap"><?= $m['capacidad'] ?> personas</div>
  <?php if (!$m['activa']): ?>
    <div style="margin-top:6px">
      <span class="badge badge-gris" style="font-size:.62rem">Inactiva</span>
    </div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
</div>

<!-- MODAL MESA -->
<div class="modal-overlay" id="modal-mesa">
  <div class="modal" style="max-width:380px">
    <div class="modal-header">
      <h3 id="modal-mesa-titulo">Nueva Mesa</h3>
      <button class="modal-close" onclick="cerrarModal('modal-mesa')">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/mesa_guardar">
      <div class="modal-body">
        <input type="hidden" name="id" id="m-id" value="0">

        <div class="form-group">
          <label class="form-label">Número de mesa</label>
          <input type="number" name="numero" id="m-numero"
                 class="form-control" min="1" max="99" required>
        </div>

        <div class="form-group">
          <label class="form-label">Capacidad</label>
          <select name="capacidad" id="m-cap" class="form-control">
            <option value="2">2 personas</option>
            <option value="4" selected>4 personas</option>
            <option value="6">6 personas</option>
            <option value="8">8 personas</option>
            <option value="10">10 personas</option>
          </select>
        </div>

        <div id="m-extra" style="display:none">
          <div class="sep"></div>
          <a href="#" id="m-toggle-link"
             class="btn btn-danger btn-sm btn-block"
             onclick="return confirm('¿Cambiar estado de la mesa?')">
            Desactivar mesa
          </a>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-gris"
                onclick="cerrarModal('modal-mesa')">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
function nuevaMesa() {
  document.getElementById('m-id').value    = 0;
  document.getElementById('m-numero').value = '';
  document.getElementById('m-cap').value   = '4';
  document.getElementById('m-extra').style.display = 'none';
  document.getElementById('modal-mesa-titulo').textContent = 'Nueva Mesa';
  abrirModal('modal-mesa');
}

function editarMesa(m) {
  document.getElementById('m-id').value     = m.id;
  document.getElementById('m-numero').value = m.numero;
  document.getElementById('m-cap').value    = m.capacidad;
  document.getElementById('modal-mesa-titulo').textContent = 'Mesa ' + m.numero;

  // Mostrar botón activar/desactivar
  const extra = document.getElementById('m-extra');
  const link  = document.getElementById('m-toggle-link');
  extra.style.display = 'block';
  link.href = '<?= BASE_URL ?>/admin/mesa_toggle?id=' + m.id;

  if (m.activa == 1) {
    link.textContent = 'Desactivar mesa';
    link.className   = 'btn btn-danger btn-sm btn-block';
  } else {
    link.textContent = 'Activar mesa';
    link.className   = 'btn btn-success btn-sm btn-block';
  }

  abrirModal('modal-mesa');
}
</script>
