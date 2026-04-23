<?php
session_start();
require_once "../config/conexion.php";

// Proteger acceso
if (!isset($_SESSION['id']) || ((!in_array(strtolower(trim($_SESSION['rol'])), ['admin', 'administrador', 'administradora'])) && $_SESSION['rol'] !== 'mayorista')) {
    header("Location: ../index.php");
    exit;
}

// Validar ID
if (!isset($_GET['id'])) {
    echo "ID no válido";
    exit;
}

$id = $_GET['id'];

// Eliminar producto
$sql = "DELETE FROM productos WHERE id = :id";
$stmt = $conexion->prepare($sql);
$stmt->bindParam(":id", $id);
$stmt->execute();

header("Location: productos.php");
exit;
