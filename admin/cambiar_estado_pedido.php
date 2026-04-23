<?php
session_start();
require_once __DIR__ . "/../config/conexion.php";

header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || !in_array(strtolower(trim($_SESSION['rol'])), ['administrador', 'admin', 'vendedor'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Acceso denegado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$estado = isset($_POST['estado']) ? trim($_POST['estado']) : '';
$estadosValidos = ['pendiente', 'enviado', 'entregado'];

if ($id <= 0 || !in_array($estado, $estadosValidos, true)) {
    echo json_encode(['ok' => false, 'error' => 'Datos inválidos']);
    exit;
}

try {
    $conexion->beginTransaction();

    $stmtPedido = $conexion->prepare('SELECT id, total, fecha, estado FROM pedidos WHERE id = ? FOR UPDATE');
    $stmtPedido->execute([$id]);
    $pedido = $stmtPedido->fetch(PDO::FETCH_ASSOC);

    if (!$pedido) {
        $conexion->rollBack();
        echo json_encode(['ok' => false, 'error' => 'Pedido no encontrado']);
        exit;
    }

    $stmtUpdate = $conexion->prepare('UPDATE pedidos SET estado = ? WHERE id = ?');
    $stmtUpdate->execute([$estado, $id]);

    if ($estado === 'entregado') {
        $stmtExisteVenta = $conexion->prepare('SELECT id FROM ventas WHERE pedido_id = ? LIMIT 1');
        $stmtExisteVenta->execute([$id]);
        $ventaExiste = $stmtExisteVenta->fetchColumn();

        if (!$ventaExiste) {
            $fechaVenta = !empty($pedido['fecha']) ? date('Y-m-d', strtotime($pedido['fecha'])) : date('Y-m-d');
            $stmtInsertVenta = $conexion->prepare('INSERT INTO ventas (pedido_id, total, fecha) VALUES (?, ?, ?)');
            $stmtInsertVenta->execute([$id, $pedido['total'], $fechaVenta]);
        }
    } else {
        $stmtDeleteVenta = $conexion->prepare('DELETE FROM ventas WHERE pedido_id = ?');
        $stmtDeleteVenta->execute([$id]);
    }

    $conexion->commit();
    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
