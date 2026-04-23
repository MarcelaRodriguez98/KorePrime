<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

session_start();
require_once "../config/conexion.php";

/* LEER JSON */
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["ok" => false, "error" => "No llegaron datos"]);
    exit;
}

/* USUARIO */
$usuario_id = isset($_SESSION['id']) ? $_SESSION['id'] : null;

/* VALIDAR DATOS (para evitar errores) */
$orden = $data['orden'] ?? '';
$total = $data['total'] ?? 0;
$nombre = $data['nombre'] ?? '';
$correo = $data['correo'] ?? '';
$celular = $data['celular'] ?? '';
$cedula = $data['cedula'] ?? '';
$direccion = $data['direccion'] ?? '';
$barrio = $data['barrio'] ?? '';
$ciudad = $data['ciudad'] ?? '';
$metodo = $data['metodo'] ?? '';
$carrito = $data['carrito'] ?? [];

if (!is_array($carrito) || count($carrito) === 0) {
    echo json_encode(["ok" => false, "error" => "El carrito está vacío"]);
    exit;
}

try {
    $conexion->beginTransaction();

    $stockSql = "SELECT marca, stock FROM productos WHERE id = ? FOR UPDATE";
    $stockStmt = $conexion->prepare($stockSql);

    $validItems = [];

    foreach ($carrito as $item) {
        $producto_id = isset($item['id']) ? intval($item['id']) : 0;
        $cantidad = isset($item['cantidad']) ? intval($item['cantidad']) : 0;
        $precio = isset($item['precio']) ? floatval($item['precio']) : 0;

        if ($producto_id <= 0 || $cantidad <= 0 || $precio <= 0) {
            continue;
        }

        $stockStmt->execute([$producto_id]);
        $producto = $stockStmt->fetch(PDO::FETCH_ASSOC);

        if (!$producto) {
            $conexion->rollBack();
            echo json_encode([
                "ok" => false,
                "error" => "Producto no disponible"
            ]);
            exit;
        }

        if ((int)$producto['stock'] < $cantidad) {
            $conexion->rollBack();
            echo json_encode([
                "ok" => false,
                "error" => "Producto no disponible: " . $producto['marca']
            ]);
            exit;
        }

        $validItems[] = [
            'producto_id' => $producto_id,
            'cantidad' => $cantidad,
            'precio' => $precio
        ];
    }

    if (count($validItems) === 0) {
        $conexion->rollBack();
        echo json_encode([
            "ok" => false,
            "error" => "No hay productos válidos para procesar"
        ]);
        exit;
    }

    $sql = "INSERT INTO pedidos 
    (codigo_orden, total, estado, nombre_cliente, email_cliente, celular_cliente, cedula_cliente, direccion_cliente, barrio_cliente, ciudad_cliente, metodo_pago, usuario_id) 
    VALUES (?, ?, 'pendiente', ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([
        $orden,
        $total,
        $nombre,
        $correo,
        $celular,
        $cedula,
        $direccion,
        $barrio,
        $ciudad,
        $metodo,
        $usuario_id
    ]);

    $pedido_id = $conexion->lastInsertId();

    $detalleSql = "INSERT INTO detalle_pedido (pedido_id, producto_id, cantidad, precio_detal) VALUES (?, ?, ?, ?)";
    $detalleStmt = $conexion->prepare($detalleSql);
    $stockUpdateSql = "UPDATE productos SET stock = stock - ? WHERE id = ?";
    $stockUpdateStmt = $conexion->prepare($stockUpdateSql);

    foreach ($validItems as $item) {
        $detalleStmt->execute([
            $pedido_id,
            $item['producto_id'],
            $item['cantidad'],
            $item['precio']
        ]);

        $stockUpdateStmt->execute([
            $item['cantidad'],
            $item['producto_id']
        ]);
    }

    $conexion->commit();

    echo json_encode(["ok" => true, "pedido_id" => $pedido_id]);

} catch (Exception $e) {
    $conexion->rollBack();
    echo json_encode([
        "ok" => false,
        "error" => $e->getMessage()
    ]);
}