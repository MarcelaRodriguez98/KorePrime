<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/config/conexion.php";

function tableExists($conexion, $table) {
    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table"
    );
    $stmt->execute([':table' => $table]);
    return $stmt->fetchColumn() > 0;
}

function columnExists($conexion, $table, $column) {
    $stmt = $conexion->prepare(
        "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :column"
    );
    $stmt->execute([':table' => $table, ':column' => $column]);
    return $stmt->fetchColumn() > 0;
}

try {
    // Crear tabla usuarios si no existe
    if (!tableExists($conexion, 'usuarios')) {
        $sqlUsuarios = "CREATE TABLE usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(255) NOT NULL,
            celular VARCHAR(50) NULL,
            email VARCHAR(255) NOT NULL,
            password VARCHAR(255) NOT NULL,
            departamento VARCHAR(100) NULL,
            municipio VARCHAR(100) NULL,
            rol VARCHAR(50) NOT NULL DEFAULT 'cliente',
            reset_token VARCHAR(255) NULL,
            reset_expires DATETIME NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conexion->exec($sqlUsuarios);
        echo "✅ Tabla usuarios creada correctamente.<br>";
    }

    $columnsUsuarios = [
        "nombre VARCHAR(255) NOT NULL",
        "celular VARCHAR(50) NULL",
        "email VARCHAR(255) NOT NULL",
        "password VARCHAR(255) NOT NULL",
        "departamento VARCHAR(100) NULL",
        "municipio VARCHAR(100) NULL",
        "rol VARCHAR(50) NOT NULL DEFAULT 'cliente'",
        "reset_token VARCHAR(255) NULL",
        "reset_expires DATETIME NULL",
        "activo TINYINT(1) NOT NULL DEFAULT 1"
    ];

    foreach ($columnsUsuarios as $columnDefinition) {
        $columnName = preg_split('/\s+/', trim($columnDefinition))[0];
        if (!columnExists($conexion, 'usuarios', $columnName)) {
            $conexion->exec("ALTER TABLE usuarios ADD COLUMN $columnDefinition");
            echo "✅ Columna '$columnName' agregada a usuarios.<br>";
        }
    }

    // Crear tabla productos si no existe
    if (!tableExists($conexion, 'productos')) {
        $sqlProductos = "CREATE TABLE productos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            marca VARCHAR(255) NOT NULL,
            precio_detal DECIMAL(10,2) NOT NULL DEFAULT 0,
            precio_mayorista DECIMAL(10,2) NOT NULL DEFAULT 0,
            stock INT NOT NULL DEFAULT 0,
            imagen VARCHAR(255) NULL,
            categoria VARCHAR(100) NULL,
            estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conexion->exec($sqlProductos);
        echo "✅ Tabla productos creada correctamente.<br>";
    }

    $columnsProductos = [
        "marca VARCHAR(255) NOT NULL",
        "precio_detal DECIMAL(10,2) NOT NULL DEFAULT 0",
        "precio_mayorista DECIMAL(10,2) NOT NULL DEFAULT 0",
        "stock INT NOT NULL DEFAULT 0",
        "imagen VARCHAR(255) NULL",
        "categoria VARCHAR(100) NULL",
        "estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo'"
    ];

    foreach ($columnsProductos as $columnDefinition) {
        $columnName = preg_split('/\s+/', trim($columnDefinition))[0];
        if (!columnExists($conexion, 'productos', $columnName)) {
            $conexion->exec("ALTER TABLE productos ADD COLUMN $columnDefinition");
            echo "✅ Columna '$columnName' agregada a productos.<br>";
        }
    }

    // Crear tabla pedidos si no existe
    if (!tableExists($conexion, 'pedidos')) {
        $sqlPedidos = "CREATE TABLE pedidos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NULL DEFAULT NULL,
            codigo_orden VARCHAR(100) NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            estado ENUM('pendiente','enviado','entregado') NOT NULL DEFAULT 'pendiente',
            nombre_cliente VARCHAR(255) NOT NULL,
            email_cliente VARCHAR(255) NOT NULL,
            celular_cliente VARCHAR(50) NOT NULL,
            cedula_cliente VARCHAR(50) NOT NULL,
            direccion_cliente VARCHAR(255) NOT NULL,
            barrio_cliente VARCHAR(100) NOT NULL,
            ciudad_cliente VARCHAR(100) NOT NULL,
            metodo_pago VARCHAR(100) NOT NULL,
            fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conexion->exec($sqlPedidos);
        echo "✅ Tabla pedidos creada correctamente.<br>";
    }

    $columnsPedidos = [
        "usuario_id INT NULL DEFAULT NULL",
        "codigo_orden VARCHAR(100) NOT NULL",
        "total DECIMAL(10,2) NOT NULL",
        "estado ENUM('pendiente','enviado','entregado') NOT NULL DEFAULT 'pendiente'",
        "nombre_cliente VARCHAR(255) NOT NULL",
        "email_cliente VARCHAR(255) NOT NULL",
        "celular_cliente VARCHAR(50) NOT NULL",
        "cedula_cliente VARCHAR(50) NOT NULL",
        "direccion_cliente VARCHAR(255) NOT NULL",
        "barrio_cliente VARCHAR(100) NOT NULL",
        "ciudad_cliente VARCHAR(100) NOT NULL",
        "metodo_pago VARCHAR(100) NOT NULL"
    ];

    foreach ($columnsPedidos as $columnDefinition) {
        $columnName = preg_split('/\s+/', trim($columnDefinition))[0];
        if (!columnExists($conexion, 'pedidos', $columnName)) {
            $conexion->exec("ALTER TABLE pedidos ADD COLUMN $columnDefinition");
            echo "✅ Columna '$columnName' agregada a pedidos.<br>";
        }
    }

    if (columnExists($conexion, 'pedidos', 'usuario_id')) {
        $conexion->exec("ALTER TABLE pedidos MODIFY COLUMN usuario_id INT NULL DEFAULT NULL");
        echo "✅ Columna 'usuario_id' en pedidos actualizada para aceptar NULL.<br>";
    }

    // Crear tabla ventas si no existe
    if (!tableExists($conexion, 'ventas')) {
        $sqlVentas = "CREATE TABLE ventas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pedido_id INT NULL,
            total DECIMAL(10,2) NOT NULL,
            fecha DATE DEFAULT CURRENT_DATE,
            FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conexion->exec($sqlVentas);
        echo "✅ Tabla ventas creada correctamente.<br>";
    }

    // Crear tabla ordenes si no existe
    if (!tableExists($conexion, 'ordenes')) {
        $sqlOrdenes = "CREATE TABLE ordenes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            numero_orden VARCHAR(100) NOT NULL,
            nombre VARCHAR(255) NOT NULL,
            cedula VARCHAR(50) NOT NULL,
            correo VARCHAR(255) NOT NULL,
            celular VARCHAR(50) NOT NULL,
            direccion VARCHAR(255) NOT NULL,
            barrio VARCHAR(100) NOT NULL,
            ciudad VARCHAR(100) NOT NULL,
            producto VARCHAR(255) NOT NULL,
            cantidad INT NOT NULL,
            precio DECIMAL(10,2) NOT NULL,
            metodo_pago VARCHAR(100) NOT NULL,
            fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conexion->exec($sqlOrdenes);
        echo "✅ Tabla ordenes creada correctamente.<br>";
    }

    // Crear tabla detalle_pedido si no existe
    if (!tableExists($conexion, 'detalle_pedido')) {
        $sqlDetalle = "CREATE TABLE detalle_pedido (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pedido_id INT NULL,
            producto_id INT NULL,
            cantidad INT NOT NULL DEFAULT 1,
            FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
            FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conexion->exec($sqlDetalle);
        echo "✅ Tabla detalle_pedido creada correctamente.<br>";
    }

    echo "<br>✅ Migración completa. Revisa la base de datos y ejecuta las páginas de prueba.";

} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>