<?php
session_start();
require_once "../config/conexion.php";

if (!isset($_SESSION['rol']) ||
    (!in_array(strtolower(trim($_SESSION['rol'])), ['admin', 'administrador', 'administradora', 'mayorista', 'vendedor']) && $_SESSION['rol'] !== 'admin')) {
    header("Location: ../index.php");
    exit;
}

$marca = trim($_POST['marca'] ?? '');
$precio_detal = $_POST['precio_detal'] ?? 0;
$precio_mayorista = $_POST['precio_mayorista'] ?? 0;
$stock = $_POST['stock'] ?? 0;
$categoria = trim($_POST['categoria'] ?? '');
$estado = in_array($_POST['estado'] ?? 'activo', ['activo', 'inactivo']) ? $_POST['estado'] : 'activo';

$nombreImagen = null;
if (!empty($_FILES['imagen']['name']) && is_uploaded_file($_FILES['imagen']['tmp_name'])) {
    $imagen = basename($_FILES['imagen']['name']);
    $tmp = $_FILES['imagen']['tmp_name'];
    $carpeta = "../uploads/";
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0777, true);
    }
    $nombreImagen = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $imagen);
    move_uploaded_file($tmp, $carpeta . $nombreImagen);
}

$sql = "INSERT INTO productos
(marca, precio_detal, precio_mayorista, stock, imagen, categoria, estado)
VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conexion->prepare($sql);
$stmt->execute([
    $marca,
    $precio_detal,
    $precio_mayorista,
    $stock,
    $nombreImagen,
    $categoria,
    $estado
]);

$_SESSION['mensaje'] = 'El producto se ha guardado exitosamente.';

$redirectUrl = $_POST['redirect_to'] ?? '/KorePrime/admin/crear_producto.php';
if (strpos($redirectUrl, '/') !== 0) {
    $redirectUrl = '/KorePrime/admin/crear_producto.php';
}

header("Location: $redirectUrl");
exit;
