<?php
session_start();
require_once __DIR__ . "/../config/conexion.php";

if (!isset($_SESSION['rol']) || strtolower($_SESSION['rol']) !== 'administrador') {
    header("Location: ../index.php");
    exit;
}

$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');
$status = trim($_GET['status'] ?? '');

$sql = "SELECT p.*, u.nombre AS nombre_usuario
        FROM pedidos p
        LEFT JOIN usuarios u ON p.usuario_id = u.id
        WHERE 1=1";
$params = [];

if ($start_date !== '') {
    $sql .= " AND DATE(p.fecha) >= ?";
    $params[] = $start_date;
}

if ($end_date !== '') {
    $sql .= " AND DATE(p.fecha) <= ?";
    $params[] = $end_date;
}

if ($status !== '') {
    $sql .= " AND p.estado = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.fecha DESC";
$stmt = $conexion->prepare($sql);
$stmt->execute($params);
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="reporte_pedidos.xls"');
echo "\xEF\xBB\xBF";

function safeCell($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

echo "<html><head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=UTF-8\" /></head><body>\n";
echo "<table border=\"1\" cellspacing=\"0\" cellpadding=\"4\">\n";
echo "<tr>";
echo "<th>Orden</th>";
echo "<th>Fecha</th>";
echo "<th>Cliente</th>";
echo "<th>Contacto</th>";
echo "<th>Total</th>";
echo "<th>Estado</th>";
echo "</tr>\n";

foreach ($pedidos as $pedido) {
    echo "<tr>";
    echo "<td>" . safeCell($pedido['codigo_orden'] ?? '') . "</td>";
    echo "<td>" . safeCell(fechaTexto($pedido['fecha'] ?? '')) . "</td>";
    echo "<td>" . safeCell($pedido['nombre_cliente'] ?? '') . "</td>";
    echo "<td>" . safeCell(($pedido['email_cliente'] ?? '') . ' / ' . ($pedido['celular_cliente'] ?? '')) . "</td>";
    echo "<td>" . safeCell('$' . number_format(floatval($pedido['total'] ?? 0), 0, ',', '.')) . "</td>";
    echo "<td>" . safeCell($pedido['estado'] ?? '') . "</td>";
    echo "</tr>\n";
}

echo "</table>\n";
echo "</body></html>";
exit;

function fechaTexto(string $fecha): string
{
    if (trim($fecha) === '') {
        return '';
    }
    $date = date_create($fecha);
    if ($date === false) {
        return $fecha;
    }
    return date_format($date, 'd/m/Y H:i');
}
