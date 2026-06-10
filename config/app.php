<?php
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH',  ROOT_PATH . '/app');
define('BASE_URL', 'http://localhost/cevicheria/public');

date_default_timezone_set('America/Lima');

define('ROL_ADMIN',    1);
define('ROL_MESERO',   2);
define('ROL_COCINERO', 3);
define('ROL_CAJERO',   4);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}