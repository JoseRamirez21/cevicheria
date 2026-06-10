<?php
class UsuarioModel extends Model {
    protected string $tabla = 'usuarios';

    public function por_email(string $email): ?array {
        $s = $this->db->prepare("
            SELECT u.*, r.nombre AS rol_nombre
            FROM usuarios u
            JOIN roles r ON r.id = u.rol_id
            WHERE u.email = ? LIMIT 1
        ");
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }

    public function todos_con_rol(): array {
        return $this->db->query("
            SELECT u.*, r.nombre AS rol_nombre
            FROM usuarios u
            JOIN roles r ON r.id = u.rol_id
            ORDER BY u.rol_id, u.nombre
        ")->fetchAll();
    }

    public function crear(string $nombre, string $email, string $pw, int $rol): int {
        return $this->insertar([
            'nombre'   => $nombre,
            'email'    => $email,
            'password' => password_hash($pw, PASSWORD_BCRYPT),
            'rol_id'   => $rol,
        ]);
    }

    public function cambiar_password(int $id, string $nueva): bool {
        return $this->actualizar($id, [
            'password' => password_hash($nueva, PASSWORD_BCRYPT)
        ]);
    }

    public function toggle_activo(int $id): bool {
        return $this->db->prepare("UPDATE usuarios SET activo=NOT activo WHERE id=?")
                        ->execute([$id]);
    }
}