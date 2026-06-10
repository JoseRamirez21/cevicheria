const BASE = window.location.origin + '/cevicheria/public';
let _lastNotif = 0;
let _polling   = null;

// ── TOASTS ───────────────────────────────────────────────────
function toast(tit, msg, tipo = 'info', ms = 5000) {
  const ico = { success:'✅', warning:'⚠️', error:'🔴', info:'🔔' };
  const t   = document.createElement('div');
  t.className = `toast ${tipo}`;
  t.innerHTML = `
    <div class="toast-ico">${ico[tipo]||'🔔'}</div>
    <div style="flex:1">
      <div class="toast-tit">${tit}</div>
      <div class="toast-msg">${msg}</div>
    </div>
    <button onclick="this.parentElement.remove()"
            style="background:none;border:none;cursor:pointer;
                   color:var(--gris);font-size:1rem;
                   align-self:flex-start;flex-shrink:0">✕</button>`;
  const c = document.getElementById('toast-container');
  if (c) {
    c.appendChild(t);
    if (ms > 0) {
      setTimeout(() => {
        t.style.cssText = 'opacity:0;transform:translateX(110%);transition:all .4s';
        setTimeout(() => t.remove(), 400);
      }, ms);
    }
  }
  _sonido(tipo);
}

// Toast especial con botón de confirmar entrega
function toastConBoton(mensaje, pedido_id) {
  // Si ya existe uno para este pedido, no duplicar
  if (document.getElementById(`toast-pedido-${pedido_id}`)) return;

  const t = document.createElement('div');
  t.className = 'toast success';
  t.id        = `toast-pedido-${pedido_id}`;
  t.style.cssText = 'border-left-color:#27ae60;max-width:320px';
  t.innerHTML = `
    <div class="toast-ico">✅</div>
    <div style="flex:1">
      <div class="toast-tit" style="color:#1b5e20">${mensaje}</div>
      <div style="margin-top:8px">
        <button id="btn-entregar-${pedido_id}"
                onclick="confirmarEntrega(${pedido_id})"
                style="background:#27ae60;color:#fff;border:none;
                       border-radius:6px;padding:6px 14px;cursor:pointer;
                       font-size:.8rem;font-weight:600;
                       font-family:'Poppins',sans-serif;width:100%">
          🚀 Confirmar entrega al cliente
        </button>
      </div>
    </div>
    <button onclick="this.parentElement.remove()"
            style="background:none;border:none;cursor:pointer;
                   color:var(--gris);font-size:1rem;
                   align-self:flex-start;flex-shrink:0;margin-left:6px">✕</button>`;

  const c = document.getElementById('toast-container');
  if (c) c.appendChild(t);
  _sonido('success');
  // No desaparece solo
}

// Confirmar entrega desde el toast
function confirmarEntrega(pedido_id) {
  const btn = document.getElementById(`btn-entregar-${pedido_id}`);
  if (btn) { btn.disabled = true; btn.textContent = '⏳ Confirmando...'; }

  fetch(`${BASE}/pedido/entregar`, {
    method: 'POST',
    headers: {
      'Content-Type':    'application/x-www-form-urlencoded',
      'X-Requested-With':'XMLHttpRequest'
    },
    body: `pedido_id=${pedido_id}`
  })
  .then(r => r.json())
  .then(d => {
    if (d.ok) {
      const t = document.getElementById(`toast-pedido-${pedido_id}`);
      if (t) t.remove();
      toast('¡Entregado!', '✅ Entrega confirmada al cocinero', 'success', 3000);
      setTimeout(() => {
        if (window.location.href.includes('mesero')) location.reload();
      }, 1200);
    } else {
      if (btn) { btn.disabled = false; btn.textContent = '🚀 Confirmar entrega al cliente'; }
    }
  })
  .catch(() => {
    if (btn) { btn.disabled = false; btn.textContent = '🚀 Confirmar entrega al cliente'; }
    toast('Error', 'No se pudo confirmar. Intenta de nuevo.', 'error', 3000);
  });
}

