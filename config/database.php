<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cevicheria_huanta');

class Database {
    private static ?PDO $instance = null;

    public static function get(): PDO {
        if (self::$instance === null) {
            try {
                self::$instance = new PDO(
                    "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                    DB_USER, DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                die('
                <div style="font-family:sans-serif;max-width:500px;margin:60px auto;
                            padding:30px;background:#fff0f0;border-radius:12px;
                            border:2px solid #c0392b">
                    <h2 style="color:#c0392b">❌ Error de conexión</h2>
                    <p>No se pudo conectar a MySQL. Verifica:</p>
                    <ul style="line-height:2;margin-left:20px">
                        <li>XAMPP corriendo (Apache + MySQL)</li>
                        <li>Importaste <b>cevicheria.sql</b> en phpMyAdmin</li>
                        <li>La BD se llama <b>cevicheria_huanta</b></li>
                    </ul>
                    <small style="color:#999">'.$e->getMessage().'</small>
                </div>');
            }
        }
        return self::$instance;
    }

    private function __clone() {}
}