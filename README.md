# 🐟 Cevichería Huanta PRO — Sistema de Gestión

## 📁 Estructura del Proyecto

```
cevicheria/
├── app/
│   ├── controllers/
│   │   ├── Controller.php         ← Base abstracta
│   │   ├── AuthController.php     ← Login / Logout
│   │   ├── AdminController.php    ← Dashboard, carta, usuarios, reportes
│   │   ├── MeseroController.php   ← Mesas, notificaciones
│   │   ├── PedidoController.php   ← Tomar pedido, confirmar, cancelar
│   │   ├── CocineroController.php ← Panel KDS, marcar ítems
│   │   ├── CajeroController.php   ← Cobros, boletas, cierre
│   │   ├── ReservaController.php  ← Crear/editar reservas
│   │   ├── NotificacionController.php
│   │   ├── ReporteController.php  ← Exportar PDF/Excel
│   │   ├── ConfigController.php
│   │   ├── QrController.php       ← Carta pública sin login
│   │   └── ApiController.php      ← Endpoints AJAX internos
│   │
│   ├── models/
│   │   ├── Model.php              ← CRUD genérico base
│   │   ├── UsuarioModel.php
│   │   ├── PlatoModel.php
│   │   ├── MesaModel.php
│   │   ├── PedidoModel.php
│   │   ├── ReservaModel.php
│   │   ├── BolетаModel.php
│   │   ├── CajaModel.php
│   │   ├── NotificacionModel.php
│   │   └── ReporteModel.php
│   │
│   └── views/
│       ├── admin/
│       │   ├── dashboard.php      ← Gráficas, stats, meta del día
│       │   ├── usuarios.php
│       │   ├── mesas.php
│       │   ├── carta.php
│       │   ├── reservas.php
│       │   ├── boletas.php
│       │   ├── caja.php
│       │   ├── reportes.php
│       │   ├── bitacora.php
│       │   └── config.php
│       ├── mesero/
│       │   ├── mesas.php          ← Mapa con colores
│       │   ├── nuevo_pedido.php   ← Tomar pedido + personalizar
│       │   ├── pedidos.php
│       │   ├── reservas.php
│       │   └── notificaciones.php
│       ├── cocinero/
│       │   ├── panel.php          ← KDS con tarjetas
│       │   └── historial.php
│       ├── cajero/
│       │   ├── cobros.php
│       │   ├── ver_cuenta.php     ← Con QR Yape/Plin
│       │   ├── boleta.php         ← Lista para imprimir
│       │   ├── boletas.php
│       │   ├── reservas.php
│       │   └── cierre.php
│       ├── auth/
│       │   ├── login.php
│       │   └── sin_acceso.php
│       ├── carta_qr/
│       │   └── carta.php          ← Pública, sin login
│       └── shared/
│           └── layouts/
│               ├── main.php       ← Con sidebar + topbar
│               ├── auth.php       ← Solo contenido
│               └── qr.php         ← Carta pública
│
├── config/
│   ├── app.php                    ← Constantes, sesión
│   └── database.php               ← Conexión PDO
│
├── database/
│   └── cevicheria.sql             ← Script completo (24 tablas)
│
├── helpers/
│   └── functions.php              ← Funciones globales
│
├── public/                        ← Única carpeta pública
│   ├── index.php                  ← Router principal
│   ├── .htaccess                  ← Rewrite rules
│   ├── css/app.css
│   ├── js/app.js
│   └── img/
│       ├── platos/                ← Fotos subidas por admin
│       ├── logos/                 ← Logo del negocio
│       └── qr/                    ← QR de Yape y Plin
│
└── vendor/                        ← Librerías (TCPDF, PhpSpreadsheet)
```

## ⚡ Instalación en XAMPP

1. Copia la carpeta `cevicheria` en `C:/xampp/htdocs/`
2. Importa `database/cevicheria.sql` en phpMyAdmin
3. Entra a: `http://localhost/cevicheria/public`

## 👤 Usuarios de prueba
| Rol | Email | Contraseña |
|-----|-------|------------|
| Admin | admin@cevicheria.com | password |
| Mesero | mesero@cevicheria.com | password |
| Cocinero | cocina@cevicheria.com | password |
| Cajero | caja@cevicheria.com | password |