// ── SONIDOS ──────────────────────────────────────────────────
let _actx;
function _sonido(tipo) {
  try {
    if (!_actx) _actx = new (window.AudioContext || window.webkitAudioContext)();
    const cfg = {
      success: [{f:880,d:.1},{f:1100,d:.1}],
      warning: [{f:440,d:.15},{f:500,d:.15}],
      error:   [{f:220,d:.25}],
      info:    [{f:660,d:.12}],
    }[tipo] || [{f:660,d:.12}];
    let t = _actx.currentTime;
    cfg.forEach(n => {
      const o = _actx.createOscillator();
      const g = _actx.createGain();
      o.connect(g); g.connect(_actx.destination);
      o.frequency.value = n.f;
      g.gain.setValueAtTime(.1, t);
      g.gain.exponentialRampToValueAtTime(.001, t + n.d);
      o.start(t); o.stop(t + n.d);
      t += n.d + .05;
    });
  } catch(e) {}
}

// ── POLLING NOTIFICACIONES ────────────────────────────────────
function initNotifs() {
  // Primero obtenemos el último ID ya leído para no mostrar notifs viejas
  fetch(`${BASE}/api/notif_ultimo`, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(d => {
    if (d.ok) _lastNotif = d.ultimo_id || 0;
  })
  .catch(() => {})
  .finally(() => {
    _checkNotifs();
    _polling = setInterval(_checkNotifs, 5000);
  });
}

function _checkNotifs() {
  fetch(`${BASE}/api/notificaciones?desde=${_lastNotif}`, {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(r => r.json())
  .then(d => {
    if (!d.ok) return;

    // Badge
    const badge = document.getElementById('notif-count');
    if (badge) {
      badge.textContent   = d.total;
      badge.style.display = d.total > 0 ? 'flex' : 'none';
    }

    if (d.nuevas && d.nuevas.length > 0) {
      d.nuevas.forEach(n => {
        if (n.id > _lastNotif) _lastNotif = n.id;

        if (n.tipo === 'plato_listo' && n.pedido_id) {
          // Toast con botón de confirmar entrega
          toastConBoton(n.mensaje, n.pedido_id);
        } else {
          const tipos = {
            pedido_nuevo:  'info',
            mesa_cobrar:   'warning',
            alerta_tiempo: 'warning',
            sistema:       'info',
          };
          toast('Notificación', n.mensaje, tipos[n.tipo] || 'info');
        }
      });

      // Marcar como leídas en servidor
      fetch(`${BASE}/api/leer_notifs`, {
        method: 'POST',
        headers: {
          'Content-Type':    'application/x-www-form-urlencoded',
          'X-Requested-With':'XMLHttpRequest'
        }
      });
    }
  })
  .catch(() => {});
}

function leerTodas() {
  fetch(`${BASE}/api/leer_notifs`, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(() => {
    const badge = document.getElementById('notif-count');
    if (badge) badge.style.display = 'none';
  });
}

// ── MODALES ───────────────────────────────────────────────────
function abrirModal(id)  { document.getElementById(id)?.classList.add('activo'); }
function cerrarModal(id) { document.getElementById(id)?.classList.remove('activo'); }

document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay'))
    e.target.classList.remove('activo');
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape')
    document.querySelectorAll('.modal-overlay.activo')
            .forEach(m => m.classList.remove('activo'));
});

// ── SIDEBAR ───────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('btn-sb')?.addEventListener('click', () =>
    document.getElementById('sidebar')?.classList.toggle('open')
  );
  document.getElementById('btn-notif')?.addEventListener('click', leerTodas);
  initNotifs();
  _initReposo();
});

// ── REPOSO ────────────────────────────────────────────────────
let _tr;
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
  _tr = setTimeout(() =>
    document.getElementById('reposo')?.classList.add('activo'),
    5 * 60 * 1000
  );
}

// ── UTILS ─────────────────────────────────────────────────────
function fmtPrecio(v) { return 'S/. ' + parseFloat(v).toFixed(2); }