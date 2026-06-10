const BASE = window.location.origin + '/cevicheria/public';
let _lastNotif = 0;

// ── TOASTS ───────────────────────────────────────────────────
function toast(tit, msg, tipo = 'info', ms = 5000) {
  const ico = {
    success: '✅',
    warning: '⚠️',
    error:   '🔴',
    info:    '🔔',
  };

  const t = document.createElement('div');
  t.className = `toast ${tipo}`;
  t.innerHTML = `
    <div class="toast-ico">${ico[tipo] || '🔔'}</div>
    <div>
      <div class="toast-tit">${tit}</div>
      <div class="toast-msg">${msg}</div>
    </div>
    <button onclick="this.parentElement.remove()"
            style="background:none;border:none;cursor:pointer;
                   color:var(--gris);font-size:1rem;margin-left:8px;
                   flex-shrink:0;align-self:flex-start">✕</button>`;

  const c = document.getElementById('toast-container');
  if (c) {
    c.appendChild(t);
    setTimeout(() => {
      t.style.cssText = 'opacity:0;transform:translateX(110%);transition:all .4s';
      setTimeout(() => t.remove(), 400);
    }, ms);
  }

  _sonido(tipo);
}

// ── SONIDOS ──────────────────────────────────────────────────
let _actx;
function _getCtx() {
  if (!_actx) {
    _actx = new (window.AudioContext || window.webkitAudioContext)();
  }
  return _actx;
}

function _sonido(tipo) {
  try {
    const ctx = _getCtx();
    const cfg = {
      success: [{f:880,d:.1},{f:1100,d:.1}],
      warning: [{f:440,d:.15},{f:440,d:.15}],
      error:   [{f:220,d:.2}],
      info:    [{f:660,d:.1}],
    }[tipo] || [{f:660,d:.1}];

    let tiempo = ctx.currentTime;
    cfg.forEach(nota => {
      const o = ctx.createOscillator();
      const g = ctx.createGain();
      o.connect(g);
      g.connect(ctx.destination);
      o.frequency.value = nota.f;
      g.gain.setValueAtTime(0.1, tiempo);
      g.gain.exponentialRampToValueAtTime(0.001, tiempo + nota.d);
      o.start(tiempo);
      o.stop(tiempo + nota.d);
      tiempo += nota.d + 0.05;
    });
  } catch (e) {}
}

// ── POLLING NOTIFICACIONES (cada 5s) ─────────────────────────
function initNotifs() {
  _checkNotifs();
  setInterval(_checkNotifs, 5000);
}

function _checkNotifs() {
  fetch(`${BASE}/api/notificaciones?desde=${_lastNotif}`, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(d => {
    if (!d.ok) return;

    // Actualizar badge
    const badge = document.getElementById('notif-count');
    if (badge) {
      badge.textContent   = d.total;
      badge.style.display = d.total > 0 ? 'flex' : 'none';
    }

    // Mostrar toasts y actualizar _lastNotif
    if (d.nuevas && d.nuevas.length > 0) {
      d.nuevas.forEach(n => {
        const tipos = {
          plato_listo:   'success',
          mesa_cobrar:   'warning',
          pedido_nuevo:  'info',
          alerta_tiempo: 'warning',
          sistema:       'info',
        };
        toast('Notificación', n.mensaje, tipos[n.tipo] || 'info');

        // Actualizar el último ID visto
        if (n.id > _lastNotif) _lastNotif = n.id;
      });

      // Marcar como leídas en el servidor
      fetch(`${BASE}/api/leer_notifs`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
    }
  })
  .catch(() => {});
}

// Marcar todas como leídas
function leerTodas() {
  fetch(`${BASE}/api/leer_notifs`, {
    method:  'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(() => {
    const badge = document.getElementById('notif-count');
    if (badge) badge.style.display = 'none';
  });
}

// ── MODALES ───────────────────────────────────────────────────
function abrirModal(id)  {
  document.getElementById(id)?.classList.add('activo');
}
function cerrarModal(id) {
  document.getElementById(id)?.classList.remove('activo');
}

// Cerrar al click fuera
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('activo');
  }
});

// Cerrar con Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.activo')
      .forEach(m => m.classList.remove('activo'));
  }
});

// ── SIDEBAR ───────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('btn-sb')?.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.toggle('open');
  });

  // Botón notificaciones → marcar leídas
  document.getElementById('btn-notif')?.addEventListener('click', () => {
    leerTodas();
  });

  initNotifs();
  _initReposo();
});

// ── REPOSO ────────────────────────────────────────────────────
let _tr;
const MINS_REPOSO = 5;

function _initReposo() {
  _resetReposo();
  ['mousemove','keydown','click','touchstart'].forEach(e =>
    document.addEventListener(e, _resetReposo, { passive: true })
  );
  document.getElementById('reposo')?.addEventListener('click', () => {
    document.getElementById('reposo')?.classList.remove('activo');
    _resetReposo();
  });
}

function _resetReposo() {
  clearTimeout(_tr);
  document.getElementById('reposo')?.classList.remove('activo');
  _tr = setTimeout(() => {
    document.getElementById('reposo')?.classList.add('activo');
  }, MINS_REPOSO * 60 * 1000);
}

// ── UTILS ─────────────────────────────────────────────────────
function fmtPrecio(v) {
  return 'S/. ' + parseFloat(v).toFixed(2);
}