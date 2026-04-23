<?php
require_once "../config/conexion.php";

$sql = "SELECT * FROM productos ORDER BY id DESC";
$stmt = $conexion->prepare($sql);
$stmt->execute();
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Catálogo</title>
<link rel="stylesheet" href="/KorePrime/css/catalogo.css?v=100">
<link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
</head>

<body>

<?php
$activeMenu = 'catalogo';
require_once __DIR__ . '/../includes/public_header.php';
?>

<h1>Nuestro Catálogo</h1>

<div class="catalogo">

<?php if (count($productos) > 0): ?>
    <?php foreach ($productos as $p): ?>
        <div class="producto">

            <img src="/KorePrime/uploads/<?= trim($p['imagen']); ?>" alt="<?= htmlspecialchars($p['marca'] ?? 'Zapatillas'); ?>">

            <div class="btn-container">
                <button class="btn-menos" onclick="quitarCarrito(<?= (int)$p['id']; ?>)" id="menos-<?= (int)$p['id']; ?>" disabled>-</button>
                <span class="cantidad-display" id="cantidad-<?= (int)$p['id']; ?>">0</span>
                <button class="btn-mas" onclick="agregarCarrito(<?= (int)$p['id']; ?>, '<?= htmlspecialchars(addslashes($p['marca'])); ?>', <?= (float)$p['precio_detal']; ?>, '<?= htmlspecialchars(addslashes($p['imagen'])); ?>')">+</button>
            </div>

            <form method="post" action="/KorePrime/cliente/favoritos_cliente.php" style="display: inline;">
                <input type="hidden" name="producto_id" value="<?= (int)$p['id']; ?>">
                <input type="hidden" name="accion" value="add">
            
            </form>

            <p class="producto-marca"><?= htmlspecialchars($p['marca']); ?></p>

            <div class="precio">
                $<?= number_format($p['precio_detal'], 0, ',', '.'); ?>
            </div>

        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="text-align:center;">No hay productos disponibles.</p>
<?php endif; ?>

</div>

<?php
$mensaje = "Hola, quiero comprar unas zapatillas.\n";
$mensaje .= "Me gustaría recibir más información.\n";
?>

<a href="https://wa.me/573154821432?text=<?= rawurlencode($mensaje) ?>"
class="btn-whatsapp"
target="_blank" rel="noopener noreferrer">
<img src="https://cdn-icons-png.flaticon.com/512/220/220236.png" alt="WhatsApp">
</a>

<div id="carrito-float" onclick="irCheckout()">
    <img src="/KorePrime/uploads/icon-carrito.png" alt="Carrito">
    <span id="contador">0</span>
</div>

<!-- MINI CARRITO -->
<div id="mini-carrito">

    <div class="mini-info">

        <div id="mini-imgs"></div>

        <p id="mini-cantidad">0 productos</p>

        <p id="mini-total">$0</p>

    </div>

    <button onclick="irCheckout()">Ir a pagar</button>

</div>

<?php require_once __DIR__ . '/../includes/public_footer.php'; ?>

<script>

let carrito = JSON.parse(localStorage.getItem('carrito')) || [];

function agregarCarrito(id, nombre, precio, imagen) {
    let item = carrito.find(p => p.id === id);
    if (item) {
        item.cantidad++;
    } else {
        carrito.push({
            id: id,
            nombre: nombre,
            precio: precio,
            imagen: imagen,
            cantidad: 1
        });
    }
    const menosBtn = document.getElementById('menos-' + id);
    const cantidadDisplay = document.getElementById('cantidad-' + id);
    if (menosBtn) {
        menosBtn.disabled = false;
    }
    if (cantidadDisplay) {
        cantidadDisplay.innerText = item ? item.cantidad : 1;
    }
    guardarCarrito();
}

function quitarCarrito(id) {
    let item = carrito.find(p => p.id === id);
    if (item) {
        item.cantidad--;
        const menosBtn = document.getElementById('menos-' + id);
        const cantidadDisplay = document.getElementById('cantidad-' + id);
        if (item.cantidad <= 0) {
            carrito = carrito.filter(p => p.id !== id);
            if (cantidadDisplay) {
                cantidadDisplay.innerText = '0';
            }
            if (menosBtn) {
                menosBtn.disabled = true;
            }
        } else {
            if (cantidadDisplay) {
                cantidadDisplay.innerText = item.cantidad;
            }
        }
    }
    guardarCarrito();
}

function guardarCarrito() {
    localStorage.setItem('carrito', JSON.stringify(carrito));
    render();
}

function render() {
    let cantidadTotal = 0;
    let total = 0;
    carrito.forEach(p => {
        cantidadTotal += p.cantidad;
        total += p.precio * p.cantidad;
    });
    document.getElementById('contador').innerText = cantidadTotal;
    let mini = document.getElementById('mini-carrito');
    if (carrito.length > 0) {
        mini.style.display = 'flex';
        document.getElementById('mini-cantidad').innerText = cantidadTotal + ' productos';
        let totalFormateado = total.toLocaleString('es-CO');
        document.getElementById('mini-total').innerText = '$' + totalFormateado;
        let contenedorImgs = document.getElementById('mini-imgs');
        contenedorImgs.innerHTML = '';
        let ultimos = carrito.slice(-3).reverse();
        ultimos.forEach(p => {
            contenedorImgs.innerHTML += `
                <img src="/KorePrime/uploads/${p.imagen}" class="mini-img">
            `;
        });
    } else {
        mini.style.display = 'none';
    }

    document.querySelectorAll('.btn-menos').forEach(btn => btn.disabled = true);
    document.querySelectorAll('.cantidad-display').forEach(span => span.innerText = '0');

    carrito.forEach(p => {
        let cantidadEl = document.getElementById('cantidad-' + p.id);
        if (cantidadEl) {
            cantidadEl.innerText = p.cantidad;
        }
        let menosEl = document.getElementById('menos-' + p.id);
        if (menosEl) {
            menosEl.disabled = false;
        }
    });
}

function irCheckout() {
    if (carrito.length === 0) {
        alert('El carrito está vacío');
        return;
    }
    window.location.href = '/KorePrime/public/checkout.php';
}

render();

</script>

<?php require_once __DIR__ . '/../includes/public_menu_script.php'; ?>

</body>
</html>