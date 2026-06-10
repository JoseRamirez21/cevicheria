<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Iniciar Sesión — Cevichería Huanta</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;min-height:100vh;display:flex;background:#102840}
.izq{flex:1;background:linear-gradient(145deg,#0a1e2e,#1A3C5E 55%,#0d2535);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:60px 50px;position:relative;overflow:hidden}
.c{position:absolute;border-radius:50%;border:1px solid rgba(232,160,32,.1)}
.c1{width:500px;height:500px;top:-150px;left:-150px}
.c2{width:350px;height:350px;bottom:-100px;right:-100px}
.brand{text-align:center;position:relative;z-index:2}
.b-ico{width:88px;height:88px;background:rgba(232,160,32,.14);border:2px solid rgba(232,160,32,.32);border-radius:22px;display:flex;align-items:center;justify-content:center;font-size:2.4rem;margin:0 auto 20px}
.brand h1{font-family:'Playfair Display',serif;font-size:2rem;color:#fff;line-height:1.2}
.brand h1 span{color:#E8A020}
.brand p{color:rgba(255,255,255,.35);font-size:.7rem;letter-spacing:3px;text-transform:uppercase;margin-top:8px}
.feats{margin-top:44px;display:flex;flex-direction:column;gap:13px;position:relative;z-index:2}
.feat{display:flex;align-items:center;gap:12px;color:rgba(255,255,255,.48);font-size:.8rem}
.f-ico{width:32px;height:32px;background:rgba(232,160,32,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#E8A020;font-size:.85rem;flex-shrink:0}
.der{width:440px;background:#F8F6F1;display:flex;align-items:center;justify-content:center;padding:50px 48px;position:relative}
.lbox{width:100%}
.lhead{margin-bottom:28px}
.lhead h2{font-family:'Playfair Display',serif;font-size:1.75rem;color:#1A3C5E;margin-bottom:5px}
.lhead p{color:#9a8e80;font-size:.83rem}
.lbl{display:block;font-size:.74rem;font-weight:600;color:#1A3C5E;text-transform:uppercase;letter-spacing:.7px;margin-bottom:6px}
.iwrap{position:relative;margin-bottom:18px}
.i-ico{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#c4b9a8;font-size:.9rem}
.inp{width:100%;padding:12px 13px 12px 40px;border:2px solid #D1C9B8;border-radius:9px;font-family:'Poppins',sans-serif;font-size:.875rem;color:#2c2c2c;background:#fff;transition:.22s}
.inp:focus{outline:none;border-color:#1A3C5E;box-shadow:0 0 0 3px rgba(26,60,94,.09)}
.eye-btn{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#c4b9a8;font-size:.9rem}
.eye-btn:hover{color:#1A3C5E}
.btn-in{width:100%;padding:13px;background:#1A3C5E;color:#fff;border:none;border-radius:9px;font-family:'Poppins',sans-serif;font-size:.93rem;font-weight:600;cursor:pointer;transition:.22s;display:flex;align-items:center;justify-content:center;gap:9px;margin-top:4px}
.btn-in:hover{background:#2A5C8E;transform:translateY(-1px);box-shadow:0 6px 20px rgba(26,60,94,.27)}
.demo{margin-top:24px;padding-top:20px;border-top:1px solid #D1C9B8}
.demo p{font-size:.67rem;color:#b0a898;text-align:center;margin-bottom:10px;text-transform:uppercase;letter-spacing:1px}
.dgrid{display:grid;grid-template-columns:repeat(2,1fr);gap:7px}
.dbtn{display:flex;align-items:center;gap:7px;padding:8px 10px;background:#fff;border:1.5px solid #D1C9B8;border-radius:7px;font-size:.74rem;color:#6b7280;cursor:pointer;transition:.2s;font-family:'Poppins',sans-serif}
.dbtn:hover{border-color:#1A3C5E;color:#1A3C5E}
.dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.da{background:#C0392B}.dm{background:#E8A020}.dc{background:#e67e22}.dca{background:#27ae60}
.alerta{padding:10px 14px;border-radius:8px;font-size:.82rem;display:flex;align-items:center;gap:8px;margin-bottom:18px}
.a-err{background:#fdecea;color:#b71c1c;border-left:3px solid #C0392B}
.a-ok{background:#e8f5e9;color:#1b5e20;border-left:3px solid #27ae60}
.ver{position:absolute;bottom:16px;right:20px;font-size:.67rem;color:#c4b9a8}
@media(max-width:720px){.izq{display:none}.der{width:100%;padding:36px 26px}}
</style>
</head>
<body>
<div class="izq">
  <div class="c c1"></div><div class="c c2"></div>
  <div class="brand">
    <div class="b-ico">🐟</div>
    <h1>Cevichería<br><span>Huanta</span></h1>
    <p>Sistema de Gestión PRO</p>
  </div>
  <div class="feats">
    <div class="feat"><div class="f-ico"><i class="fas fa-utensils"></i></div>Pedidos en tiempo real con notificaciones</div>
    <div class="feat"><div class="f-ico"><i class="fas fa-fire-burner"></i></div>Panel KDS para cocina con alertas</div>
    <div class="feat"><div class="f-ico"><i class="fas fa-chart-bar"></i></div>Dashboard con gráficas y reportes</div>
    <div class="feat"><div class="f-ico"><i class="fas fa-qrcode"></i></div>Carta digital QR para clientes</div>
    <div class="feat"><div class="f-ico"><i class="fas fa-calendar-check"></i></div>Reservas con confirmación WhatsApp</div>
  </div>
</div>
<div class="der">
  <div class="lbox">
    <div class="lhead">
      <h2>Bienvenido 👋</h2>
      <p>Ingresa tus datos para acceder al sistema</p>
    </div>
    <?php if (!empty($flash)): ?>
    <div class="alerta <?= $flash['tipo']==='error' ? 'a-err' : 'a-ok' ?>">
      <i class="fas fa-<?= $flash['tipo']==='error' ? 'circle-xmark' : 'circle-check' ?>"></i>
      <?= htmlspecialchars($flash['msg']) ?>
    </div>
    <?php endif; ?>
    <form method="POST" action="<?= BASE_URL ?>/auth/procesar">
      <label class="lbl">Correo electrónico</label>
      <div class="iwrap">
        <input type="email" name="email" class="inp" placeholder="correo@ejemplo.com" required autocomplete="email">
        <i class="fas fa-envelope i-ico"></i>
      </div>
      <label class="lbl">Contraseña</label>
      <div class="iwrap">
        <input type="password" name="password" id="pw" class="inp" placeholder="••••••••" required>
        <i class="fas fa-lock i-ico"></i>
        <button type="button" class="eye-btn" onclick="togglePw()"><i class="fas fa-eye" id="eye-ico"></i></button>
      </div>
      <button type="submit" class="btn-in">
        <i class="fas fa-right-to-bracket"></i> Ingresar al Sistema
      </button>
    </form>
    <div class="demo">
      <p>Acceso rápido (contraseña: password)</p>
      <div class="dgrid">
        <button class="dbtn" onclick="demo('admin@cevicheria.com')"><span class="dot da"></span>Administrador</button>
        <button class="dbtn" onclick="demo('mesero@cevicheria.com')"><span class="dot dm"></span>Mesero</button>
        <button class="dbtn" onclick="demo('cocina@cevicheria.com')"><span class="dot dc"></span>Cocinero</button>
        <button class="dbtn" onclick="demo('caja@cevicheria.com')"><span class="dot dca"></span>Cajero</button>
      </div>
    </div>
  </div>
  <div class="ver">v1.0 · Huanta, Ayacucho</div>
</div>
<script>
function togglePw(){const i=document.getElementById('pw'),ico=document.getElementById('eye-ico');i.type=i.type==='password'?'text':'password';ico.className=i.type==='password'?'fas fa-eye':'fas fa-eye-slash';}
function demo(e){document.querySelector('input[name="email"]').value=e;document.getElementById('pw').value='password';}
</script>
</body>
</html>