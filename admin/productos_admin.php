<?php
session_start();
require_once "../config/conexion.php";


/* PROTEGER SOLO PARA ADMIN */
if (!isset($_SESSION['rol']) || 
   (!in_array(strtolower(trim($_SESSION['rol'])), ['admin', 'administrador']) && $_SESSION['rol'] !== 'admin')) {
    header("Location: ../index.php");
    exit;
}

/* FILTROS Y BÚSQUEDA */
$busqueda = $_GET['busqueda'] ?? '';
$categoria_filtro = $_GET['categoria'] ?? ''; // Renombrado para no confundir con el array de categorias
$precio_min = $_GET['precio_min'] ?? '';
$precio_max = $_GET['precio_max'] ?? '';
$estado = $_GET['estado'] ?? '';
$pagina = $_GET['pagina'] ?? 1;
$limite = 6; 
$offset = ($pagina - 1) * $limite;

/* CONSTRUIR CONSULTA */
$sql = "SELECT * FROM productos WHERE 1=1";
$params = [];

if (!empty($busqueda)) {
    $sql .= " AND marca LIKE :busqueda";
    $params[':busqueda'] = '%' . $busqueda . '%';
}

if (!empty($categoria_filtro)) {
    $sql .= " AND categoria = :categoria";
    $params[':categoria'] = $categoria_filtro;
}
 
if ($precio_min !== '') {
    $sql .= " AND precio_detal >= :precio_min";
    $params[':precio_min'] = $precio_min;
}

if ($precio_max !== '') {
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
$paramsTotal = [];

if (!empty($busqueda)) {
    $sqlTotal .= " AND marca LIKE :busqueda";
    $paramsTotal[':busqueda'] = '%' . $busqueda . '%';
}

if (!empty($categoria_filtro)) {
    $sqlTotal .= " AND categoria = :categoria";
    $paramsTotal[':categoria'] = $categoria_filtro;
}

if ($precio_min !== '') {
    $sqlTotal .= " AND precio_detal >= :precio_min";
    $paramsTotal[':precio_min'] = (int)$precio_min;
}

if ($precio_max !== '') {
    $sqlTotal .= " AND precio_detal <= :precio_max";
    $paramsTotal[':precio_max'] = (int)$precio_max;
}

if (!empty($estado)) {
    $sqlTotal .= " AND estado = :estado";
    $paramsTotal[':estado'] = $estado;
}

$stmtTotal = $conexion->prepare($sqlTotal);

foreach ($paramsTotal as $key => $value) {
    $paramType = PDO::PARAM_STR;

    if (in_array($key, [':precio_min', ':precio_max'])) {
        $paramType = PDO::PARAM_INT;
    }

    $stmtTotal->bindValue($key, $value, $paramType);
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
    <title>Panel de Administración - Productos</title>
    <link rel="stylesheet" href="/KorePrime/css/productos_admin.css?v=6">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

    <div class="app-container">
        <?php
        $adminActivePage = 'productos';
        require_once __DIR__ . '/admin_header.php';
        ?>

        <main class="main-content">
            
            <header class="top-bar">
                <div class="breadcrumb">Indicadores > <strong>Gestión de Productos</strong></div>
                <div class="user-info">
                    ¡Hola, <strong><?= htmlspecialchars($_SESSION['nombre'] ?? 'Administrador'); ?></strong>!
                </div>
            </header>

            <div class="content-body">
                
        <div class="header-section">
            <h1 class="titulo">Productos Registrados</h1>

            <a href="crear_producto.php" class="btn-add">➕ Agregar nuevo producto</a>
        </div>

        <section class="filtros-card">
            <form method="GET" action="" class="filter-form">
                <div class="input-group">
                    <label>Búsqueda</label>
                    <input type="text" name="busqueda" placeholder="Marca o descripción..." value="<?= htmlspecialchars($busqueda); ?>">
                </div>

                <div class="input-group">
                    <label>Categoría</label>
                    <select name="categoria">
                        <option value="">Todas</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= htmlspecialchars($cat); ?>" <?= $categoria_filtro == $cat ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group">
                    <label>Precio Mín.</label>
                    <input type="number" name="precio_min" placeholder="0" value="<?= htmlspecialchars($precio_min); ?>">
                </div>

                <div class="input-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="">Todos</option>
                        <option value="activo" <?= $estado == 'activo' ? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?= $estado == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>

                <div class="filter-buttons">
                    <button type="submit" class="btn-buscar">Buscar</button>
                    <a href="productos_admin.php" class="btn-clear">Limpiar</a>
                </div>
            </form>
        </section>

    <section class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Imagen</th>
                    <th>Marca</th>
                    <th>Precio Detal</th>
                    <th>Precio Mayor</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($productos) > 0): ?>
            <?php foreach ($productos as $producto): ?>
                <tr>
                <td>
             <?php if (!empty($producto['imagen'])): ?>
             <img src="../uploads/<?= htmlspecialchars($producto['imagen']); ?>" class="img-thumb">
            <?php else: ?>
            <span class="no-img">Sin foto</span>
            <?php endif; ?>
                </td>
            <td class="font-bold"><?= htmlspecialchars($producto['marca']); ?></td>
            <td>$<?= number_format($producto['precio_detal'], 0, ',', '.'); ?></td>
            <td class="text-orange">$<?= number_format($producto['precio_mayorista'], 0, ',', '.'); ?></td>
            <td><span class="badge"><?= $producto['stock']; ?></span></td>
            <td>
            <span class="status-dot <?= ($producto['estado'] ?? 'activo') == 'activo' ? 'online' : 'offline'; ?>"></span>
            <?= ucfirst(htmlspecialchars($producto['estado'] ?? 'activo')); ?>
            </td>
            <td class="acciones">
                <a href="editar_producto.php?id=<?= $producto['id']; ?>" class="btn-edit" title="Editar">✏️</a>
                <a href="eliminar_producto.php?id=<?= $producto['id']; ?>" class="btn-delete" onclick="return confirm('¿Eliminar producto?')" title="Eliminar">🗑</a>
                </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr>
                <td colspan="7" class="text-center">No se encontraron productos.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <?php if ($totalPaginas > 1): ?>
    <div class="paginacion">
        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
            <a href="?pagina=<?= $i; ?>&busqueda=<?= urlencode($busqueda); ?>&categoria=<?= urlencode($categoria_filtro); ?>&precio_min=<?= urlencode($precio_min); ?>&precio_max=<?= urlencode($precio_max); ?>&estado=<?= urlencode($estado); ?>" 
                class="<?= $i == $pagina ? 'active' : ''; ?>">
                <?= $i; ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    </div> </main>
    </div>

    <script>
const form = document.querySelector(".filter-form");
const input = document.querySelector("input[name='busqueda']");
const estado = document.querySelector("select[name='estado']");

let timer;

input.addEventListener("keyup", () => {
    clearTimeout(timer);
    timer = setTimeout(() => form.submit(), 400);
});

estado.addEventListener("change", () => {
    form.submit();
});
</script>
</body>
</html>