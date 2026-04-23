<?php
session_start();

/* PROTEGER SOLO PARA ADMIN Y VENDEDOR */
if (!isset($_SESSION['rol']) ||
   (!in_array(strtolower(trim($_SESSION['rol'])), ['admin', 'administrador', 'vendedor']) && strtolower(trim($_SESSION['rol'])) !== 'admin')) {
    header("Location: ../index.php");
    exit;
}

$mensaje = '';
if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    unset($_SESSION['mensaje']);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Producto</title>
    <link rel="stylesheet" href="/KorePrime/css/productos_admin.css?v=6">
</head>
<body>
<div class="app-container">
<?php
$adminActivePage = 'productos';
require_once __DIR__ . '/admin_header.php';
?>

<main class="main-content">
<header class="top-bar">
    <div class="breadcrumb">Administración > <strong>Agregar producto</strong></div>
    <div class="user-info">
        ¡Hola, <strong><?= htmlspecialchars($_SESSION['nombre'] ?? 'Administrador'); ?></strong>!
    </div>
</header>

<div class="content-body">
<div class="header-section">
<h1 class="titulo">Agregar nuevo producto</h1>
</div>

<?php if (!empty($mensaje)): ?>
<div class="alert success">
<?= htmlspecialchars($mensaje); ?>
</div>
<?php endif; ?>

<section class="form-card">
<form action="guardar_producto.php" method="POST" enctype="multipart/form-data">
<input type="hidden" name="redirect_to" value="/KorePrime/admin/crear_producto.php">
<div class="form-grid">
    <div class="form-group">
        <label>Marca</label>
        <input type="text" name="marca" required>
    </div>

    <div class="form-group">
        <label>Precio Detal</label>
        <input type="number" step="0.01" name="precio_detal" required>
    </div>

    <div class="form-group">
        <label>Precio Mayorista</label>
        <input type="number" step="0.01" name="precio_mayorista" required>
    </div>

    <div class="form-group">
        <label>Stock</label>
        <input type="number" name="stock" min="0" value="0" required>
    </div>

    <div class="form-group">
        <label>Imagen</label>
        <input type="file" name="imagen" accept="image/*">
    </div>

    
<div class="form-actions">
    <a href="productos_admin.php" class="btn-clear">Cancelar</a>
    <button type="submit" class="btn-submit">Guardar producto</button>
</div>
</form>
</section>
</div>
</main>
</div>
</body>
</html>
