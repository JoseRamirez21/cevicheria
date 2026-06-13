<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($titulo ?? 'Carta Digital') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after { box-sizing:border-box; margin:0; padding:0 }
:root {
  --azul:   #1A3C5E;
  --dorado: #E8A020;
  --crema:  #F8F6F1;
  --gris:   #6B7280;
  --borde:  #E5DDD0;
  --radio:  12px;
}
body { font-family:'Poppins',sans-serif; background:var(--crema); color:#2c2c2c; min-height:100vh }
h1,h2,h3 { font-family:'Playfair Display',serif }
</style>
</head>
<body>
<?php require $content_view; ?>
</body>
</html>