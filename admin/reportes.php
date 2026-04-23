<?php
session_start();
require_once __DIR__ . "/../config/conexion.php";

if (!isset($_SESSION['rol']) || strtolower($_SESSION['rol']) !== 'administrador') {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['ajax'])) {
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

    echo json_encode([
        'success' => true,
        'orders' => $pedidos,
        'summary' => $summary,
    ]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reportes</title>
<link rel="stylesheet" href="/KorePrime/css/pedidos.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
.cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-top: 20px; }
.card { background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; padding: 18px; color: #fff; }
.card h3 { margin-bottom: 10px; font-size: 1rem; color: #ccc; }
.card p { font-size: 1.8rem; margin: 0; }
.btn-action { background: linear-gradient(135deg, #22c55e, #16a34a); color: #fff; border: none; padding: 10px 18px; border-radius: 8px; cursor: pointer; transition: 0.25s; }
.btn-action:hover { transform: translateY(-1px); }
#orders-table thead { background: rgba(255,255,255,0.12); }
#orders-table tbody tr:hover { background: rgba(255,255,255,0.08); }
</style>
</head>
<body>
<div class="layout">
<?php
$adminActivePage = 'reportes';
require_once __DIR__ . '/admin_header.php';
?>

<main class="main-content">
<header class="top-bar">
<div class="breadcrumb">Administración > <strong>Reportes</strong></div>
<div class="user-info">Hola, <strong><?= htmlspecialchars($_SESSION['nombre']) ?></strong></div>
</header>

<h1 class="titulo">Reportes de pedidos</h1>

<div class="container-filtros">
    <label>Desde:<br><input type="date" id="start_date"></label>
    <label>Hasta:<br><input type="date" id="end_date"></label>
    <label>Estado:<br>
        <select id="status">
            <option value="">Todos</option>
            <option value="pendiente">Pendiente</option>
            <option value="enviado">Enviado</option>
            <option value="entregado">Entregado</option>
        </select>
    </label>
    <div class="filter-buttons" style="margin-left:auto; align-items:center; gap: 8px;">
        <button class="btn-buscar" id="btnBuscar">Buscar</button>
        <button class="btn-clear" id="btnLimpiar">Limpiar</button>
        <button class="btn-action" id="btnExportPDF">Descargar PDF</button>
        <button class="btn-action" id="btnExportExcel">Descargar Excel</button>
    </div>
</div>

<div class="cards" id="summary-cards">
    <div class="card"><h3>Pedidos</h3><p id="summary-orders">0</p></div>
    <div class="card"><h3>Total ventas</h3><p id="summary-revenue">$0</p></div>
    <div class="card"><h3>Pendientes</h3><p id="summary-pending">0</p></div>
    <div class="card"><h3>Enviados</h3><p id="summary-sent">0</p></div>
    <div class="card"><h3>Entregados</h3><p id="summary-delivered">0</p></div>
</div>

<div class="box" style="margin-top:20px;">
    <h2>Pedidos registrados</h2>
    <table id="orders-table">
        <thead>
            <tr>
                <th>Orden</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Contacto</th>
                <th>Total</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody id="orders-body">
            <tr><td colspan="6">Cargando...</td></tr>
        </tbody>
    </table>
</div>
</main>
</div>

<script>
const ordersBody = document.getElementById('orders-body');
const summaryOrders = document.getElementById('summary-orders');
const summaryRevenue = document.getElementById('summary-revenue');
const summaryPending = document.getElementById('summary-pending');
const summarySent = document.getElementById('summary-sent');
const summaryDelivered = document.getElementById('summary-delivered');
const btnBuscar = document.getElementById('btnBuscar');
const btnLimpiar = document.getElementById('btnLimpiar');
const btnExportPDF = document.getElementById('btnExportPDF');
const btnExportExcel = document.getElementById('btnExportExcel');
let currentOrders = [];

function formatCurrency(value) {
    return new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0 }).format(value);
}

async function cargarReportes() {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    const status = document.getElementById('status').value;
    const params = new URLSearchParams({ ajax: 1, start_date: startDate, end_date: endDate, status });

    const response = await fetch(`reportes.php?${params.toString()}`);
    const data = await response.json();

    if (!data.success) {
        ordersBody.innerHTML = '<tr><td colspan="6">Error al cargar los reportes.</td></tr>';
        return;
    }

    currentOrders = data.orders;
    renderResumen(data.summary);
    renderTabla(currentOrders);
}

function renderResumen(summary) {
    summaryOrders.textContent = summary.totalOrders;
    summaryRevenue.textContent = formatCurrency(summary.totalRevenue);
    summaryPending.textContent = summary.pending;
    summarySent.textContent = summary.sent;
    summaryDelivered.textContent = summary.delivered;
}

function renderTabla(orders) {
    if (orders.length === 0) {
        ordersBody.innerHTML = '<tr><td colspan="6">No hay pedidos que coincidan con el filtro.</td></tr>';
        return;
    }

    ordersBody.innerHTML = orders.map(order => `
        <tr>
            <td>${order.codigo_orden}</td>
            <td>${new Date(order.fecha).toLocaleString('es-CO', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' })}</td>
            <td>${order.nombre_cliente}</td>
            <td>${order.email_cliente}<br>${order.celular_cliente}</td>
            <td>${formatCurrency(order.total)}</td>
            <td>${order.estado}</td>
        </tr>
    `).join('');
}

function limpiarFiltros() {
    document.getElementById('start_date').value = '';
    document.getElementById('end_date').value = '';
    document.getElementById('status').value = '';
    cargarReportes();
}

function buildExportUrl(type) {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    const status = document.getElementById('status').value;
    const params = new URLSearchParams({ start_date: startDate, end_date: endDate, status });
    return `reportes_${type}.php?${params.toString()}`;
}

function exportarPDF() {
    if (!currentOrders.length) {
        alert('No hay pedidos para exportar.');
        return;
    }
    window.location.href = buildExportUrl('pdf');
}

function exportarExcel() {
    if (!currentOrders.length) {
        alert('No hay pedidos para exportar.');
        return;
    }
    window.location.href = buildExportUrl('excel');
}

btnBuscar.addEventListener('click', function(e) {
    e.preventDefault();
    cargarReportes();
});

btnLimpiar.addEventListener('click', function(e) {
    e.preventDefault();
    limpiarFiltros();
});

btnExportPDF.addEventListener('click', function(e) {
    e.preventDefault();
    exportarPDF();
});

btnExportExcel.addEventListener('click', function(e) {
    e.preventDefault();
    exportarExcel();
});

window.addEventListener('DOMContentLoaded', cargarReportes);
</script>
</body>
</html>
