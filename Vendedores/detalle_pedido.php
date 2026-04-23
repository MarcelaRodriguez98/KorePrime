<?php
session_start();
require_once __DIR__ . "/../config/conexion.php";

if (!isset($_SESSION['rol']) || strtolower(trim($_SESSION['rol'])) !== 'vendedor') {
    header("Location: ../index.php");
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: pedidos_vendedor.php");
    exit;
}

$stmt = $conexion->prepare(
    "SELECT p.*, u.nombre AS nombre_usuario
     FROM pedidos p
     LEFT JOIN usuarios u ON p.usuario_id = u.id
     WHERE p.id = ? LIMIT 1"
);
$stmt->execute([$id]);
$pedido = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pedido) {
    header("Location: pedidos_vendedor.php?error=notfound");
    exit;
}

$detalleStmt = $conexion->prepare(
    "SELECT dp.*, pr.marca AS producto_nombre, pr.imagen AS producto_imagen
     FROM detalle_pedido dp
     LEFT JOIN productos pr ON dp.producto_id = pr.id
     WHERE dp.pedido_id = ?"
);
$detalleStmt->execute([$id]);
$detalle = $detalleStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detalle del Pedido</title>
<link rel="stylesheet" href="/KorePrime/css/pedidos.css">
<link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="layout">
<?php
$vendedorActivePage = 'pedidos';
require_once __DIR__ . '/vendedor_header.php';
?>

<main class="main-content">
<header class="top-bar">
<div class="breadcrumb">Vendedor > <strong>Detalle del pedido</strong></div>
<div>Hola, <strong><?= htmlspecialchars($_SESSION['nombre']); ?></strong></div>
</header>

<h1 class="titulo">Detalle del pedido #<?= htmlspecialchars($pedido['codigo_orden']); ?></h1>

<div class="container-filtros" style="display:block; gap:1rem;">
    <div><strong>Cliente:</strong> <?= htmlspecialchars($pedido['nombre_cliente']); ?></div>
    <div><strong>Email:</strong> <?= htmlspecialchars($pedido['email_cliente']); ?></div>
    <div><strong>Teléfono:</strong> <?= htmlspecialchars($pedido['celular_cliente']); ?></div>
    <div><strong>Cédula:</strong> <?= htmlspecialchars($pedido['cedula_cliente']); ?></div>
    <div><strong>Dirección:</strong> <?= htmlspecialchars($pedido['direccion_cliente']); ?></div>
    <div><strong>Barrio:</strong> <?= htmlspecialchars($pedido['barrio_cliente']); ?></div>
    <div><strong>Ciudad:</strong> <?= htmlspecialchars($pedido['ciudad_cliente']); ?></div>
    <div><strong>Método Pago:</strong> <?= htmlspecialchars($pedido['metodo_pago']); ?></div>
    <div><strong>Estado:</strong> <?= htmlspecialchars($pedido['estado']); ?></div>
    <div><strong>Usuario registrado:</strong> <?= htmlspecialchars($pedido['nombre_usuario'] ?? 'No aplica'); ?></div>
    <div><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($pedido['fecha'])); ?></div>
</div>

<div class="box" style="margin-top:20px;">
    <h2>Productos del pedido</h2>
    <table>
        <thead>
            <tr>
                <th>Imagen</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Precio unitario</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($detalle) > 0): ?>
                <?php foreach ($detalle as $item): ?>
                    <tr>
                        <td>
                            <?php if (!empty($item['producto_imagen'])): ?>
                                <img src="/KorePrime/uploads/<?= htmlspecialchars(trim($item['producto_imagen'])) ?>" alt="Producto" style="width:48px; height:48px; object-fit:cover; border-radius:8px; border:1px solid rgba(255,255,255,0.2);">
                            <?php else: ?>
                                <span style="color:#bbb; font-size:12px;">Sin imagen</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($item['producto_nombre'] ?: 'Producto #' . $item['producto_id']); ?></td>
                        <td><?= htmlspecialchars($item['cantidad']); ?></td>
                        <td>$<?= number_format($item['precio_detal'], 0, ',', '.'); ?></td>
                        <td>$<?= number_format($item['cantidad'] * $item['precio_detal'], 0, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" style="text-align:center;">No hay productos registrados en este pedido.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div style="margin-top: 20px;">
    <a href="pedidos_vendedor.php" class="btn-clear">← Volver a Pedidos</a>
</div>

</main>
</div>
</body>
</html>
