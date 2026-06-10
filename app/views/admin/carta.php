<?php
/** @var array $categorias */
/** @var array $flash     */
/** @var array $roles     */
/** @var array $platos  */
?>
<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>🍽️ Carta</h2>
  <div class="d-flex gap-1">
    <button class="btn btn-outline btn-sm" onclick="abrirModal('modal-categoria')">
      + Categoría
    </button>
    <button class="btn btn-primary" onclick="nuevoPlato()">
      + Nuevo Plato
    </button>
  </div>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Filtro por categoría -->
<div class="d-flex gap-1 mb-3" style="flex-wrap:wrap">
  <button class="btn btn-sm btn-primary" onclick="filtrar('todos')">Todos</button>
  <?php foreach ($categorias as $cat): ?>
  <button class="btn btn-sm btn-outline" onclick="filtrar('cat-<?= $cat['id'] ?>')">
    <?= htmlspecialchars($cat['nombre']) ?>
  </button>
  <?php endforeach; ?>
</div>

<!-- Grid de platos -->
<div class="grid g4" id="grid-platos">
<?php foreach ($platos as $p): ?>
<div class="card cat-<?= $p['categoria_id'] ?>" style="<?= !$p['activo']?'opacity:.55':'' ?>">

  <!-- Foto -->
  <div style="height:130px;background:var(--crema-dk);position:relative;overflow:hidden;border-radius:12px 12px 0 0">
    <?php if (!empty($p['foto'])): ?>
      <img src="<?= BASE_URL ?>/<?= htmlspecialchars($p['foto']) ?>"
           style="width:100%;height:100%;object-fit:cover"
           onerror="this.parentElement.innerHTML='<div style=\'display:flex;align-items:center;justify-content:center;height:100%;font-size:2.5rem\'>🍽️</div>'">
    <?php else: ?>
      <div style="display:flex;align-items:center;justify-content:center;height:100%;font-size:2.5rem">🍽️</div>
    <?php endif; ?>
    <!-- Badges -->
    <div style="position:absolute;top:8px;left:8px;display:flex;gap:4px;flex-wrap:wrap">
      <?php if ($p['es_especial']): ?>
        <span class="badge badge-rojo" style="font-size:.62rem">🔥 Especial</span>
      <?php endif; ?>
      <?php if (!$p['activo']): ?>
        <span class="badge badge-gris" style="font-size:.62rem">Inactivo</span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Info -->
  <div class="card-body" style="padding:12px">
    <div style="font-size:.68rem;color:var(--dorado);font-weight:600;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px">
      <?= htmlspecialchars($p['cat_nombre']) ?>
    </div>
    <h4 style="font-size:.9rem;margin-bottom:4px;color:var(--texto)">
      <?= htmlspecialchars($p['nombre']) ?>
    </h4>
    <p style="font-size:.75rem;color:var(--gris);line-height:1.4;margin-bottom:8px;
              display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
      <?= htmlspecialchars($p['descripcion'] ?: '—') ?>
    </p>
    <div class="d-flex justify-between align-center">
      <strong style="color:var(--azul);font-size:1rem"><?= precio((float)$p['precio_base']) ?></strong>
      <span class="badge badge-gris" style="font-size:.65rem">
        <?= (int)$p['veces_pedido'] ?> pedidos
      </span>
    </div>
  </div>

  <!-- Acciones -->
  <div style="padding:8px 12px;border-top:1px solid var(--crema-dk);display:flex;gap:6px">
    <button class="btn btn-outline btn-sm" style="flex:1"
            onclick='editarPlato(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)'>
      ✏️ Editar
    </button>
    <a href="<?= BASE_URL ?>/admin/plato_toggle?id=<?= $p['id'] ?>"
   class="btn btn-sm <?= $p['activo'] ? 'btn-danger' : 'btn-success' ?>"
   onclick="return confirm('¿Cambiar estado del plato?')"
   title="<?= $p['activo'] ? 'Desactivar' : 'Activar' ?>">
  <?php if ($p['activo']): ?>
    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <polyline points="3 6 5 6 21 6"></polyline>
      <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
      <path d="M10 11v6"></path><path d="M14 11v6"></path>
      <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
    </svg>
  <?php else: ?>
    ✅
  <?php endif; ?>
