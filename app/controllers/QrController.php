<?php
class QrController extends Controller {

    public function index(): void { $this->carta(); }

    public function carta(): void {
        $db = Database::get();

        // Categorías activas con sus platos
        $categorias = $db->query("
            SELECT * FROM categorias WHERE activa=1 ORDER BY orden
        ")->fetchAll();

        foreach ($categorias as &$cat) {
            $s = $db->prepare("
                SELECT p.*,
                       (SELECT GROUP_CONCAT(vp.nombre,'|',vp.precio ORDER BY vp.precio SEPARATOR '||')
                        FROM variantes_plato vp
                        WHERE vp.plato_id=p.id AND vp.activa=1) as variantes_raw
                FROM platos p
                WHERE p.categoria_id=? AND p.activo=1
                ORDER BY p.veces_pedido DESC, p.nombre
            ");
            $s->execute([$cat['id']]);
            $platos = $s->fetchAll();

            // Parsear variantes
            foreach ($platos as &$p) {
                $p['variantes'] = [];
                if ($p['variantes_raw']) {
                    foreach (explode('||', $p['variantes_raw']) as $v) {
                        $parts = explode('|', $v);
                        if (count($parts) === 2) {
                            $p['variantes'][] = [
                                'nombre' => $parts[0],
                                'precio' => (float)$parts[1],
                            ];
                        }
                    }
                }
            }
            unset($p);
            $cat['platos'] = $platos;
        }
        unset($cat);

        // Plato más pedido
        $top = $db->query("
            SELECT id FROM platos
            WHERE activo=1 ORDER BY veces_pedido DESC LIMIT 1
        ")->fetchColumn();

        // Promo activa
        $promo = $db->query("
            SELECT pr.*, p.nombre as pnom, p.foto
            FROM promociones pr
            JOIN platos p ON p.id = pr.plato_id
            WHERE pr.activa=1
            AND (pr.fecha_fin IS NULL OR pr.fecha_fin >= CURDATE())
            LIMIT 1
        ")->fetch();

        // Config del negocio
        $cfg = [
            'nombre'   => get_config('nombre_negocio', 'Cevichería Huanta'),
            'direccion'=> get_config('direccion'),
            'telefono' => get_config('telefono'),
            'logo'     => get_config('logo'),
            'qr_yape'  => get_config('qr_yape'),
            'qr_plin'  => get_config('qr_plin'),
        ];

        $titulo = 'Carta Digital — ' . $cfg['nombre'];
        $this->view('carta_qr/carta', compact('titulo','categorias','top','promo','cfg'), 'qr');
    }
}