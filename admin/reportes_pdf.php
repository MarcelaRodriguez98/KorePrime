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

$summary = [
    'totalOrders' => 0,
    'totalRevenue' => 0,
    'pending' => 0,
    'sent' => 0,
    'delivered' => 0,
];

foreach ($pedidos as $pedido) {
    $summary['totalOrders']++;
    $summary['totalRevenue'] += floatval($pedido['total']);
    switch ($pedido['estado']) {
        case 'pendiente':
            $summary['pending']++;
            break;
        case 'enviado':
            $summary['sent']++;
            break;
        case 'entregado':
            $summary['delivered']++;
            break;
    }
}

$headers = ['Orden', 'Fecha', 'Cliente', 'Contacto', 'Total', 'Estado'];

$pdfContent = buildPdf('Reporte de pedidos', $summary, $headers, $pedidos);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="reporte_pedidos.pdf"');
echo $pdfContent;
exit;

function buildPdf(string $title, array $summary, array $headers, array $rows): string
{
    $contentLines = [];
    $contentLines[] = 'BT';
    $contentLines[] = '/F1 16 Tf';
    $contentLines[] = '50 820 Td';
    $contentLines[] = '(' . pdfEscape($title) . ') Tj';
    $contentLines[] = '/F1 10 Tf';
    $contentLines[] = '0 -18 Td';
    $contentLines[] = '(' . pdfEscape('Pedidos totales: ' . $summary['totalOrders']) . ') Tj';
    $contentLines[] = '0 -18 Td';
    $contentLines[] = '(' . pdfEscape('Total ventas: ' . number_format($summary['totalRevenue'], 0, ',', '.')) . ') Tj';
    $contentLines[] = '0 -18 Td';
    $contentLines[] = '(' . pdfEscape('Pendientes: ' . $summary['pending']) . ') Tj';
    $contentLines[] = '0 -18 Td';
    $contentLines[] = '(' . pdfEscape('Enviados: ' . $summary['sent']) . ') Tj';
    $contentLines[] = '0 -18 Td';
    $contentLines[] = '(' . pdfEscape('Entregados: ' . $summary['delivered']) . ') Tj';
    $contentLines[] = 'ET';

    $lineY = 690;
    $contentLines[] = 'BT';
    $contentLines[] = '/F1 10 Tf';
    addTextLine($contentLines, 50, $lineY, $headers[0]);
    addTextLine($contentLines, 120, $lineY, $headers[1]);
    addTextLine($contentLines, 210, $lineY, $headers[2]);
    addTextLine($contentLines, 330, $lineY, $headers[3]);
    addTextLineRight($contentLines, 520, $lineY, $headers[4]);
    addTextLineRight($contentLines, 585, $lineY, $headers[5]);
    $lineY -= 22;

    foreach ($rows as $row) {
        if ($lineY < 60) {
            break;
        }
        addTextLine($contentLines, 50, $lineY, $row['codigo_orden'] ?? '');
        addTextLine($contentLines, 120, $lineY, fechaTexto($row['fecha'] ?? ''));
        addTextLine($contentLines, 210, $lineY, truncateText($row['nombre_cliente'] ?? '', 24));
        addTextLine($contentLines, 330, $lineY, truncateText(trim(($row['email_cliente'] ?? '') . ' / ' . ($row['celular_cliente'] ?? '')), 36));
        addTextLineRight($contentLines, 520, $lineY, '$' . number_format(floatval($row['total'] ?? 0), 0, ',', '.'));
        addTextLineRight($contentLines, 585, $lineY, $row['estado'] ?? '');
        $lineY -= 18;
    }

    $contentLines[] = 'ET';
    $stream = implode("\n", $contentLines);
    $objects = [];
    $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objects[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
    $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>";
    $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
    $objects[] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $index => $object) {
        $offsets[$index + 1] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= sprintf("%010d 65535 f \n", 0);
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";
    return $pdf;
}

function pdfEscape(string $text): string
{
    $text = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
    $text = str_replace(["\\", '(', ')', "\n", "\r"], ['\\\\', '\\(', '\\)', ' ', ' '], $text);
    return $text;
}

function truncateText(string $text, int $maxLength): string
{
    $text = trim($text);
    if (mb_strlen($text, 'UTF-8') <= $maxLength) {
        return $text;
    }
    return mb_substr($text, 0, $maxLength - 3, 'UTF-8') . '...';
}

function addTextLineRight(array &$lines, int $rightX, int $y, string $text, int $fontSize = 10): void
{
    $textWidth = mb_strlen($text, 'UTF-8') * ($fontSize * 0.55);
    $x = max(0, $rightX - (int)$textWidth);
    $lines[] = "1 0 0 1 $x $y Tm";
    $lines[] = "(" . pdfEscape($text) . ") Tj";
}

function addTextLine(array &$lines, int $x, int $y, string $text): void
{
    $lines[] = "1 0 0 1 $x $y Tm";
    $lines[] = "(" . pdfEscape($text) . ") Tj";
}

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
