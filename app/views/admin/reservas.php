<?php
/** @var array $fecha */
/** @var array $mesas */
?>
<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>📅 Reservas</h2>
  <button class="btn btn-primary" onclick="nuevaReserva()">
    + Nueva Reserva
  </button>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo']==='success'?'success':'error' ?>">
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<!-- Navegador de fecha -->
<div class="card mb-3">
  <div class="card-body d-flex align-center justify-between" style="flex-wrap:wrap;gap:10px">
    <div class="d-flex align-center gap-2">
      <a href="<?= BASE_URL ?>/admin/reservas?fecha=<?= date('Y-m-d', strtotime($fecha.' -1 day')) ?>"
         class="btn btn-gris btn-sm">← Anterior</a>

      <form method="GET" action="<?= BASE_URL ?>/admin/reservas" style="display:inline">
        <input type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>"
               class="form-control" style="width:auto"
               onchange="this.form.submit()">
      </form>

      <a href="<?= BASE_URL ?>/admin/reservas?fecha=<?= date('Y-m-d', strtotime($fecha.' +1 day')) ?>"
         class="btn btn-gris btn-sm">Siguiente →</a>
    </div>
    <a href="<?= BASE_URL ?>/admin/reservas?fecha=<?= date('Y-m-d') ?>"
       class="btn btn-outline btn-sm">📍 Hoy</a>
  </div>
</div>

<?php if (empty($reservas)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:40px">
    <div style="font-size:2.5rem;margin-bottom:12px">📅</div>
    <p class="text-gris">No hay reservas para <?= date('d/m/Y', strtotime($fecha)) ?>.</p>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr>
          <th>Hora</th><th>Cliente</th><th>Teléfono</th>
          <th>Personas</th><th>Mesa</th><th>Estado</th>
          <th>Creado por</th><th>Acciones</th>
        </tr>
      </thead>
      <tbody>
      <?php
        $eb = ['pendiente'=>'badge-dorado','confirmada'=>'badge-verde',
               'completada'=>'badge-azul','cancelada'=>'badge-rojo'];
      ?>
      <?php foreach ($reservas as $r): ?>
      <tr>
        <td><strong><?= date('H:i', strtotime($r['hora'])) ?></strong></td>
        <td><?= htmlspecialchars($r['cliente_nombre']) ?></td>
        <td class="text-gris"><?= htmlspecialchars($r['telefono']) ?></td>
        <td><?= $r['personas'] ?></td>
        <td><?= $r['mn'] ? 'Mesa '.$r['mn'] : '—' ?></td>
        <td>
          <span class="badge <?= $eb[$r['estado']] ?? 'badge-gris' ?>">
            <?= ucfirst($r['estado']) ?>
          </span>
        </td>
        <td class="text-gris" style="font-size:.8rem">
          <?= htmlspecialchars($r['creado_por_nombre'] ?? '—') ?>
        </td>
        <td>
          <div class="d-flex gap-1">
            <a href="https://wa.me/51<?= preg_replace('/[^0-9]/','',$r['telefono']) ?>?text=<?= urlencode('Hola '.$r['cliente_nombre'].', su reserva para '.$r['personas'].' personas el '.date('d/m/Y',strtotime($r['fecha'])).' a las '.date('H:i',strtotime($r['hora'])).' está confirmada ✅ — '.get_config('nombre_negocio','Cevichería Huanta')) ?>"
               class="btn btn-success btn-sm" target="_blank" title="WhatsApp">
              📱
            </a>
            <button class="btn btn-outline btn-sm"
                    onclick='editarReserva(<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>)'>
              ✏️
            </button>
            <a href="<?= BASE_URL ?>/admin/reserva_eliminar?id=<?= $r['id'] ?>"
               class="btn btn-danger btn-sm"
               onclick="return confirm('¿Eliminar esta reserva?')">
              🗑️
            </a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- MODAL RESERVA -->
<div class="modal-overlay" id="modal-reserva">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-res-titulo">Nueva Reserva</h3>
      <button class="modal-close" onclick="cerrarModal('modal-reserva')">✕</button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/reserva_guardar">
      <div class="modal-body">
        <input type="hidden" name="id" id="r-id" value="0">

        <div class="grid g2">
          <div class="form-group">
            <label class="form-label">Nombre del cliente</label>
            <input type="text" name="cliente_nombre" id="r-nombre" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Teléfono</label>
            <input type="text" name="telefono" id="r-tel" class="form-control" required placeholder="966123456">
          </div>
        </div>

        <div class="grid g2">
          <div class="form-group">
            <label class="form-label">Fecha</label>
            <input type="date" name="fecha" id="r-fecha" class="form-control"
                   value="<?= htmlspecialchars($fecha) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Hora</label>
            <input type="time" name="hora" id="r-hora" class="form-control" required>
          </div>
        </div>

        <div class="grid g2">
          <div class="form-group">
            <label class="form-label">Personas</label>
            <input type="number" name="personas" id="r-personas" class="form-control" value="2" min="1" max="50">
          </div>
          <div class="form-group">
            <label class="form-label">Mesa (opcional)</label>
            <select name="mesa_id" id="r-mesa" class="form-control">
              <option value="">— Sin asignar —</option>
              <?php foreach ($mesas as $m): ?>
              <option value="<?= $m['id'] ?>">Mesa <?= $m['numero'] ?> (<?= $m['capacidad'] ?> p.)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Estado</label>
          <select name="estado" id="r-estado" class="form-control">
            <option value="pendiente">Pendiente</option>
            <option value="confirmada">Confirmada</option>
            <option value="completada">Completada</option>
            <option value="cancelada">Cancelada</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Observaciones</label>
          <textarea name="observaciones" id="r-obs" class="form-control" rows="2"
                    placeholder="Cumpleaños, alergias, mesa cerca de ventana..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-reserva')">Cancelar</button>
        <button type="submit" class="btn btn-primary">💾 Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
function nuevaReserva() {
  document.getElementById('r-id').value        = 0;
  document.getElementById('r-nombre').value    = '';
  document.getElementById('r-tel').value       = '';
  document.getElementById('r-fecha').value     = '<?= htmlspecialchars($fecha) ?>';
  document.getElementById('r-hora').value      = '12:00';
  document.getElementById('r-personas').value  = 2;
  document.getElementById('r-mesa').value      = '';
  document.getElementById('r-estado').value    = 'pendiente';
  document.getElementById('r-obs').value       = '';
  document.getElementById('modal-res-titulo').textContent = 'Nueva Reserva';
  abrirModal('modal-reserva');
}

function editarReserva(r) {
  document.getElementById('r-id').value        = r.id;
  document.getElementById('r-nombre').value    = r.cliente_nombre;
  document.getElementById('r-tel').value       = r.telefono;
  document.getElementById('r-fecha').value     = r.fecha;
  document.getElementById('r-hora').value      = r.hora;
  document.getElementById('r-personas').value  = r.personas;
  document.getElementById('r-mesa').value      = r.mesa_id || '';
  document.getElementById('r-estado').value    = r.estado;
  document.getElementById('r-obs').value       = r.observaciones || '';
  document.getElementById('modal-res-titulo').textContent = 'Editar Reserva';
  abrirModal('modal-reserva');
}
</script>