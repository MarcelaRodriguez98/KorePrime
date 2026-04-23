<?php
session_start();
require_once "../config/conexion.php";

/* PROTEGER SOLO PARA ADMIN */
if (!isset($_SESSION['rol']) || 
   (!in_array(strtolower(trim($_SESSION['rol'])), ['admin', 'administrador', 'administradora']) && $_SESSION['rol'] !== 'mayorista')) {
    header("Location: ../index.php");
    exit;
}

/* FILTROS Y BÚSQUEDA */
$busqueda = $_GET['busqueda'] ?? '';
$categoria = $_GET['categoria'] ?? '';
$precio_min = $_GET['precio_min'] ?? '';
$precio_max = $_GET['precio_max'] ?? '';
$estado = $_GET['estado'] ?? '';
$pagina = $_GET['pagina'] ?? 1;
$limite = 3; // productos por página
$offset = ($pagina - 1) * $limite;

/* CONSTRUIR CONSULTA */
$sql = "SELECT * FROM productos WHERE 1=1";
$params = [];

if (!empty($busqueda)) {
    $sql .= " AND (marca LIKE :busqueda OR descripcion LIKE :busqueda)";
    $params[':busqueda'] = '%' . $busqueda . '%';
}

if (!empty($categoria)) {
    $sql .= " AND categoria = :categoria";
    $params[':categoria'] = $categoria;
}

if (!empty($precio_min)) {
    $sql .= " AND precio_detal >= :precio_min";
    $params[':precio_min'] = $precio_min;
}

if (!empty($precio_max)) {
    $sql .= " AND precio_detal <= :precio_max";
    $params[':precio_max'] = $precio_max;
}

if (!empty($estado)) {
    $sql .= " AND estado = :estado";
    $params[':estado'] = $estado;
}

$sql .= " ORDER BY id DESC LIMIT :limite OFFSET :offset";
$params[':limite'] = $limite;
$params[':offset'] = $offset;

$stmt = $conexion->prepare($sql);
foreach ($params as $key => $value) {
    $paramType = PDO::PARAM_STR;
    if ($key === ':limite' || $key === ':offset') {
        $paramType = PDO::PARAM_INT;
        $value = (int) $value;
    }
    $stmt->bindValue($key, $value, $paramType);
}
$stmt->execute();
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* TOTAL PARA PAGINACIÓN */
$sqlTotal = "SELECT COUNT(*) as total FROM productos WHERE 1=1";
$paramsTotal = $params;
unset($paramsTotal[':limite'], $paramsTotal[':offset']);
$stmtTotal = $conexion->prepare($sqlTotal);
foreach ($paramsTotal as $key => $value) {
    $stmtTotal->bindValue($key, $value, PDO::PARAM_STR);
}
$stmtTotal->execute();
$totalProductos = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'];
$totalPaginas = ceil($totalProductos / $limite);

/* OBTENER CATEGORÍAS ÚNICAS */
$sqlCategorias = "SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL AND categoria != ''";
$stmtCategorias = $conexion->prepare($sqlCategorias);
$stmtCategorias->execute();
$categorias = $stmtCategorias->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Gestión de Productos</title>
        <link rel="stylesheet" href="/KorePrime/css/productos_mayorista.css?=v5">
         <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
    </head>

    <body>

        <!-- HEADER -->
        <header class="header">

            <div class="container-logo">
                <a href="/KorePrime/index.php" class="logo">Kore<span>Prime</span></a>
            </div>
            <nav class="menu">
                <a href="/KorePrime/cliente/catalogo.php">Lista de compra</a>
                <a href="#">Ayuda</a>
                <a href="/KorePrime/index.php">Cerrar sesión</a>
            </nav>

        </header>


        <div class="cuerpo">
            <div class="container-superior">
                <a href="crear_producto.php" class="agg_p">➕ Agregar nuevo producto</a>
                <h2>Gestión de Productos</h2>
            </div>
        
            <div class="filtros">
                <form method="GET" action="">
                    <input type="text" name="busqueda" placeholder="Buscar por marca o descripción" value="<?= htmlspecialchars($busqueda); ?>">
                    <select name="categoria">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= htmlspecialchars($cat); ?>" <?= $categoria == $cat ? 'selected' : ''; ?>><?= htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="precio_min" placeholder="Precio min" value="<?= htmlspecialchars($precio_min); ?>">
                    <input type="number" name="precio_max" placeholder="Precio max" value="<?= htmlspecialchars($precio_max); ?>">
                    <select name="estado">
                        <option value="">Todos los estados</option>
                        <option value="activo" <?= $estado == 'activo' ? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?= $estado == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                    <button type="submit">🔍 Buscar</button>
                    <a href="productos.php">Limpiar filtros</a>
                </form>
            </div>
                <table>
                        <tr>
                            <th>Marca</th>
                            <th>Precio Detal</th>
                            <th>Precio Mayorista</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Imagen</th>
                            <th>Acciones</th>
                        </tr>

                    <?php if (count($productos) > 0): ?>
                        <?php foreach ($productos as $producto): ?>
                            <tr>
                                <td><?= htmlspecialchars($producto['marca']); ?></td>
                                <td>$<?= number_format($producto['precio_detal'], 0, ',', '.'); ?></td>
                                <td>$<?= number_format($producto['precio_mayorista'], 0, ',', '.'); ?></td>
                                <td><?= $producto['stock']; ?></td>
                                <td><?= htmlspecialchars($producto['estado'] ?? 'activo'); ?></td>
                                <td>
                                    <?php if (!empty($producto['imagen'])): ?>
                                        <img src="../uploads/<?= htmlspecialchars($producto['imagen']); ?>" width="80">
                                    <?php else: ?>
                                        Sin imagen
                                    <?php endif; ?>
                                </td>
                                <td class="acciones">
                                    <a href="editar_producto.php?id=<?= $producto['id']; ?>" title="Editar">✏️</a>
                                    <a href="eliminar_producto.php?id=<?= $producto['id']; ?>" onclick="return confirm('¿Seguro que deseas eliminar este producto?')" title="Eliminar">🗑</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No hay productos registrados</td>
                        </tr>
                    <?php endif; ?>
                </table>
                <div class="paginacion">
                    <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                        <a href="?pagina=<?= $i; ?>&busqueda=<?= urlencode($busqueda); ?>&categoria=<?= urlencode($categoria); ?>&precio_min=<?= urlencode($precio_min); ?>&precio_max=<?= urlencode($precio_max); ?>&estado=<?= urlencode($estado); ?>" class="<?= $i == $pagina ? 'active' : ''; ?>"><?= $i; ?></a>
                    <?php endfor; ?>
                </div>
                
            
        </div>

    </body>
</html>


