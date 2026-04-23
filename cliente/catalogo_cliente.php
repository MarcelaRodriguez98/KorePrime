<?php
$pageTitle = 'Catálogo';
$extraStyles = ['/KorePrime/css/catalogo.css?v=100'];
require_once __DIR__ . '/cliente_header.php';

$sql = "SELECT * FROM productos ORDER BY id DESC";
$stmt = $conexion->prepare($sql);
$stmt->execute();
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmtFav = $conexion->prepare('SELECT producto_id FROM favoritos WHERE usuario_id = :usuario_id');
$stmtFav->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
$stmtFav->execute();
$favoritosIds = array_column($stmtFav->fetchAll(PDO::FETCH_ASSOC), 'producto_id');
?>

<div class="section-card">
<h2>Nuestro Catálogo</h2>
<div class="catalogo">
<?php if (count($productos) > 0): ?>
<?php foreach ($productos as $p): ?>
<div class="producto">
<?php $isFav = in_array($p['id'], $favoritosIds, true); ?>
<button
    type="button"
    class="btn-fav favorito-btn <?= $isFav ? 'is-active' : ''; ?>"
    data-producto-id="<?= (int)$p['id']; ?>"
    title="<?= $isFav ? 'Quitar de Favoritos' : 'Agregar a Favoritos'; ?>"
    aria-pressed="<?= $isFav ? 'true' : 'false'; ?>"
>
    <span class="heart-icon"><?= $isFav ? '&#10084;' : '&#9825;'; ?></span>
</button>
<img src="/KorePrime/uploads/<?= trim($p['imagen']); ?>" alt="<?= htmlspecialchars($p['marca'] ?? 'Zapatillas'); ?>">

<div class="btn-container">
    <button class="btn-menos" onclick="quitarCarrito(<?= (int)$p['id']; ?>)" id="menos-<?= (int)$p['id']; ?>" disabled>-</button>
    <span class="cantidad-display" id="cantidad-<?= (int)$p['id']; ?>">0</span>
    <button class="btn-mas" onclick="agregarCarrito(<?= (int)$p['id']; ?>, '<?= htmlspecialchars(addslashes($p['marca'])); ?>', <?= (float)$p['precio_detal']; ?>, '<?= htmlspecialchars(addslashes($p['imagen'])); ?>')">+</button>
</div>

<p class="producto-marca"><?= htmlspecialchars($p['marca']); ?></p>
<div class="precio">$<?= number_format($p['precio_detal'], 0, ',', '.'); ?></div>
</div>
<?php endforeach; ?>
<?php else: ?>
<p style="text-align:center;">No hay productos disponibles.</p>
<?php endif; ?>
</div>
</div>

<?php
$mensaje = "Hola, quiero comprar unas zapatillas.\n";
$mensaje .= "Me gustaria recibir mas informacion.\n";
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

<div id="mini-carrito">
    <div class="mini-info">
        <div id="mini-imgs"></div>
        <p id="mini-cantidad">0 productos</p>
        <p id="mini-total">$0</p>
    </div>
    <button onclick="irCheckout()">Ir a pagar</button>
</div>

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
    window.location.href = '/KorePrime/cliente/carrito_cliente.php';
}

function setFavoritoState(btn, activo) {
    const heartIcon = btn.querySelector('.heart-icon');
    if (activo) {
        btn.classList.add('is-active');
        btn.setAttribute('aria-pressed', 'true');
        btn.setAttribute('title', 'Quitar de Favoritos');
        if (heartIcon) {
            heartIcon.innerHTML = '&#10084;';
        }
    } else {
        btn.classList.remove('is-active');
        btn.setAttribute('aria-pressed', 'false');
        btn.setAttribute('title', 'Agregar a Favoritos');
        if (heartIcon) {
            heartIcon.innerHTML = '&#9825;';
        }
    }
}

document.querySelectorAll('.favorito-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
        if (btn.dataset.saving === '1') {
            return;
        }

        const productoId = btn.dataset.productoId;
        const isActive = btn.classList.contains('is-active');
        const nextActive = !isActive;
        const accion = isActive ? 'remove' : 'add';
        btn.dataset.saving = '1';

        // Toggle visual inmediato para no depender de refrescar.
        setFavoritoState(btn, nextActive);

        try {
            const response = await fetch('/KorePrime/cliente/favoritos_cliente.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: new URLSearchParams({
                    producto_id: productoId,
                    accion: accion,
                    ajax: '1'
                })
            });

            const contentType = response.headers.get('content-type') || '';
            let data = { success: response.ok, action: accion };

            if (contentType.includes('application/json')) {
                const parsed = await response.json();
                if (parsed && typeof parsed === 'object') {
                    data = parsed;
                }
            } else {
                await response.text();
            }

            if (!response.ok || !data.success) {
                setFavoritoState(btn, isActive);
                return;
            }
        } catch (error) {
            setFavoritoState(btn, isActive);
        } finally {
            btn.dataset.saving = '0';
        }
    });
});

render();
</script>

<?php require_once __DIR__ . '/_cliente_footer.php'; ?>
