<?php
session_start();

// Proteger acceso
if (!isset($_SESSION['rol']) || !in_array(strtolower(trim($_SESSION['rol'])), ['administrador'])) {
    header("Location: /KorePrime/public/login.php");
    exit;
}

require_once "../config/conexion.php";

// Datos
$sqlUsuarios = "SELECT COUNT(*) as total FROM usuarios";
$stmt = $conexion->prepare($sqlUsuarios);
$stmt->execute();
$totalUsuarios = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$sqlProductos = "SELECT COUNT(*) as total FROM productos";
$stmt = $conexion->prepare($sqlProductos);
$stmt->execute();
$totalProductos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$sqlVentasDia = "SELECT COUNT(*) as ventas FROM pedidos WHERE estado = 'entregado'";
$stmt = $conexion->prepare($sqlVentasDia);
$stmt->execute();
$ventasDia = $stmt->fetch(PDO::FETCH_ASSOC)['ventas'] ?? 0;
?>

<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Panel Administrador</title>
        <link rel="stylesheet" href="../css/dashboard.css">
         <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    </head>

    <body>

        <div class="bg"></div>

        <div class="layout">
            <?php
            $adminActivePage = 'dashboard';
            require_once __DIR__ . '/admin_header.php';
            ?>

            <!-- CONTENIDO -->
            <main class="main">
                <header class="header">

                    <div class="breadcrumb">
                        Indicadores > <strong>Inicio</strong>
                    </div>

                    <div class="user-info">
                        ¡Hola,<strong><?= htmlspecialchars($_SESSION['nombre']); ?></strong>!
                    </div>

                </header>

                <h1>Dashboard</h1>

                <div class="cards">
                    <div class="card">
                        <h2><?= $totalUsuarios ?></h2>
                        <p>Usuarios</p>
                    </div>

                    <div class="card">
                        <h2><?= $totalProductos ?></h2>
                        <p>Productos</p>
                    </div>

                    <div class="card">
                        <h2><?= number_format($ventasDia,0,',','.') ?></h2>
                        <p>Ventas</p>
                    </div>
                </div>

                <div class="tabla">
                    <h2>Últimos pedidos</h2>
                    <p>No hay pedidos recientes</p>
                </div>

            </main>
            
            <?php require_once __DIR__ . '/admin_footer.php'; ?>


        </div>


    </body>
</html>