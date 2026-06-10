<?php
/** @var array $mesa */
/** @var array $categorias  */
/** @var array $promo     */
/** @var array $platos  */
?><?php requerir_rol(ROL_MESERO, ROL_ADMIN); ?>

<div class="page-header">
  <h2>🍽️ Mesa <?= $mesa['numero'] ?></h2>
  <a href="<?= BASE_URL ?>/mesero/mesas" class="btn btn-gris btn-sm">← Volver</a>
</div>

<?php if ($promo): ?>
<div style="background:linear-gradient(135deg,var(--rojo),#e74c3c);color:#fff;
            border-radius:10px;padding:12px 18px;margin-bottom:16px;
            display:flex;align-items:center;gap:12px">
  <span style="font-size:1.5rem">🔥</span>
  <div>
    <strong>Promoción del día:</strong>
    <?= htmlspecialchars($promo['pnom']) ?> —
    <strong><?= precio((float)$promo['precio_promo']) ?></strong>
    <span style="opacity:.8;font-size:.82rem;margin-left:6px">
      <?= htmlspecialchars($promo['descripcion']) ?>
    </span>
  </div>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">

  <!-- CARTA -->
  <div>
    <!-- Filtro categorías -->
    <div class="d-flex gap-1 mb-2" style="flex-wrap:wrap">
      <button class="btn btn-sm btn-primary" onclick="filtrarCat('todos')">Todos</button>
      <?php foreach ($categorias as $cat): ?>
      <button class="btn btn-sm btn-outline" onclick="filtrarCat('cat<?= $cat['id'] ?>')">
        <?= htmlspecialchars($cat['nombre']) ?>
      </button>
      <?php endforeach; ?>
    </div>

    <!-- Grid platos -->
    <div class="grid g3" id="grid-carta">
    <?php foreach ($platos as $p): ?>
    <div class="card cat<?= $p['categoria_id'] ?>"
         style="cursor:pointer;transition:all .2s"
         onclick="seleccionarPlato(<?= htmlspecialchars(json_encode([
           'id'          => $p['id'],
           'nombre'      => $p['nombre'],
           'precio_base' => $p['precio_base'],
           'foto'        => $p['foto'],
           'variantes'   => $variantes[$p['id']] ?? [],
           'opciones'    => $opciones[$p['id']]  ?? [],
         ]), ENT_QUOTES) ?>)">

      <!-- Foto -->
      <div style="height:100px;background:var(--crema-dk);border-radius:12px 12px 0 0;
                  overflow:hidden;display:flex;align-items:center;justify-content:center">
        <?php if (!empty($p['foto'])): ?>
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($p['foto']) ?>"
               style="width:100%;height:100%;object-fit:cover"
               onerror="this.parentElement.innerHTML='<div style=\'font-size:2rem\'>🍽️</div>'">
        <?php else: ?>
          <span style="font-size:2rem">🍽️</span>
        <?php endif; ?>
      </div>

      <div class="card-body" style="padding:10px">
        <p style="font-size:.68rem;color:var(--dorado);font-weight:600;
                  text-transform:uppercase;margin-bottom:2px">
          <?= htmlspecialchars($p['cat_nombre']) ?>
        </p>
        <p style="font-size:.85rem;font-weight:600;margin-bottom:4px">
          <?= htmlspecialchars($p['nombre']) ?>
        </p>
        <strong style="color:var(--azul)"><?= precio((float)$p['precio_base']) ?></strong>
      </div>
    </div>
    <?php endforeach; ?>
    </div>
  </div>

  <!-- PANEL PEDIDO -->
  <div style="position:sticky;top:80px">
    <div class="card">
      <div class="card-header">
        <h3>🧾 Pedido actual</h3>
        <span class="badge badge-azul" id="total-items">0 items</span>
      </div>
      <div id="lista-pedido" style="padding:12px;min-height:80px;max-height:340px;overflow-y:auto">
        <p class="text-gris text-center" id="pedido-vacio" style="padding:20px;font-size:.85rem">
          Selecciona platos de la carta
        </p>
      </div>
      <div style="padding:12px;border-top:1px solid var(--crema-dk)">
        <div class="d-flex justify-between fw-600 mb-2">
          <span>Total:</span>
          <span id="total-precio" style="color:var(--azul)">S/. 0.00</span>
        </div>
        <div class="form-group">
          <label class="form-label">Nota interna</label>
          <textarea id="nota-interna" class="form-control" rows="2"
                    placeholder="Mesa VIP, cliente con alergia..."></textarea>
        </div>
        <button class="btn btn-primary btn-block" onclick="enviarPedido()"
                id="btn-enviar" disabled>
          🚀 Enviar a cocina
        </button>
      </div>
    </div>

    <?php if (!empty($items_activos)): ?>
    <div class="card mt-2">
      <div class="card-header">
        <h3>📋 Ya en cocina</h3>
      </div>
      <div style="padding:12px">
        <?php foreach ($items_activos as $it): ?>
        <div style="display:flex;justify-content:space-between;padding:6px 0;
                    border-bottom:1px dashed var(--crema-dk);font-size:.85rem">
          <span>
            <?= $it['cantidad'] ?>x <?= htmlspecialchars($it['pnom']) ?>
            <?php if ($it['perso']): ?>
              <br><small class="text-gris"><?= htmlspecialchars($it['perso']) ?></small>
            <?php endif; ?>
          </span>
          <?php
            $est_col = ['pendiente'=>'badge-gris','en_preparacion'=>'badge-dorado',
                        'listo'=>'badge-verde','entregado'=>'badge-azul'];
          ?>
          <span class="badge <?= $est_col[$it['estado_item']] ?? 'badge-gris' ?>">
            <?= ucfirst(str_replace('_',' ',$it['estado_item'])) ?>
          </span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- MODAL PERSONALIZACIÓN -->
