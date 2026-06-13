<style>
.qr-header {
  background: linear-gradient(135deg, #0a1e2e 0%, #1A3C5E 60%, #0d2535 100%);
  color: #fff;
  padding: 28px 20px;
  text-align: center;
  position: relative;
  overflow: hidden;
}
.qr-header::before {
  content: '';
  position: absolute;
  width: 300px; height: 300px;
  border-radius: 50%;
  border: 1px solid rgba(232,160,32,.15);
  top: -100px; right: -80px;
}
.qr-logo {
  width: 70px; height: 70px;
  background: rgba(232,160,32,.15);
  border: 2px solid rgba(232,160,32,.3);
  border-radius: 18px;
  display: flex; align-items: center; justify-content: center;
  font-size: 2rem;
  margin: 0 auto 12px;
  overflow: hidden;
}
.qr-nombre { font-size: 1.6rem; margin-bottom: 4px }
.qr-info   { font-size: .78rem; opacity: .6; letter-spacing: .5px }

.qr-nav {
  background: #fff;
  padding: 10px 16px;
  display: flex;
  gap: 8px;
  overflow-x: auto;
  border-bottom: 1px solid var(--borde);
  position: sticky;
  top: 0;
  z-index: 10;
  -webkit-overflow-scrolling: touch;
}
.qr-nav::-webkit-scrollbar { display: none }
.nav-cat {
  white-space: nowrap;
  padding: 6px 14px;
  border-radius: 20px;
  border: 1.5px solid var(--borde);
  font-size: .78rem;
  font-weight: 500;
  cursor: pointer;
  background: #fff;
  color: var(--gris);
  transition: all .2s;
}
.nav-cat.activo, .nav-cat:hover {
  background: var(--azul);
  border-color: var(--azul);
  color: #fff;
}

.qr-main { max-width: 720px; margin: 0 auto; padding: 16px }

.promo-banner {
  background: linear-gradient(135deg, #c0392b, #e74c3c);
  color: #fff;
  border-radius: var(--radio);
  padding: 14px 18px;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 12px;
}

.sec-titulo {
  font-family: 'Playfair Display', serif;
  font-size: 1.2rem;
  color: var(--azul);
  padding: 16px 0 10px;
  border-bottom: 2px solid var(--dorado);
  margin-bottom: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.plato-card {
  background: #fff;
  border-radius: var(--radio);
  margin-bottom: 10px;
  display: flex;
  gap: 0;
  overflow: hidden;
  box-shadow: 0 1px 8px rgba(26,60,94,.07);
  transition: all .2s;
}
.plato-card:hover { box-shadow: 0 4px 16px rgba(26,60,94,.13); transform: translateY(-1px) }
.plato-foto {
  width: 100px;
  flex-shrink: 0;
  background: var(--crema);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 2rem;
  overflow: hidden;
}
.plato-foto img { width:100%; height:100%; object-fit:cover }
.plato-info { flex: 1; padding: 12px 14px }
.plato-cat  { font-size: .65rem; color: var(--dorado); font-weight: 600; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 2px }
.plato-nom  { font-weight: 600; font-size: .92rem; margin-bottom: 4px; color: #1a1a1a }
.plato-desc { font-size: .78rem; color: var(--gris); line-height: 1.4; margin-bottom: 8px;
              display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden }
.plato-precio { font-size: 1rem; font-weight: 700; color: var(--azul) }
.plato-badges { display: flex; gap: 4px; flex-wrap: wrap; margin-bottom: 6px }
.badge-qr {
  font-size: .62rem; padding: 2px 8px; border-radius: 20px;
  font-weight: 600; display: inline-block;
}
.b-top     { background: #fff8e1; color: #e65100 }
.b-espec   { background: #fdecea; color: #b71c1c }

.variantes-list { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px }
.variante-tag {
  font-size: .72rem; padding: 3px 10px;
  border: 1px solid var(--borde);
  border-radius: 20px; color: var(--gris);
  background: var(--crema);
}

.qr-pagos {
  background: var(--azul);
  color: #fff;
  margin: 24px 0 0;
  border-radius: var(--radio);
  padding: 20px;
  text-align: center;
}
.qr-pagos h3 { font-size: 1.1rem; margin-bottom: 6px }
.qr-pagos p  { font-size: .8rem; opacity: .7; margin-bottom: 16px }
.qr-imgs { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap }
.qr-img-wrap { text-align: center }
.qr-img-wrap img {
  width: 150px; height: 150px;
  object-fit: contain;
  border-radius: 10px;
  border: 3px solid rgba(255,255,255,.2);
  background: #fff;
}
.qr-img-wrap p { font-size: .78rem; margin-top: 6px; opacity: .8 }

.qr-footer {
  text-align: center;
  padding: 24px 16px;
  color: var(--gris);
  font-size: .78rem;
}
</style>

<!-- HEADER -->
<div class="qr-header">
  <div class="qr-logo">
    <?php if ($cfg['logo']): ?>
      <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['logo']) ?>"
           style="width:100%;height:100%;object-fit:contain">
    <?php else: ?>
      🐟
    <?php endif; ?>
  </div>
  <h1 class="qr-nombre"><?= htmlspecialchars($cfg['nombre']) ?></h1>
  <?php if ($cfg['direccion']): ?>
    <p class="qr-info">📍 <?= htmlspecialchars($cfg['direccion']) ?></p>
  <?php endif; ?>
  <?php if ($cfg['telefono']): ?>
    <p class="qr-info" style="margin-top:3px">📞 <?= htmlspecialchars($cfg['telefono']) ?></p>
  <?php endif; ?>
</div>

<!-- NAV CATEGORÍAS -->
<div class="qr-nav" id="qr-nav">
  <button class="nav-cat activo" onclick="scrollCat('inicio')">🏠 Inicio</button>
  <?php foreach ($categorias as $cat): ?>
    <?php if (!empty($cat['platos'])): ?>
    <button class="nav-cat" onclick="scrollCat('cat-<?= $cat['id'] ?>')">
      <?= htmlspecialchars($cat['nombre']) ?>
    </button>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php if ($cfg['qr_yape'] || $cfg['qr_plin']): ?>
  <button class="nav-cat" onclick="scrollCat('pagos')">💳 Pagar</button>
  <?php endif; ?>
</div>

<!-- CONTENIDO PRINCIPAL -->
<div class="qr-main">
  <div id="inicio"></div>

  <!-- PROMO DEL DÍA -->
  <?php if ($promo): ?>
  <div class="promo-banner">
    <span style="font-size:1.8rem;flex-shrink:0">🔥</span>
    <div>
      <strong style="font-size:.92rem">Promoción del día</strong><br>
      <span style="font-size:.85rem"><?= htmlspecialchars($promo['pnom']) ?></span>
      <strong style="font-size:1rem;margin-left:8px">
        S/. <?= number_format((float)$promo['precio_promo'],2) ?>
      </strong>
      <?php if ($promo['descripcion']): ?>
        <p style="font-size:.78rem;opacity:.85;margin-top:3px">
          <?= htmlspecialchars($promo['descripcion']) ?>
        </p>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- PLATOS POR CATEGORÍA -->
  <?php foreach ($categorias as $cat): ?>
    <?php if (empty($cat['platos'])) continue; ?>
    <div id="cat-<?= $cat['id'] ?>">
      <div class="sec-titulo">
        🍽️ <?= htmlspecialchars($cat['nombre']) ?>
      </div>

      <?php foreach ($cat['platos'] as $p): ?>
      <div class="plato-card">

        <!-- Foto -->
        <div class="plato-foto">
          <?php if (!empty($p['foto'])): ?>
            <img src="<?= BASE_URL ?>/<?= htmlspecialchars($p['foto']) ?>"
                 onerror="this.parentElement.innerHTML='🍽️'">
          <?php else: ?>
            🍽️
          <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="plato-info">
          <div class="plato-cat"><?= htmlspecialchars($cat['nombre']) ?></div>

          <!-- Badges -->
          <div class="plato-badges">
            <?php if ($p['id'] == $top): ?>
              <span class="badge-qr b-top">⭐ El más pedido</span>
            <?php endif; ?>
            <?php if ($p['es_especial']): ?>
              <span class="badge-qr b-espec">🔥 Especial del día</span>
            <?php endif; ?>
          </div>

          <div class="plato-nom"><?= htmlspecialchars($p['nombre']) ?></div>

          <?php if ($p['descripcion']): ?>
          <div class="plato-desc"><?= htmlspecialchars($p['descripcion']) ?></div>
          <?php endif; ?>

          <!-- Precio / variantes -->
          <?php if (!empty($p['variantes'])): ?>
            <div class="variantes-list">
              <?php foreach ($p['variantes'] as $v): ?>
              <span class="variante-tag">
                <?= htmlspecialchars($v['nombre']) ?>
                <strong style="color:var(--azul);margin-left:3px">
                  S/. <?= number_format($v['precio'],2) ?>
                </strong>
              </span>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="plato-precio">S/. <?= number_format((float)$p['precio_base'],2) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>

  <!-- SECCIÓN PAGOS -->
  <?php if ($cfg['qr_yape'] || $cfg['qr_plin']): ?>
  <div class="qr-pagos" id="pagos">
    <h3>💳 Paga con tu celular</h3>
    <p>Escanea el QR con Yape o Plin</p>
    <div class="qr-imgs">
      <?php if ($cfg['qr_yape']): ?>
      <div class="qr-img-wrap">
        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['qr_yape']) ?>" alt="QR Yape">
        <p>📱 Yape</p>
      </div>
      <?php endif; ?>
      <?php if ($cfg['qr_plin']): ?>
      <div class="qr-img-wrap">
        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($cfg['qr_plin']) ?>" alt="QR Plin">
        <p>📲 Plin</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="qr-footer">
  <p>🐟 <?= htmlspecialchars($cfg['nombre']) ?></p>
  <p style="margin-top:4px">Gracias por visitarnos ❤️</p>
  <p style="margin-top:8px;font-size:.72rem;opacity:.6">
    Escanea para ver nuestra carta digital
  </p>
  <img src="https://api.qrserver.com/v1/create-qr-code/?data=<?= urlencode('http://'.$_SERVER['HTTP_HOST'].'/cevicheria/public/qr/carta') ?>&size=120x120&bgcolor=F8F6F1&color=1A3C5E"
       style="margin-top:8px;border-radius:8px;border:2px solid var(--borde)"
       alt="QR Carta">
</div>
</div>

<script>
function scrollCat(id) {
  const el = document.getElementById(id);
  if (!el) return;
  const offset = 100;
  const top    = el.getBoundingClientRect().top + window.scrollY - offset;
  window.scrollTo({ top, behavior: 'smooth' });

  // Activar botón
  document.querySelectorAll('.nav-cat').forEach(b => b.classList.remove('activo'));
  event.target.classList.add('activo');
}

// Marcar categoría activa al hacer scroll
const secciones = document.querySelectorAll('[id^="cat-"], #inicio, #pagos');
window.addEventListener('scroll', () => {
  let actual = '';
  secciones.forEach(s => {
    if (s.getBoundingClientRect().top <= 120) actual = s.id;
  });
  document.querySelectorAll('.nav-cat').forEach((b, i) => {
    const ids = ['inicio', ...Array.from(secciones).map(s=>s.id).filter(s=>s.startsWith('cat-')), 'pagos'];
    b.classList.toggle('activo', ids[i] === actual);
  });
}, { passive: true });
</script>