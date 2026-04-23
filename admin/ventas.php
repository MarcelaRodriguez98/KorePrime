<?php
session_start();
require_once "../config/conexion.php";

/* 🔐 PROTECCIÓN */
if (!isset($_SESSION['rol'])) {
    header("Location: ../index.php");
    exit;
}

/* 🧩 SINCRONIZAR HISTÓRICO: crear ventas faltantes para pedidos ya entregados */
$conexion->exec(" 
INSERT INTO ventas (pedido_id, total, fecha)
SELECT p.id, p.total, DATE(p.fecha)
FROM pedidos p
LEFT JOIN ventas v ON v.pedido_id = p.id
WHERE p.estado = 'entregado' AND v.id IS NULL
");

/* 💰 TOTALES */
$hoy = $conexion->query("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE DATE(fecha)=CURDATE()")->fetchColumn();
$semana = $conexion->query("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE YEARWEEK(fecha)=YEARWEEK(NOW())")->fetchColumn();
$mes = $conexion->query("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE MONTH(fecha)=MONTH(NOW()) AND YEAR(fecha)=YEAR(NOW())")->fetchColumn();
$ganancia = $conexion->query("SELECT COALESCE(SUM(total), 0) FROM ventas")->fetchColumn();

/* 📦 PRODUCTOS MÁS VENDIDOS */
$productos = $conexion->query("
SELECT p.marca AS producto, SUM(dp.cantidad) as total
FROM detalle_pedido dp
JOIN ventas v ON v.pedido_id = dp.pedido_id
JOIN productos p ON dp.producto_id = p.id
GROUP BY p.id, p.marca
ORDER BY total DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

/* 👤 CLIENTES TOP */
$clientes = $conexion->query("
SELECT pe.nombre_cliente, COUNT(v.id) as pedidos, COALESCE(SUM(v.total), 0) as total
FROM ventas v
JOIN pedidos pe ON pe.id = v.pedido_id
GROUP BY pe.nombre_cliente
ORDER BY total DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ventas</title>
<link rel="stylesheet" href="/KorePrime/css/ventas.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<div class="layout">

<!-- SIDEBAR -->
<?php
$adminActivePage = 'ventas';
require_once __DIR__ . '/admin_header.php';
?>

<!-- CONTENIDO -->
<main class="main-content">

<header class="top-bar">
<div>Indicadores > <strong>Ventas</strong></div>
<div>Hola, <strong><?= $_SESSION['nombre'] ?></strong></div>
</header>

<h1 class="titulo">📊 Panel de Ventas</h1>

<!-- 🔥 CARDS -->
<div class="cards">
<div class="card"><h3>Hoy</h3><p>$<?= number_format($hoy,0,',','.') ?></p></div>
<div class="card"><h3>Semana</h3><p>$<?= number_format($semana,0,',','.') ?></p></div>
<div class="card"><h3>Mes</h3><p>$<?= number_format($mes,0,',','.') ?></p></div>
<div class="card"><h3>Ganancia</h3><p>$<?= number_format($ganancia,0,',','.') ?></p></div>
</div>

<!-- 🔥 GRID PRINCIPAL -->
<div class="grid">

<!-- PRODUCTOS -->
<div class="box">
<h2>📦 Productos más vendidos</h2>
<table>
<tr><th>Producto</th><th>Cantidad</th></tr>
<?php foreach($productos as $p): ?>
<tr>
<td><?= htmlspecialchars($p['producto']); ?></td>
<td><?= $p['total'] ?></td>
</tr>
<?php endforeach; ?>
</table>
</div>

<!-- CLIENTES -->
<div class="box">
<h2>👤 Mejores clientes</h2>
<table>
<tr><th>Cliente</th><th>Pedidos</th><th>Total</th></tr>
<?php foreach($clientes as $c): ?>
<tr>
<td><?= $c['nombre_cliente'] ?></td>
<td><?= $c['pedidos'] ?></td>
<td>$<?= number_format($c['total'],0,',','.') ?></td>
</tr>
<?php endforeach; ?>
</table>
</div>

</div>

</main>
</div>

</body>
</html>