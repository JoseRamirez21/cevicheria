<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>🍽️ <?= htmlspecialchars($plato['nombre']) ?></h2>
  <a href="<?= BASE_URL ?>/admin/carta" class="btn btn-gris btn-sm">← Volver a carta</a>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Info del plato -->
<div class="card mb-3">
  <div class="card-body">
    <div class="d-flex gap-3 align-center">
      <!-- Foto -->
      <div style="width:100px;height:100px;border-radius:12px;overflow:hidden;
                  background:var(--crema-dk);flex-shrink:0;display:flex;
                  align-items:center;justify-content:center;font-size:2.5rem">
        <?php if ($plato['foto']): ?>
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($plato['foto']) ?>"
               style="width:100%;height:100%;object-fit:cover"
               onerror="this.parentElement.innerHTML='🍽️'">
        <?php else: ?>
          🍽️
        <?php endif; ?>
      </div>
      <!-- Info -->
      <div>
        <span class="badge badge-dorado mb-1"><?= htmlspecialchars($plato['cat_nombre']) ?></span>
        <h3 style="color:var(--azul);margin-bottom:4px"><?= htmlspecialchars($plato['nombre']) ?></h3>
        <p class="text-gris" style="font-size:.85rem;margin-bottom:6px">
          <?= htmlspecialchars($plato['descripcion'] ?: '—') ?>
        </p>
        <strong style="color:var(--azul);font-size:1.1rem"><?= precio((float)$plato['precio_base']) ?></strong>
        <?php if ($plato['es_especial']): ?>
          <span class="badge badge-rojo" style="margin-left:8px">🔥 Especial</span>
        <?php endif; ?>
        <?php if (!$plato['activo']): ?>
          <span class="badge badge-gris" style="margin-left:8px">Inactivo</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="grid g2">

  <!-- VARIANTES DE PORCIÓN -->
  <div>
    <div class="card">
      <div class="card-header">
        <h3>🥣 Variantes de porción</h3>
        <button class="btn btn-primary btn-sm" onclick="abrirModal('modal-variante')">
          + Agregar
        </button>
      </div>
      <div class="card-body" style="padding:0">
        <?php if (empty($variantes)): ?>
        <p class="text-center text-gris" style="padding:24px;font-size:.85rem">
          Sin variantes — usa el precio base del plato.
        </p>
        <?php else: ?>
        <table class="tabla">
          <thead><tr><th>Porción</th><th>Precio</th><th>Estado</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($variantes as $v): ?>
          <tr>
            <td><strong><?= htmlspecialchars($v['nombre']) ?></strong></td>
            <td><?= precio((float)$v['precio']) ?></td>
            <td>
              <span class="badge <?= $v['activa']?'badge-verde':'badge-gris' ?>">
                <?= $v['activa']?'Activa':'Inactiva' ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn btn-outline btn-sm"
                        onclick='editarVariante(<?= htmlspecialchars(json_encode($v),ENT_QUOTES) ?>)'>
                  ✏️
                </button>
                <a href="<?= BASE_URL ?>/admin/variante_eliminar?id=<?= $v['id'] ?>&plato=<?= $plato['id'] ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('¿Eliminar esta variante?')">
                  🗑️
                </a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

    <!-- MODAL VARIANTE -->
    <div class="modal-overlay" id="modal-variante">
      <div class="modal" style="max-width:380px">
        <div class="modal-header">
          <h3 id="modal-var-titulo">Nueva Variante</h3>
          <button class="modal-close" onclick="cerrarModal('modal-variante')">✕</button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>/admin/variante_guardar">
          <div class="modal-body">
            <input type="hidden" name="id"       id="v-id"    value="0">
            <input type="hidden" name="plato_id" value="<?= $plato['id'] ?>">
            <div class="form-group">
              <label class="form-label">Nombre de la porción</label>
              <input type="text" name="nombre" id="v-nombre" class="form-control"
                     required placeholder="Personal, Para dos, Familiar...">
            </div>
            <div class="form-group">
              <label class="form-label">Precio (S/.)</label>
              <input type="number" name="precio" id="v-precio"
                     class="form-control" step="0.50" min="0" required>
            </div>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.88rem">
              <input type="checkbox" name="activa" id="v-activa" value="1" checked
                     style="width:16px;height:16px;accent-color:var(--azul)">
              Variante activa
            </label>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-variante')">Cancelar</button>
            <button type="submit" class="btn btn-primary">💾 Guardar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- OPCIONES DE PERSONALIZACIÓN -->
  <div>
    <div class="card">
      <div class="card-header">
        <h3>🎛️ Personalización</h3>
        <button class="btn btn-primary btn-sm" onclick="abrirModal('modal-opcion')">
          + Agregar
        </button>
      </div>
      <div class="card-body" style="padding:0">
        <?php if (empty($opciones)): ?>
        <p class="text-center text-gris" style="padding:24px;font-size:.85rem">
          Sin opciones de personalización.<br>
          <small>Ej: ¿Picante? ¿Con cebolla?</small>
        </p>
        <?php else: ?>
        <table class="tabla">
          <thead><tr><th>Pregunta</th><th>Tipo</th><th>Opciones</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($opciones as $op): ?>
          <tr>
            <td><strong><?= htmlspecialchars($op['pregunta']) ?></strong></td>
            <td>
              <?php
                $tipos = ['sino'=>'Sí/No','lista'=>'Lista','texto'=>'Texto libre'];
              ?>
              <span class="badge badge-azul"><?= $tipos[$op['tipo']] ?? $op['tipo'] ?></span>
            </td>
            <td class="text-gris" style="font-size:.8rem">
              <?= $op['valores'] ? htmlspecialchars(str_replace(',',', ',$op['valores'])) : '—' ?>
            </td>
            <td>
              <a href="<?= BASE_URL ?>/admin/opcion_eliminar?id=<?= $op['id'] ?>&plato=<?= $plato['id'] ?>"
                 class="btn btn-danger btn-sm"
                 onclick="return confirm('¿Eliminar esta opción?')">
                🗑️
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

    <!-- MODAL OPCIÓN -->
    <div class="modal-overlay" id="modal-opcion">
      <div class="modal" style="max-width:420px">
        <div class="modal-header">
          <h3>Nueva Opción de Personalización</h3>
          <button class="modal-close" onclick="cerrarModal('modal-opcion')">✕</button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>/admin/opcion_guardar">
          <div class="modal-body">
            <input type="hidden" name="id"       value="0">
            <input type="hidden" name="plato_id" value="<?= $plato['id'] ?>">

            <div class="form-group">
              <label class="form-label">Pregunta al cliente</label>
              <input type="text" name="pregunta" class="form-control"
                     required placeholder="¿Con picante? ¿Sin cebolla?">
            </div>
            <div class="form-group">
              <label class="form-label">Tipo de respuesta</label>
              <select name="tipo" id="op-tipo" class="form-control" onchange="toggleTipo()">
                <option value="sino">Sí / No</option>
                <option value="lista">Lista de opciones</option>
                <option value="texto">Texto libre</option>
              </select>
            </div>
            <div class="form-group" id="div-valores" style="display:none">
              <label class="form-label">Opciones (separadas por coma)</label>
              <input type="text" name="valores" id="op-valores" class="form-control"
                     placeholder="Poco,Normal,Bastante">
              <small class="text-gris">Ej: para nivel de picante: Poco,Normal,Bastante</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-opcion')">Cancelar</button>
            <button type="submit" class="btn btn-primary">💾 Guardar</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function editarVariante(v) {
  document.getElementById('v-id').value     = v.id;
  document.getElementById('v-nombre').value = v.nombre;
  document.getElementById('v-precio').value = v.precio;
  document.getElementById('v-activa').checked = v.activa == 1;
  document.getElementById('modal-var-titulo').textContent = 'Editar Variante';
  abrirModal('modal-variante');
}

function toggleTipo() {
  const tipo = document.getElementById('op-tipo').value;
  document.getElementById('div-valores').style.display = tipo === 'lista' ? 'block' : 'none';
}
</script>