<div class="modal-overlay" id="modal-plato">
  <div class="modal" style="max-width:440px">
    <div class="modal-header">
      <h3 id="mp-titulo">Agregar plato</h3>
      <button class="modal-close" onclick="cerrarModal('modal-plato')">✕</button>
    </div>
    <div class="modal-body">
      <!-- Foto del plato -->
      <div id="mp-foto" style="height:120px;background:var(--crema-dk);border-radius:10px;
                                overflow:hidden;margin-bottom:14px;display:flex;
                                align-items:center;justify-content:center;font-size:2.5rem">
        🍽️
      </div>

      <!-- Variantes -->
      <div id="mp-variantes" style="display:none">
        <label class="form-label">Porción</label>
        <div id="mp-variantes-list" class="d-flex gap-1 mb-2" style="flex-wrap:wrap"></div>
      </div>

      <!-- Cantidad -->
      <div class="form-group">
        <label class="form-label">Cantidad</label>
        <div class="d-flex align-center gap-2">
          <button type="button" class="btn btn-gris btn-sm" onclick="cambiarCantidad(-1)">−</button>
          <span id="mp-cantidad" style="font-size:1.2rem;font-weight:700;min-width:30px;text-align:center">1</span>
          <button type="button" class="btn btn-gris btn-sm" onclick="cambiarCantidad(1)">+</button>
        </div>
      </div>

      <!-- Personalizaciones -->
      <div id="mp-opciones"></div>

    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-plato')">Cancelar</button>
      <button type="button" class="btn btn-primary" onclick="agregarAlPedido()">
        ➕ Agregar al pedido
      </button>
    </div>
  </div>
</div>

<!-- FORM oculto para enviar -->
<form id="form-pedido" method="POST" action="<?= BASE_URL ?>/pedido/confirmar" style="display:none">
  <input type="hidden" name="mesa_id" value="<?= $mesa['id'] ?>">
  <input type="hidden" name="items"   id="input-items">
  <input type="hidden" name="nota"    id="input-nota">
</form>

<script>
// Estado del pedido
let pedido     = [];
let platoActual = null;
let varianteSeleccionada = null;

// ── Seleccionar plato ─────────────────────────────────────────
function seleccionarPlato(p) {
  platoActual = p;
  varianteSeleccionada = null;
  document.getElementById('mp-titulo').textContent = p.nombre;
  document.getElementById('mp-cantidad').textContent = '1';

  // Foto
  const fotoDiv = document.getElementById('mp-foto');
  if (p.foto) {
    fotoDiv.innerHTML = `<img src="<?= BASE_URL ?>/${p.foto}"
      style="width:100%;height:100%;object-fit:cover"
      onerror="this.parentElement.innerHTML='🍽️'">`;
  } else {
    fotoDiv.innerHTML = '🍽️';
  }

  // Variantes
  const vDiv = document.getElementById('mp-variantes');
  const vList = document.getElementById('mp-variantes-list');
  if (p.variantes && p.variantes.length > 0) {
    vDiv.style.display = 'block';
    vList.innerHTML = '';
    p.variantes.forEach((v, i) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn btn-outline btn-sm';
      btn.textContent = v.nombre + ' — S/. ' + parseFloat(v.precio).toFixed(2);
      btn.onclick = () => {
        document.querySelectorAll('#mp-variantes-list .btn').forEach(b => b.classList.remove('btn-primary'));
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-outline');
        varianteSeleccionada = v;
      };
      if (i === 0) {
        btn.classList.add('btn-primary');
        btn.classList.remove('btn-outline');
        varianteSeleccionada = v;
      }
      vList.appendChild(btn);
    });
  } else {
    vDiv.style.display = 'none';
    varianteSeleccionada = null;
  }

  // Opciones personalización
  const opDiv = document.getElementById('mp-opciones');
  opDiv.innerHTML = '';
  if (p.opciones && p.opciones.length > 0) {
    p.opciones.forEach(op => {
      const group = document.createElement('div');
      group.className = 'form-group';
      group.innerHTML = `<label class="form-label">${op.pregunta}</label>`;

      if (op.tipo === 'sino') {
        group.innerHTML += `
          <div class="d-flex gap-2">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.88rem">
              <input type="radio" name="op_${op.id}" value="Sí" style="accent-color:var(--azul)"> Sí
            </label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.88rem">
              <input type="radio" name="op_${op.id}" value="No" style="accent-color:var(--azul)" checked> No
            </label>
          </div>`;
      } else if (op.tipo === 'lista' && op.valores) {
        const vals = op.valores.split('||');
        let opts = vals.map(v => `<option value="${v}">${v}</option>`).join('');
        group.innerHTML += `<select name="op_${op.id}" class="form-control">${opts}</select>`;
      } else {
        group.innerHTML += `<input type="text" name="op_${op.id}" class="form-control"
          placeholder="Observación del cliente">`;
      }
      opDiv.appendChild(group);
    });
  }

  abrirModal('modal-plato');
}