</a>
  </div>
</div>
<?php endforeach; ?>

<?php if (empty($platos)): ?>
<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--gris)">
  No hay platos registrados aún.
</div>
<?php endif; ?>
</div>

<!-- ── MODAL PLATO ── -->
<div class="modal-overlay" id="modal-plato">
  <div class="modal" style="max-width:560px">
    <div class="modal-header">
      <h3 id="modal-plato-titulo">Nuevo Plato</h3>
      <button class="modal-close" onclick="cerrarModal('modal-plato')">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/plato_guardar" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="id" id="p-id" value="0">

        <div class="grid g2">
          <div class="form-group">
            <label class="form-label">Nombre del plato</label>
            <input type="text" name="nombre" id="p-nombre" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Categoría</label>
            <select name="categoria_id" id="p-cat" class="form-control">
              <?php foreach ($categorias as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Descripción</label>
          <textarea name="descripcion" id="p-desc" class="form-control" rows="2"></textarea>
        </div>

        <div class="grid g2">
          <div class="form-group">
            <label class="form-label">Precio base (S/.)</label>
            <input type="number" name="precio_base" id="p-precio"
                   class="form-control" step="0.50" min="0" required>
          </div>
          <div class="form-group">
            <label class="form-label">Foto del plato</label>
            <input type="file" name="foto" id="p-foto"
                   class="form-control" accept="image/*">
          </div>
        </div>

        <div class="d-flex gap-3 mt-1">
          <label style="display:flex;align-items:center;gap:7px;cursor:pointer;font-size:.88rem">
            <input type="checkbox" name="activo" id="p-activo" value="1" checked
                   style="width:16px;height:16px;accent-color:var(--azul)">
            Plato activo
          </label>
          <label style="display:flex;align-items:center;gap:7px;cursor:pointer;font-size:.88rem">
            <input type="checkbox" name="es_especial" id="p-especial" value="1"
                   style="width:16px;height:16px;accent-color:var(--rojo)">
            🔥 Especial del día
          </label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-plato')">Cancelar</button>
        <button type="submit" class="btn btn-primary">💾 Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- ── MODAL CATEGORÍA ── -->
<div class="modal-overlay" id="modal-categoria">
  <div class="modal" style="max-width:380px">
    <div class="modal-header">
      <h3>Nueva Categoría</h3>
      <button class="modal-close" onclick="cerrarModal('modal-categoria')">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/categoria_guardar">
      <div class="modal-body">
        <input type="hidden" name="id" value="0">
        <div class="form-group">
          <label class="form-label">Nombre</label>
          <input type="text" name="nombre" class="form-control"
                 required placeholder="Ej: Ensaladas">
        </div>
        <div class="form-group">
          <label class="form-label">Orden</label>
          <input type="number" name="orden" class="form-control"
                 value="<?= count($categorias) + 1 ?>" min="1">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-categoria')">Cancelar</button>
        <button type="submit" class="btn btn-primary">💾 Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
function nuevoPlato() {
  document.getElementById('p-id').value             = 0;
  document.getElementById('p-nombre').value         = '';
  document.getElementById('p-desc').value           = '';
  document.getElementById('p-precio').value         = '';
  document.getElementById('p-activo').checked       = true;
  document.getElementById('p-especial').checked     = false;
  document.getElementById('modal-plato-titulo').textContent = 'Nuevo Plato';
  abrirModal('modal-plato');
}

function editarPlato(p) {
  document.getElementById('p-id').value             = p.id;
  document.getElementById('p-nombre').value         = p.nombre;
  document.getElementById('p-desc').value           = p.descripcion || '';
  document.getElementById('p-precio').value         = p.precio_base;
  document.getElementById('p-cat').value            = p.categoria_id;
  document.getElementById('p-activo').checked       = p.activo == 1;
  document.getElementById('p-especial').checked     = p.es_especial == 1;
  document.getElementById('modal-plato-titulo').textContent = 'Editar: ' + p.nombre;
  abrirModal('modal-plato');
}

function filtrar(cat) {
  document.querySelectorAll('#grid-platos .card').forEach(c => {
    c.style.display = (cat === 'todos' || c.classList.contains(cat)) ? '' : 'none';
  });
}
</script>
