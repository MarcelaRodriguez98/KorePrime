<?php
header("Content-Type: application/json");
require_once "../config/conexion.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["status" => "error"]);
    exit;
}

$orden = $data["orden"];
$nombre = $data["nombre"];
$cedula = $data["cedula"];
$correo = $data["correo"];
$celular = $data["celular"];
$direccion = $data["direccion"];
$barrio = $data["barrio"];
$ciudad = $data["ciudad"];
$producto = $data["producto"];
$cantidad = $data["cantidad"];
$precio = $data["precio"];
$metodo = $data["metodo"];

/* GUARDAR */
$sql = "INSERT INTO ordenes 
(numero_orden,nombre,cedula,correo,celular,direccion,barrio,ciudad,producto,cantidad,precio,metodo_pago)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";

$stmt = $conexion->prepare($sql);
$stmt->execute([
    $orden,$nombre,$cedula,$correo,$celular,
    $direccion,$barrio,$ciudad,
    $producto,$cantidad,$precio,$metodo
]);

/* MENSAJE */
$mensaje = "Orden: $orden\nCliente: $nombre\nProducto: $producto\nCantidad: $cantidad";

/* CORREOS */
mail($correo, "Compra realizada", "Tu número de orden es: $orden");
mail("vendedor@tutienda.com", "Nueva venta", $mensaje);
mail("admin@tutienda.com", "Nueva venta", $mensaje);

echo json_encode(["status"=>"ok"]);
?>