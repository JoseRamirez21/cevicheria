<?php requerir_rol(ROL_ADMIN); ?>

<div class="page-header">
  <h2>📝 Bitácora del Sistema</h2>
  <span class="text-gris" style="font-size:.82rem">
    <?= $total ?> registros totales
  </span>
</div>

<!-- Filtro por tipo de acción -->
<div class="card mb-3">
  <div class="card-body">
    <form method="GET" action="<?= BASE_URL ?>/admin/bitacora" class="d-flex gap-2 align-center" style="flex-wrap:wrap">
      <div style="flex:1;min-width:200px">
        <label class="form-label">Filtrar por acción</label>
        <select name="accion" class="form-control" onchange="this.form.submit()">
          <option value="">— Todas las acciones —</option>
          <?php foreach ($acciones as $a): ?>
          <option value="<?= htmlspecialchars($a) ?>" <?= $filtro_accion===$a?'selected':'' ?>>
            <?= htmlspecialchars(str_replace('_',' ',ucfirst($a))) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($filtro_accion): ?>
      <div style="align-self:flex-end">
        <a href="<?= BASE_URL ?>/admin/bitacora" class="btn btn-gris">✕ Quitar filtro</a>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<?php if (empty($registros)): ?>
<div class="card">
  <div class="card-body text-center" style="padding:40px">
    <div style="font-size:2.5rem;margin-bottom:12px">📝</div>
    <p class="text-gris">No hay registros en la bitácora.</p>
  </div>
</div>
<?php else: ?>

<div class="card mb-3">
  <div class="card-body" style="padding:0">
    <table class="tabla">
      <thead>
        <tr>
          <th>Fecha/Hora</th><th>Usuario</th><th>Acción</th>
          <th>Tabla</th><th>Detalle</th><th>IP</th>
        </tr>
      </thead>
      <tbody>
      <?php
        // Colores según el tipo de acción
        $colores = [
          'login'            => 'badge-verde',
          'login_fallido'    => 'badge-rojo',
          'logout'           => 'badge-gris',
          'crear_usuario'    => 'badge-azul',
          'editar_usuario'   => 'badge-dorado',
          'guardar_usuario'  => 'badge-azul',
          'guardar_plato'    => 'badge-azul',
          'guardar_reserva'  => 'badge-azul',
          'eliminar_reserva' => 'badge-rojo',
          'nuevo_pedido'     => 'badge-verde',
          'cancelar_pedido'  => 'badge-rojo',
          'cobro'            => 'badge-verde',
          'cierre_caja'      => 'badge-morado',
          'actualizar_config'=> 'badge-dorado',
        ];
      ?>
      <?php foreach ($registros as $r):
        $badge = $colores[$r['accion']] ?? 'badge-gris';
      ?>
      <tr>
        <td class="text-gris" style="font-size:.82rem;white-space:nowrap">
          <?= date('d/m/Y H:i:s', strtotime($r['created_at'])) ?>
        </td>
        <td>
          <?php if ($r['usuario']): ?>
            <strong style="font-size:.85rem"><?= htmlspecialchars($r['usuario']) ?></strong>
          <?php else: ?>
            <span class="text-gris" style="font-size:.85rem">Sistema</span>
          <?php endif; ?>
        </td>
        <td>
          <span class="badge <?= $badge ?>">
            <?= htmlspecialchars(str_replace('_',' ', ucfirst($r['accion']))) ?>
          </span>
        </td>
        <td class="text-gris" style="font-size:.8rem">
          <?= $r['tabla'] ? htmlspecialchars($r['tabla']) . ($r['registro_id'] ? ' #'.$r['registro_id'] : '') : '—' ?>
        </td>
        <td style="font-size:.82rem">
          <?= $r['detalle'] ? htmlspecialchars($r['detalle']) : '—' ?>
        </td>
        <td class="text-gris" style="font-size:.78rem">
          <?= htmlspecialchars($r['ip'] ?: '—') ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Paginación -->
<?php if ($total_paginas > 1): ?>
<div class="d-flex justify-between align-center">
  <span class="text-gris" style="font-size:.85rem">
    Página <?= $pagina ?> de <?= $total_paginas ?>
  </span>
  <div class="d-flex gap-1">
    <?php
      $qs = $filtro_accion ? '&accion='.urlencode($filtro_accion) : '';
    ?>
    <?php if ($pagina > 1): ?>
    <a href="<?= BASE_URL ?>/admin/bitacora?pagina=<?= $pagina-1 ?><?= $qs ?>"
       class="btn btn-outline btn-sm">← Anterior</a>
    <?php endif; ?>

    <?php
      // Mostrar máximo 5 números de página
      $inicio = max(1, $pagina - 2);
      $fin    = min($total_paginas, $inicio + 4);
    ?>
    <?php for ($p = $inicio; $p <= $fin; $p++): ?>
    <a href="<?= BASE_URL ?>/admin/bitacora?pagina=<?= $p ?><?= $qs ?>"
       class="btn btn-sm <?= $p === $pagina ? 'btn-primary' : 'btn-outline' ?>">
      <?= $p ?>
    </a>
    <?php endfor; ?>

    <?php if ($pagina < $total_paginas): ?>
    <a href="<?= BASE_URL ?>/admin/bitacora?pagina=<?= $pagina+1 ?><?= $qs ?>"
       class="btn btn-outline btn-sm">Siguiente →</a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php endif; ?>