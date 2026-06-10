<?php
function esta_logueado(): bool {
    return isset($_SESSION['usuario_id']);
}

function requerir_login(): void {
    if (!esta_logueado()) {
        header('Location: ' . BASE_URL . '/auth/login');
        exit;
    }
}

function requerir_rol(int ...$roles): void {
    requerir_login();
    if (!in_array($_SESSION['usuario']['rol_id'] ?? 0, $roles)) {
        header('Location: ' . BASE_URL . '/auth/sin_acceso');
        exit;
    }
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function sanitize(string $v): string {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

function precio(float $v): string {
    return 'S/. ' . number_format($v, 2);
}

function tiempo_desde(string $dt): string {
    $s = time() - strtotime($dt);
    if ($s < 60)   return $s . 's';
    if ($s < 3600) return floor($s / 60) . ' min';
    return floor($s / 3600) . 'h ' . floor(($s % 3600) / 60) . 'min';
}

function get_config(string $clave, string $def = ''): string {
    try {
        $s = Database::get()->prepare("SELECT valor FROM configuracion WHERE clave=?");
        $s->execute([$clave]);
        $r = $s->fetch();
        return $r ? ($r['valor'] ?? $def) : $def;
    } catch (Exception $e) { return $def; }
}

function set_config(string $clave, string $valor): void {
    Database::get()
        ->prepare("INSERT INTO configuracion(clave,valor) VALUES(?,?)
                   ON DUPLICATE KEY UPDATE valor=VALUES(valor)")
        ->execute([$clave, $valor]);
}

function bitacora(string $accion, string $tabla = '', int $id = 0, string $detalle = ''): void {
    try {
        Database::get()
            ->prepare("INSERT INTO bitacora(usuario_id,accion,tabla,registro_id,detalle,ip)
                       VALUES(?,?,?,?,?,?)")
            ->execute([
                $_SESSION['usuario_id'] ?? null,
                $accion,
                $tabla   ?: null,
                $id      ?: null,
                $detalle ?: null,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
    } catch (Exception $e) {}
}

function notificar(string $tipo, string $mensaje, int $rol, ?int $pedido_id = null): void {
    try {
        Database::get()
            ->prepare("INSERT INTO notificaciones(tipo,mensaje,pedido_id,destinatario_rol)
                       VALUES(?,?,?,?)")
            ->execute([$tipo, $mensaje, $pedido_id, $rol]);
    } catch (Exception $e) {}
}

function flash(string $tipo, string $msg): void {
    $_SESSION['flash'] = ['tipo' => $tipo, 'msg' => $msg];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}