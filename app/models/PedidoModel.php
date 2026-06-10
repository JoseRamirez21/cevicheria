<?php
// MODELO: pedidos + detalle_pedido
// - activos()                     → pedidos no cobrados ni cancelados
// - activos_por_mesa($mesa_id)    → pedido activo de una mesa
// - con_detalle($pedido_id)       → items + personalizaciones
// - crear($mesa_id, $mesero_id, $items[], $nota)
// - cambiar_estado($id, $estado)
// - calcular_total($pedido_id)    → suma ítems y actualiza pedido
// - items_pendientes($pedido_id)  → para el cocinero
