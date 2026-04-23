<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/../config/conexion.php";

try {
    // Agregar columnas a productos
    $sqlProductos = "ALTER TABLE productos 
    ADD COLUMN categoria VARCHAR(100) NULL DEFAULT NULL,
    ADD COLUMN estado ENUM('activo','inactivo') DEFAULT 'activo'";
    
    $conexion->exec($sqlProductos);
    echo "✅ Columnas agregadas a productos<br>";

    // Agregar columna activo a usuarios
    $sqlUsuarios = "ALTER TABLE usuarios 
    ADD COLUMN activo TINYINT(1) DEFAULT 1";
    
    $conexion->exec($sqlUsuarios);
    echo "✅ Columna activo agregada a usuarios<br>";

    // Crear tabla pedidos
    $sqlPedidos = "CREATE TABLE IF NOT EXISTS pedidos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        estado ENUM('pendiente','enviado','entregado') DEFAULT 'pendiente',
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    )";
    
    $conexion->exec($sqlPedidos);
    echo "✅ Tabla pedidos creada<br>";

    // Crear tabla ventas
    $sqlVentas = "CREATE TABLE IF NOT EXISTS ventas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pedido_id INT NULL,
        total DECIMAL(10,2) NOT NULL,
        fecha DATE DEFAULT CURRENT_DATE,
        FOREIGN KEY (pedido_id) REFERENCES pedidos(id)
    )";
    
    $conexion->exec($sqlVentas);
    echo "✅ Tabla ventas creada<br>";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>