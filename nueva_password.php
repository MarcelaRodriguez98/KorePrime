<?php
session_start();
require_once __DIR__ . "/config/conexion.php";

$mensaje = "";

// Verificar si viene de la validación del código
if (!isset($_SESSION['usuario_reset'])) {
    header("Location: forgot_password.php");
    exit();
}

$usuario_id = $_SESSION['usuario_reset'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = trim($_POST['password']);
    $confirmar = trim($_POST['confirmar']);

    if ($password === "" || $confirmar === "") {
        $mensaje = "❌ Todos los campos son obligatorios";
    } elseif ($password !== $confirmar) {
        $mensaje = "❌ Las contraseñas no coinciden";
    } else {

        // Encriptar contraseña
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Actualizar en BD y limpiar token
        $sql = "UPDATE usuarios 
                SET password = :password, 
                    reset_token = NULL, 
                    reset_expires = NULL 
                WHERE id = :id";

        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(":password", $passwordHash);
        $stmt->bindParam(":id", $usuario_id);
        $stmt->execute();

        // Limpiar sesión
        unset($_SESSION['usuario_reset']);
        unset($_SESSION['reset_email']);

        // Redirigir al login
        header("Location: /KorePrime/public/login.php?success=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva contraseña</title>
     <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
</head>
<body>

<h2>Cambiar contraseña</h2>

<form method="POST" id="nuevaPasswordForm" novalidate>
    <input type="password" name="password" id="nuevaPassword" placeholder="Nueva contraseña" required><br><br>
    <input type="password" name="confirmar" id="nuevaConfirmar" placeholder="Confirmar contraseña" required><br><br>
    <p id="nuevaPasswordError" style="color:red; display:none;">Las contraseñas no coinciden.</p>
    <button type="submit">Guardar contraseña</button>
</form>

<?php if ($mensaje): ?>
<p style="color:red;"><?php echo $mensaje; ?></p>
<?php endif; ?>

<script>
    const nuevaForm = document.getElementById('nuevaPasswordForm');
    const nuevaPassword = document.getElementById('nuevaPassword');
    const nuevaConfirmar = document.getElementById('nuevaConfirmar');
    const nuevaPasswordError = document.getElementById('nuevaPasswordError');

    const validarNuevaPassword = () => {
        const coincide = nuevaPassword.value === nuevaConfirmar.value;
        if (!coincide && nuevaConfirmar.value !== '') {
            nuevaPasswordError.style.display = 'block';
            nuevaConfirmar.setCustomValidity('Las contraseñas no coinciden.');
            return false;
        }
        nuevaPasswordError.style.display = 'none';
        nuevaConfirmar.setCustomValidity('');
        return true;
    };

    nuevaPassword?.addEventListener('input', validarNuevaPassword);
    nuevaConfirmar?.addEventListener('input', validarNuevaPassword);
    nuevaForm?.addEventListener('submit', (event) => {
        if (!validarNuevaPassword()) {
            event.preventDefault();
        }
    });
</script>

</body>
</html>