// ── Cambiar cantidad ─────────────────────────────────────────
function cambiarCantidad(delta) {
  const el  = document.getElementById('mp-cantidad');
  const val = Math.max(1, parseInt(el.textContent) + delta);
  el.textContent = val;
}

// ── Agregar al pedido ─────────────────────────────────────────
function agregarAlPedido() {
  if (!platoActual) return;

  const cantidad = parseInt(document.getElementById('mp-cantidad').textContent);
  const precio   = varianteSeleccionada
    ? parseFloat(varianteSeleccionada.precio)
    : parseFloat(platoActual.precio_base);

  // Recoger personalizaciones
  const perso = {};
  if (platoActual.opciones) {
    platoActual.opciones.forEach(op => {
      const el = document.querySelector(`[name="op_${op.id}"]`);
      if (el) {
        const val = el.type === 'radio'
          ? document.querySelector(`[name="op_${op.id}"]:checked`)?.value
          : el.value;
        if (val && val.trim()) perso[op.id] = val;
      }
    });
  }

  pedido.push({
    plato_id:    platoActual.id,
    nombre:      platoActual.nombre,
    variante_id: varianteSeleccionada?.id || null,
    variante:    varianteSeleccionada?.nombre || null,
    cantidad,
    precio,
    perso,
  });

  cerrarModal('modal-plato');
  renderPedido();
}

// ── Render del panel pedido ───────────────────────────────────
function renderPedido() {
  const lista = document.getElementById('lista-pedido');
  const vacio = document.getElementById('pedido-vacio');

  if (pedido.length === 0) {
    lista.innerHTML = `<p class="text-gris text-center" style="padding:20px;font-size:.85rem">
      Selecciona platos de la carta</p>`;
    document.getElementById('total-items').textContent = '0 items';
    document.getElementById('total-precio').textContent = 'S/. 0.00';
    document.getElementById('btn-enviar').disabled = true;
    return;
  }

  let total = 0;
  let html  = '';
  pedido.forEach((it, idx) => {
    const sub = it.precio * it.cantidad;
    total += sub;
    const persoTxt = Object.values(it.perso).filter(v=>v&&v!=='No').join(', ');
    html += `
      <div style="display:flex;align-items:flex-start;justify-content:space-between;
                  padding:8px 0;border-bottom:1px dashed var(--crema-dk);font-size:.85rem">
        <div style="flex:1">
          <strong>${it.nombre}</strong>
          ${it.variante ? `<span class="badge badge-gris" style="font-size:.62rem;margin-left:4px">${it.variante}</span>` : ''}
          ${persoTxt ? `<br><small class="text-gris">${persoTxt}</small>` : ''}
          <br>
          <span class="text-gris">${it.cantidad} × S/. ${it.precio.toFixed(2)}</span>
        </div>
        <div style="text-align:right;flex-shrink:0">
          <strong style="color:var(--azul)">S/. ${sub.toFixed(2)}</strong><br>
          <button onclick="quitarItem(${idx})"
                  style="background:none;border:none;cursor:pointer;color:var(--rojo);font-size:.8rem">
            ✕ quitar
          </button>
        </div>
      </div>`;
  });

  lista.innerHTML = html;
  document.getElementById('total-items').textContent = pedido.length + ' items';
  document.getElementById('total-precio').textContent = 'S/. ' + total.toFixed(2);
  document.getElementById('btn-enviar').disabled = false;
}

function quitarItem(idx) {
  pedido.splice(idx, 1);
  renderPedido();
}

// ── Enviar pedido ─────────────────────────────────────────────
function enviarPedido() {
  if (pedido.length === 0) return;
  if (!confirm('¿Enviar pedido a cocina?')) return;

  document.getElementById('input-items').value = JSON.stringify(pedido);
  document.getElementById('input-nota').value  = document.getElementById('nota-interna').value;
  document.getElementById('form-pedido').submit();
}

// ── Filtrar carta ─────────────────────────────────────────────
function filtrarCat(cat) {
  document.querySelectorAll('#grid-carta .card').forEach(c => {
    c.style.display = (cat === 'todos' || c.classList.contains(cat)) ? '' : 'none';
  });
}
</script>