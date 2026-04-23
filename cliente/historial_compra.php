<?php
$pageTitle = 'Historial de compras';
require_once __DIR__ . '/cliente_header.php';

$pedidosStmt = $conexion->prepare('SELECT id, codigo_orden, total, estado, metodo_pago, fecha FROM pedidos WHERE usuario_id = :usuario_id ORDER BY fecha DESC');
$pedidosStmt->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
$pedidosStmt->execute();
$pedidos = $pedidosStmt->fetchAll(PDO::FETCH_ASSOC);

$detallesPorPedido = [];

if (count($pedidos) > 0) {
	$pedidoIds = array_map(static function ($pedido) {
		return (int) $pedido['id'];
	}, $pedidos);

	$placeholders = implode(',', array_fill(0, count($pedidoIds), '?'));
	$detallesSql = "SELECT dp.pedido_id, dp.producto_id, dp.cantidad, p.marca, p.imagen, p.precio_detal
		FROM detalle_pedido dp
		LEFT JOIN productos p ON p.id = dp.producto_id
		WHERE dp.pedido_id IN ($placeholders)
		ORDER BY dp.id ASC";

	$detallesStmt = $conexion->prepare($detallesSql);
	$detallesStmt->execute($pedidoIds);
	$detalles = $detallesStmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($detalles as $detalle) {
		$pedidoId = (int) $detalle['pedido_id'];
		if (!isset($detallesPorPedido[$pedidoId])) {
			$detallesPorPedido[$pedidoId] = [];
		}
		$detallesPorPedido[$pedidoId][] = $detalle;
	}
}

function estadoClase(string $estado): string
{
	$estado = strtolower(trim($estado));
	if ($estado === 'entregado') {
		return 'principal';
	}
	if ($estado === 'enviado') {
		return 'secundario';
	}
	return 'secundario';
}

$whatsappNumero = '573154821432';
?>

<div class="section-card">
	<h2>Historial de compras</h2>
	<p class="metodos-intro">Aquí puedes revisar tus pedidos anteriores con el detalle de productos comprados.</p>
</div>

<?php if (count($pedidos) === 0): ?>
	<div class="section-card pagos-pendientes-card">
		<p>No tienes compras registradas todavía.</p>
	</div>
<?php else: ?>
	<?php foreach ($pedidos as $pedido): ?>
		<?php
		$pedidoId = (int) $pedido['id'];
		$detalles = $detallesPorPedido[$pedidoId] ?? [];
		$codigoOrden = (string) ($pedido['codigo_orden'] ?: ('ORD-' . $pedidoId));
		$mensajeReembolso = "Hola, necesito solicitar una devolucion/reembolso del pedido " . $codigoOrden . ".";
		$waUrl = 'https://wa.me/' . $whatsappNumero . '?text=' . rawurlencode($mensajeReembolso);
		?>
		<div class="section-card pagos-pendientes-card">
			<div class="metodo-card-header" style="margin-bottom: 0.85rem;">
				<div>
					<p class="metodo-titular">Orden: <?= htmlspecialchars($pedido['codigo_orden'] ?: ('ORD-' . $pedidoId)); ?></p>
					<p class="metodo-detalle">Fecha: <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $pedido['fecha']))); ?></p>
					<p class="metodo-detalle">Método: <?= htmlspecialchars((string) $pedido['metodo_pago']); ?></p>
				</div>
				<div style="text-align:right;">
					<span class="metodo-badge <?= estadoClase((string) $pedido['estado']); ?>"><?= htmlspecialchars((string) $pedido['estado']); ?></span>
					<p class="metodo-titular" style="margin-top:0.55rem;">Total: $<?= number_format((float) $pedido['total'], 0, ',', '.'); ?></p>
					<a href="<?= htmlspecialchars($waUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn-reembolso">Devolucion/Reembolso</a>
				</div>
			</div>

			<div class="table-responsive">
				<table class="table-list">
					<thead>
						<tr>
							<th>Producto</th>
							<th>Cantidad</th>
							<th>Precio unidad</th>
							<th>Subtotal</th>
						</tr>
					</thead>
					<tbody>
						<?php if (count($detalles) === 0): ?>
							<tr>
								<td colspan="4" style="text-align:center;">No hay detalle de productos para este pedido.</td>
							</tr>
						<?php else: ?>
							<?php foreach ($detalles as $detalle): ?>
								<?php
								$cantidad = (int) ($detalle['cantidad'] ?? 0);
								$precioUnitario = (float) ($detalle['precio_detal'] ?? 0);
								$subtotal = $cantidad * $precioUnitario;
								$imagen = trim((string) ($detalle['imagen'] ?? ''));
								?>
								<tr>
									<td>
										<div class="carrito-producto-cell">
											<?php if ($imagen !== ''): ?>
												<img src="/KorePrime/uploads/<?= htmlspecialchars($imagen); ?>" alt="<?= htmlspecialchars((string) ($detalle['marca'] ?? 'Producto')); ?>" class="carrito-producto-thumb">
											<?php else: ?>
												<div class="carrito-producto-thumb" style="display:grid;place-items:center;color:#9ca3af;font-size:0.72rem;">Sin img</div>
											<?php endif; ?>
											<span class="carrito-producto-nombre"><?= htmlspecialchars((string) ($detalle['marca'] ?? 'Producto')); ?></span>
										</div>
									</td>
									<td><?= $cantidad; ?></td>
									<td>$<?= number_format($precioUnitario, 0, ',', '.'); ?></td>
									<td>$<?= number_format($subtotal, 0, ',', '.'); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	<?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/_cliente_footer.php'; ?>
