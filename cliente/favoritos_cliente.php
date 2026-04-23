<?php
if (!isset($_SESSION)) {
	session_start();
}

require_once __DIR__ . '/../config/conexion.php';

$pageTitle = 'Favoritos';
$extraStyles = ['/KorePrime/css/catalogo.css?v=100'];

$isAjax = (
	isset($_SERVER['HTTP_X_REQUESTED_WITH'])
	&& strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
);

if (!$isAjax) {
	$acceptHeader = isset($_SERVER['HTTP_ACCEPT']) ? strtolower((string) $_SERVER['HTTP_ACCEPT']) : '';
	$isAjax = (
		(isset($_POST['ajax']) && (string) $_POST['ajax'] === '1')
		|| strpos($acceptHeader, 'application/json') !== false
	);
}

if (!isset($_SESSION['id']) || !isset($_SESSION['rol']) || strtolower(trim($_SESSION['rol'])) !== 'cliente') {
	if ($isAjax) {
		http_response_code(401);
		header('Content-Type: application/json; charset=UTF-8');
		echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión como cliente']);
		exit;
	}

	header('Location: /KorePrime/public/login.php');
	exit;
}

$usuarioId = (int) $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$productoId = isset($_POST['producto_id']) ? (int) $_POST['producto_id'] : 0;
	$accion = isset($_POST['accion']) ? trim((string) $_POST['accion']) : 'add';

	if ($productoId <= 0) {
		if ($isAjax) {
			http_response_code(400);
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode(['success' => false, 'message' => 'Producto inválido']);
			exit;
		}

		header('Location: /KorePrime/cliente/favoritos_cliente.php');
		exit;
	}

	try {
		$accionFinal = $accion === 'remove' ? 'remove' : 'add';

		if ($accion === 'remove') {
			$stmtDelete = $conexion->prepare('DELETE FROM favoritos WHERE usuario_id = :usuario_id AND producto_id = :producto_id');
			$stmtDelete->bindParam(':usuario_id', $usuarioId, PDO::PARAM_INT);
			$stmtDelete->bindParam(':producto_id', $productoId, PDO::PARAM_INT);
			$stmtDelete->execute();
		} else {
			$stmtExiste = $conexion->prepare('SELECT id FROM favoritos WHERE usuario_id = :usuario_id AND producto_id = :producto_id LIMIT 1');
			$stmtExiste->bindParam(':usuario_id', $usuarioId, PDO::PARAM_INT);
			$stmtExiste->bindParam(':producto_id', $productoId, PDO::PARAM_INT);
			$stmtExiste->execute();

			if (!$stmtExiste->fetch()) {
				$stmtInsert = $conexion->prepare('INSERT INTO favoritos (usuario_id, producto_id) VALUES (:usuario_id, :producto_id)');
				$stmtInsert->bindParam(':usuario_id', $usuarioId, PDO::PARAM_INT);
				$stmtInsert->bindParam(':producto_id', $productoId, PDO::PARAM_INT);
				$stmtInsert->execute();
			}
		}

		if ($isAjax) {
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode(['success' => true, 'action' => $accionFinal]);
			exit;
		}

		header('Location: /KorePrime/cliente/favoritos_cliente.php');
		exit;
	} catch (Throwable $e) {
		if ($isAjax) {
			http_response_code(500);
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode(['success' => false, 'message' => 'No se pudo guardar el favorito']);
			exit;
		}

		header('Location: /KorePrime/cliente/favoritos_cliente.php');
		exit;
	}
}

$sqlFav = "SELECT p.*
	FROM favoritos f
	INNER JOIN productos p ON p.id = f.producto_id
	WHERE f.usuario_id = :usuario_id
	ORDER BY f.id DESC";

$stmtFav = $conexion->prepare($sqlFav);
$stmtFav->bindParam(':usuario_id', $usuarioId, PDO::PARAM_INT);
$stmtFav->execute();
$favoritos = $stmtFav->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/cliente_header.php';
?>

<div class="section-card">
	<h2>Mis Favoritos</h2>
	<div class="catalogo">
		<?php if (count($favoritos) > 0): ?>
			<?php foreach ($favoritos as $p): ?>
				<div class="producto">
					<img src="/KorePrime/uploads/<?= trim($p['imagen']); ?>" alt="<?= htmlspecialchars($p['marca'] ?? 'Zapatillas'); ?>">

					<div style="display:flex; justify-content:center; gap:0.5rem; margin:0.75rem 0 0.5rem;">
						<form method="post" action="/KorePrime/cliente/favoritos_cliente.php" style="display:inline;">
							<input type="hidden" name="producto_id" value="<?= (int)$p['id']; ?>">
							<input type="hidden" name="accion" value="remove">
							<button type="submit" style="padding:0.55rem 0.9rem; border:none; border-radius:10px; background:#ef4444; color:#fff; cursor:pointer;">Quitar</button>
						</form>
						<button
							type="button"
							onclick="comprarDesdeFavoritos(this)"
							data-id="<?= (int)$p['id']; ?>"
							data-nombre="<?= htmlspecialchars($p['marca'] ?? 'Zapatillas', ENT_QUOTES, 'UTF-8'); ?>"
							data-precio="<?= (float)$p['precio_detal']; ?>"
							data-imagen="<?= htmlspecialchars(trim((string)$p['imagen']), ENT_QUOTES, 'UTF-8'); ?>"
							style="padding:0.55rem 1rem; border:none; border-radius:10px; background:#111827; color:#fff; text-decoration:none; font-weight:600; cursor:pointer;"
						>Comprar</button>
					</div>

					<p style="color: gray;"><?= htmlspecialchars($p['marca']); ?></p>
					<div class="precio">$<?= number_format($p['precio_detal'], 0, ',', '.'); ?></div>
					<p>📦 Stock: <?= (int)$p['stock']; ?></p>
				</div>
			<?php endforeach; ?>
		<?php else: ?>
			<p style="text-align:center;">Aún no tienes productos en favoritos.</p>
		<?php endif; ?>
	</div>
</div>

<script>
function comprarDesdeFavoritos(btn) {
	const id = Number(btn.dataset.id || 0);
	const nombre = btn.dataset.nombre || 'Producto';
	const precio = Number(btn.dataset.precio || 0);
	const imagen = btn.dataset.imagen || '';

	if (!id || !precio) {
		return;
	}

	let carrito = [];
	try {
		carrito = JSON.parse(localStorage.getItem('carrito')) || [];
	} catch (e) {
		carrito = [];
	}

	const existente = carrito.find(item => Number(item.id) === id);
	if (existente) {
		existente.cantidad = Number(existente.cantidad || 0) + 1;
	} else {
		carrito.push({
			id: id,
			nombre: nombre,
			precio: precio,
			imagen: imagen,
			cantidad: 1
		});
	}

	localStorage.setItem('carrito', JSON.stringify(carrito));
	window.location.href = '/KorePrime/cliente/carrito_cliente.php';
}
</script>

<?php require_once __DIR__ . '/_cliente_footer.php'; ?>
