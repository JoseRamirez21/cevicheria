<?php
/** @var array $usuarios */
/** @var array $flash     */
/** @var array $roles     */
?>
<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2><i class="fas fa-users" style="color:var(--azul)"></i> Usuarios</h2>
  <button class="btn btn-primary" onclick="abrirModal('modal-usuario')">
    <i class="fas fa-plus"></i> Nuevo Usuario
  </button>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'error' ?>">
  <i class="fas fa-<?= $flash['tipo'] === 'success' ? 'circle-check' : 'circle-xmark' ?>"></i>
  <?= htmlspecialchars($flash['msg']) ?>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Correo</th>
          <th>Rol</th>
          <th>Último acceso</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($usuarios as $u):
        $esYo = ($u['id'] == ($_SESSION['usuario_id'] ?? 0));
        $badges = ['admin'=>'badge-rojo','mesero'=>'badge-dorado','cocinero'=>'badge-morado','cajero'=>'badge-verde'];
        $badge  = $badges[$u['rol_nombre']] ?? 'badge-gris';
      ?>
      <tr>
        <td>
          <div class="d-flex align-center gap-1">
            <div style="width:34px;height:34px;border-radius:50%;background:var(--azul);color:#fff;
                        display:flex;align-items:center;justify-content:center;
                        font-weight:700;font-size:.85rem;flex-shrink:0">
              <?= strtoupper(substr($u['nombre'],0,1)) ?>
            </div>
            <strong><?= htmlspecialchars($u['nombre']) ?></strong>
            <?php if ($esYo): ?>
              <span class="badge badge-dorado" style="font-size:.65rem">Tú</span>
            <?php endif; ?>
          </div>
        </td>
        <td class="text-gris"><?= htmlspecialchars($u['email']) ?></td>
        <td><span class="badge <?= $badge ?>"><?= ucfirst($u['rol_nombre']) ?></span></td>
        <td class="text-gris" style="font-size:.82rem">
          <?= $u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : 'Nunca' ?>
        </td>
        <td>
          <span class="badge <?= $u['activo'] ? 'badge-verde' : 'badge-rojo' ?>">
            <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
          </span>
        </td>
        <td>
          <div class="d-flex gap-1">
            <button class="btn btn-outline btn-sm"
                    onclick='editarUsuario(<?= json_encode($u) ?>)'>
              <i class="fas fa-pen"></i>
            </button>
            <?php if (!$esYo): ?>
            <a href="<?= BASE_URL ?>/admin/usuario_toggle?id=<?= $u['id'] ?>"
   class="btn btn-danger btn-sm"
   onclick="return confirm('¿Confirmas el cambio de estado?')">

  <svg xmlns="http://www.w3.org/2000/svg"
       width="14"
       height="14"
       viewBox="0 0 24 24"
       fill="none"
       stroke="currentColor"
       stroke-width="2"
       stroke-linecap="round"
       stroke-linejoin="round">

    <polyline points="3 6 5 6 21 6"></polyline>
    <path d="M19 6l-1 14H6L5 6"></path>
    <path d="M10 11v6"></path>
    <path d="M14 11v6"></path>
    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>

  </svg>
</a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL -->
<div class="modal-overlay" id="modal-usuario">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modal-titulo">Nuevo Usuario</h3>
      <button class="modal-close" onclick="cerrarModal('modal-usuario')">
        <i class="fas fa-xmark"></i>
      </button>
    </div>
    <form method="POST" action="<?= BASE_URL ?>/admin/usuario_guardar">
      <div class="modal-body">
        <input type="hidden" name="id" id="u-id" value="0">

        <div class="form-group">
          <label class="form-label">Nombre completo</label>
          <input type="text" name="nombre" id="u-nombre" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Correo electrónico</label>
          <input type="email" name="email" id="u-email" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Rol</label>
          <select name="rol_id" id="u-rol" class="form-control">
            <?php foreach ($roles as $r): ?>
            <option value="<?= $r['id'] ?>"><?= ucfirst($r['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">
            Contraseña
            <span id="pw-hint" class="text-gris fw-400" style="font-size:.75rem;text-transform:none;display:none">
              — dejar vacío para no cambiar
            </span>
          </label>
          <input type="password" name="password" id="u-pw" class="form-control" placeholder="••••••••">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-gris" onclick="cerrarModal('modal-usuario')">Cancelar</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
function editarUsuario(u) {
  document.getElementById('u-id').value    = u.id;
  document.getElementById('u-nombre').value = u.nombre;
  document.getElementById('u-email').value  = u.email;
  document.getElementById('u-rol').value    = u.rol_id;
  document.getElementById('u-pw').required  = false;
  document.getElementById('pw-hint').style.display = 'inline';
  document.getElementById('modal-titulo').textContent = 'Editar Usuario';
  abrirModal('modal-usuario');
}

// Al abrir para nuevo usuario
document.querySelector('[onclick="abrirModal(\'modal-usuario\')"]')
  .addEventListener('click', () => {
    document.getElementById('u-id').value    = 0;
    document.getElementById('u-nombre').value = '';
    document.getElementById('u-email').value  = '';
    document.getElementById('u-pw').required  = true;
    document.getElementById('pw-hint').style.display = 'none';
    document.getElementById('modal-titulo').textContent = 'Nuevo Usuario';
  });
</script>
