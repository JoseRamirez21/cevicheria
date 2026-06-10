<?php
abstract class Model {
    protected PDO    $db;
    protected string $tabla = '';

    public function __construct() {
        $this->db = Database::get();
    }

    public function todos(string $orden = ''): array {
        $sql = "SELECT * FROM `{$this->tabla}`";
        if ($orden) $sql .= " ORDER BY {$orden}";
        return $this->db->query($sql)->fetchAll();
    }

    public function por_id(int $id): ?array {
        $s = $this->db->prepare("SELECT * FROM `{$this->tabla}` WHERE id=?");
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function insertar(array $d): int {
        $cols = implode(',', array_map(fn($k) => "`{$k}`", array_keys($d)));
        $phs  = implode(',', array_fill(0, count($d), '?'));
        $this->db->prepare("INSERT INTO `{$this->tabla}`({$cols}) VALUES({$phs})")
                 ->execute(array_values($d));
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): bool {
        $sets = implode(',', array_map(fn($k) => "`{$k}`=?", array_keys($d)));
        $vals = array_values($d);
        $vals[] = $id;
        return $this->db->prepare("UPDATE `{$this->tabla}` SET {$sets} WHERE id=?")
                        ->execute($vals);
    }

    public function eliminar(int $id): bool {
        return $this->db->prepare("DELETE FROM `{$this->tabla}` WHERE id=?")
                        ->execute([$id]);
    }
}