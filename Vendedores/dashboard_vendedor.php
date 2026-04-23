<?php
session_start();
require_once "../config/conexion.php";

if (!isset($_SESSION['rol']) || strtolower(trim($_SESSION['rol'])) !== 'vendedor') {
    header("Location: /KorePrime/public/login.php");
    exit;
}

$productosCount = 0;
$pedidosCount = 0;
$pedidosPendientes = 0;
$pedidosEnviados = 0;
$pedidosEntregados = 0;
$recentOrders = [];

try {
    $stmt = $conexion->query("SELECT COUNT(*) AS total FROM productos");
    $productosCount = $stmt->fetchColumn();

    $stmt = $conexion->query("SELECT COUNT(*) AS total FROM pedidos");
    $pedidosCount = $stmt->fetchColumn();

    $stmt = $conexion->query("SELECT COUNT(*) AS total FROM pedidos WHERE estado = 'pendiente'");
    $pedidosPendientes = $stmt->fetchColumn();

    $stmt = $conexion->query("SELECT COUNT(*) AS total FROM pedidos WHERE estado = 'enviado'");
    $pedidosEnviados = $stmt->fetchColumn();

    $stmt = $conexion->query("SELECT COUNT(*) AS total FROM pedidos WHERE estado = 'entregado'");
    $pedidosEntregados = $stmt->fetchColumn();

    $stmt = $conexion->prepare(
        "SELECT id, codigo_orden, fecha, total, estado, nombre_cliente, email_cliente, celular_cliente
         FROM pedidos
         ORDER BY id DESC
         LIMIT 5"
    );
    $stmt->execute();
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // No detener la página si falla la consulta, solo mostrar valores por defecto.
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Vendedor</title>
    <link rel="stylesheet" href="/KorePrime/css/productos_vendedor.css?v=6">
    <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="app-container">
    <?php
    $vendedorActivePage = 'dashboard';
    require_once __DIR__ . '/vendedor_header.php';
    ?>

    <main class="main-content">
        <header class="top-bar">
            <div class="breadcrumb">Vendedor > <strong>Dashboard</strong></div>
            <div class="user-info">
                ¡Hola, <strong><?= htmlspecialchars($_SESSION['nombre'] ?? 'Vendedor'); ?></strong>!
            </div>
        </header>

        <div class="content-body">
            <div class="header-section">
                <h1 class="titulo">Resumen</h1>
            </div>

            <section class="dashboard-cards">
                <article class="dashboard-card">
                    <h2><?= (int)$productosCount ?></h2>
                    <p>Productos registrados</p>
                </article>
                <article class="dashboard-card">
                    <h2><?= (int)$pedidosCount ?></h2>
                    <p>Pedidos totales</p>
                </article>
                <article class="dashboard-card">
                    <h2><?= (int)$pedidosPendientes ?></h2>
                    <p>Pedidos pendientes</p>
                </article>
                <article class="dashboard-card">
                    <h2><?= (int)$pedidosEnviados ?></h2>
                    <p>Pedidos enviados</p>
                </article>
            </section>

            <section class="dashboard-summary">
                <div class="section-header">
                    <h2>Últimos pedidos</h2>
                    <a href="/KorePrime/vendedores/pedidos_vendedor.php" class="btn-add">Ver todos</a>
                </div>

                <div class="table-card">
                    <table>
                        <thead>
                            <tr>
                                <th>Orden</th>
                                <th>Cliente</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recentOrders) > 0): ?>
                                <?php foreach ($recentOrders as $pedido): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($pedido['codigo_orden']); ?></td>
                                        <td><?= htmlspecialchars($pedido['nombre_cliente'] ?: $pedido['email_cliente']); ?></td>
                                        <td>$<?= number_format($pedido['total'], 0, ',', '.'); ?></td>
                                        <td><?= ucfirst(htmlspecialchars($pedido['estado'])); ?></td>
                                        <td><?= date('d/m/Y', strtotime($pedido['fecha'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No hay pedidos recientes.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>

</body>
</html>
