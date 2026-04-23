<?php
session_start();
require_once "../config/conexion.php";

// Permitir admin y mayorista
if (
    !isset($_SESSION['rol']) ||
    (!in_array(strtolower(trim($_SESSION['rol'])), ['admin', 'administrador', 'administradora']) && $_SESSION['rol'] !== 'mayorista')
) {
    header("Location: /KorePrime/login.php");
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header("Location: productos_admin.php");
    exit;
}

// Obtener producto
$sql = "SELECT * FROM productos WHERE id = :id";
$stmt = $conexion->prepare($sql);
$stmt->bindParam(":id", $id);
$stmt->execute();
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    echo "Producto no encontrado";
    exit;
}

// Actualizar producto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    $marca = $_POST['marca'];
    $precio_detal = $_POST['precio_detal'];
    $precio_mayorista = $_POST['precio_mayorista'];
    $stock = $_POST['stock'];
    $categoria = $_POST['categoria'] ?? '';
    $estado = $_POST['estado'] ?? 'activo';
    $imagen = $producto['imagen'] ?? null;

    if (!empty($_FILES['imagen']['name']) && is_uploaded_file($_FILES['imagen']['tmp_name'])) {
        $nombreOriginal = basename($_FILES['imagen']['name']);
        $tmp = $_FILES['imagen']['tmp_name'];
        $carpeta = "../uploads/";

        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0777, true);
        }

        $nuevoNombreImagen = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreOriginal);

        if (move_uploaded_file($tmp, $carpeta . $nuevoNombreImagen)) {
            if (!empty($producto['imagen']) && file_exists($carpeta . $producto['imagen'])) {
                @unlink($carpeta . $producto['imagen']);
            }
            $imagen = $nuevoNombreImagen;
        }
    }

    $sql = "UPDATE productos SET
           
            marca = :marca,
            precio_detal = :precio_detal,
            precio_mayorista = :precio_mayorista,
            stock = :stock,
            imagen = :imagen,
            categoria = :categoria,
            estado = :estado
            WHERE id = :id";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([
        
        ':marca' => $marca,
        ':precio_detal' => $precio_detal,
        ':precio_mayorista' => $precio_mayorista,
        ':stock' => $stock,
        ':imagen' => $imagen,
        ':categoria' => $categoria,
        ':estado' => $estado,
        ':id' => $id
    ]);

    header("Location: productos_admin.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar producto</title>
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
            <div class="breadcrumb">Administracion > <strong>Editar producto</strong></div>
            <div class="user-info">
                Hola, <strong><?= htmlspecialchars($_SESSION['nombre'] ?? 'Administrador'); ?></strong>!
            </div>
        </header>

        <div class="content-body">
            <div class="header-section">
                <h1 class="titulo">Editar producto</h1>
            </div>

            <section class="form-card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Marca</label>
                            <input type="text" name="marca" value="<?= htmlspecialchars($producto['marca']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Precio Detal</label>
                            <input type="number" step="0.01" name="precio_detal" value="<?= htmlspecialchars($producto['precio_detal']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Precio Mayorista</label>
                            <input type="number" step="0.01" name="precio_mayorista" value="<?= htmlspecialchars($producto['precio_mayorista']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Stock</label>
                            <input type="number" name="stock" min="0" value="<?= (int) ($producto['stock'] ?? 0); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Categoria</label>
                            <input type="text" name="categoria" value="<?= htmlspecialchars($producto['categoria'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label>Estado</label>
                            <select name="estado">
                                <option value="activo" <?= ($producto['estado'] ?? 'activo') === 'activo' ? 'selected' : ''; ?>>Activo</option>
                                <option value="inactivo" <?= ($producto['estado'] ?? 'activo') === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Imagen actual</label>
                            <?php if (!empty($producto['imagen'])): ?>
                                <div class="current-image-preview">
                                    <img src="../uploads/<?= htmlspecialchars($producto['imagen']); ?>" alt="Imagen actual del producto" class="img-current">
                                </div>
                            <?php else: ?>
                                <span class="no-img">Sin imagen registrada</span>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label>Cambiar imagen</label>
                            <input type="file" name="imagen" accept="image/*">
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="productos_admin.php" class="btn-clear">Cancelar</a>
                        <button type="submit" class="btn-submit">Guardar cambios</button>
                    </div>
                </form>
            </section>
        </div>
    </main>
</div>

</body>
</html>
