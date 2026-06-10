<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Sin acceso — Cevichería Huanta</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body{font-family:'Poppins',sans-serif;background:#F8F6F1;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
.box{text-align:center;background:#fff;padding:48px 40px;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);max-width:400px}
.ico{font-size:3rem;margin-bottom:16px}
h2{color:#1A3C5E;margin-bottom:8px}
p{color:#6b7280;font-size:.9rem;margin-bottom:24px}
a{display:inline-block;padding:10px 24px;background:#1A3C5E;color:#fff;border-radius:8px;text-decoration:none;font-size:.875rem;font-weight:600}
a:hover{background:#2A5C8E}
</style>
</head>
<body>
<div class="box">
  <div class="ico">🔒</div>
  <h2>Acceso denegado</h2>
  <p>No tienes permiso para ver esta página.</p>
  <a href="<?= BASE_URL ?>/auth/login">← Volver al inicio</a>
</div>
</body>
</html>
