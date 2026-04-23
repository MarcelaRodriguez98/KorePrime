<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/../config/conexion.php";

try {
    $check = "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
              WHERE TABLE_SCHEMA = DATABASE() 
              AND TABLE_NAME = 'usuarios' 
              AND COLUMN_NAME = 'foto_perfil'";
    if ($conexion->query($check)->fetchColumn() == 0) {
        $conexion->exec("ALTER TABLE usuarios ADD COLUMN foto_perfil VARCHAR(255) NULL DEFAULT NULL");
        echo "✅ Columna foto_perfil agregada a usuarios<br>";
    } else {
        echo "ℹ️ La columna foto_perfil ya existe en usuarios<br>";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
