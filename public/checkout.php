<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Métodos de pago</title>
    <link rel="stylesheet" href="/KorePrime/css/checkout.css?v=5">
    <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
</head>

<body>

<?php
$activeMenu = 'catalogo';
require_once __DIR__ . '/../includes/public_header.php';
?>

<div class="checkout-container">
    <div class="checkout-box">

        <h2>Carrito</h2>

        <div id="resumen"></div>

        <h3>Total: $<span id="total">0</span></h3>

        <form id="form">
            <input type="text" name="nombre" placeholder="Nombre completo" required>
            <input type="text" name="cedula" placeholder="Cédula" required>
            <input type="email" name="correo" placeholder="Correo electrónico" required>
            <input type="text" name="celular" placeholder="Celular" required>
            <input type="text" name="direccion" placeholder="Dirección" required>
            <input type="text" name="barrio" placeholder="Barrio" required>
            <input type="text" name="ciudad" placeholder="Ciudad" required>

            <select id="metodo" required>
                <option value="">Método de pago</option>
                <option value="efectivo">Efectivo</option>
                <option value="debito">Tarjeta débito</option>
                <option value="credito">Tarjeta crédito</option>
            </select>

            <div id="tarjeta" style="display:none;">
                <input placeholder="Número de tarjeta">
                <input placeholder="MM/AA">
                <input placeholder="CVV">
            </div>

            <button type="submit">Hacer pedido</button>
        </form>

    </div>
</div>

<script>
let carrito = JSON.parse(localStorage.getItem("carrito")) || [];
let totalGlobal = 0;

function render(){
    let html = "";
    let total = 0;

    carrito.forEach(p => {
        total += p.precio * p.cantidad;

        html += `
        <div class="item-carrito">
            <div class="info-producto">
                <img src="/KorePrime/uploads/${p.imagen}" class="img-mini">
                <span>${p.nombre}</span>
            </div>

            <div class="controles">
                <button onclick="restar(${p.id})">-</button>
                <span>${p.cantidad}</span>
                <button onclick="sumar(${p.id})">+</button>
                <button onclick="eliminar(${p.id})">🗑</button>
            </div>
        </div>
        `;
    });

    totalGlobal = total;

    document.getElementById("resumen").innerHTML = html;
    document.getElementById("total").innerText = total.toLocaleString('es-CO', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
}

function sumar(id){
    let item = carrito.find(p => p.id === id);
    item.cantidad++;
    guardar();
}

function restar(id){
    let item = carrito.find(p => p.id === id);
    item.cantidad--;

    if(item.cantidad <= 0){
        carrito = carrito.filter(p => p.id !== id);
    }

    guardar();
}

function eliminar(id){
    carrito = carrito.filter(p => p.id !== id);
    guardar();
}

function guardar(){
    localStorage.setItem("carrito", JSON.stringify(carrito));
    render();
}

document.getElementById("form").addEventListener("submit", function(e){
    e.preventDefault();

    let form = this;
    let numero = Math.floor(10000 + Math.random() * 90000);
    let orden = "ORD-" + numero;

    if (carrito.length === 0) {
        alert("El carrito está vacío.");
        return;
    }

    let datos = {
        nombre: form.nombre.value,
        cedula: form.cedula.value,
        correo: form.correo.value,
        celular: form.celular.value,
        direccion: form.direccion.value,
        barrio: form.barrio.value,
        ciudad: form.ciudad.value,
        metodo: document.getElementById("metodo").value,
        total: totalGlobal,
        orden: orden,
        carrito: carrito
    };

    fetch("/KorePrime/public/guardar_pedido.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify(datos)
    })
    .then(res => res.json())
    .then(data => {
        if(data.ok){
            
            alert("Pedido realizado ✅\nNúmero de orden: " + orden);
            localStorage.removeItem("carrito");
            window.location.href="/KorePrime/public/catalogo.php";
        } else {
            alert(data.error || "Producto no disponible");
        }
    })
    .catch(() => {
        alert("Error en la conexión ❌");
    });
});

render();

</script>

<?php require_once __DIR__ . '/../includes/public_menu_script.php'; ?>

</body>
</html>