<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . "/config/conexion.php";

$mensaje = "";

if (!isset($_SESSION['usuario_reset'])) {
    header("Location: forgot_password.php");
    exit();
}

$usuario_id = $_SESSION['usuario_reset'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = trim($_POST["password"] ?? "");
    $confirm_password = trim($_POST["confirm_password"] ?? "");

    if ($password === "" || $confirm_password === "") {
        $mensaje = "❌ Completa todos los campos.";
    } elseif ($password !== $confirm_password) {
        $mensaje = "❌ Las contraseñas no coinciden.";
    } else {
        // Verificar que aún exista token válido para ese usuario
        $sqlCheck = "SELECT reset_token FROM usuarios WHERE id = :id AND reset_token IS NOT NULL AND reset_expires > NOW() LIMIT 1";
        $stmtCheck = $conexion->prepare($sqlCheck);
        $stmtCheck->bindParam(":id", $usuario_id, PDO::PARAM_INT);
        $stmtCheck->execute();

        if ($stmtCheck->rowCount() === 0) {
            $mensaje = "❌ El código ya expiró o no es válido. Reinicia el proceso.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $sqlUpdate = "UPDATE usuarios SET password = :password, reset_token = NULL, reset_expires = NULL WHERE id = :id";
            $stmtUpdate = $conexion->prepare($sqlUpdate);
            $stmtUpdate->bindParam(":password", $passwordHash, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":id", $usuario_id, PDO::PARAM_INT);
            $stmtUpdate->execute();

            unset($_SESSION['usuario_reset']);
            unset($_SESSION['reset_email']);

            header("Location: /KorePrime/public/login.php?success=1");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña</title>
    <link rel="stylesheet" href="/KorePrime/css/login.css?v=6">
     <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
</head>
<body>
    <?php
    $activeMenu = 'login';
    require_once __DIR__ . '/includes/public_header.php';
    ?>

    <img src="/KorePrime/uploads/fondo-login.png" class="body-img" alt="fondo">
    <div class="overlay"></div>

    <form class="form-login" method="POST" action="reset_password.php" autocomplete="off" id="resetPasswordForm" novalidate>
        <h2 class="titulo-login">Restablecer contraseña</h2>
        <p class="subtitulo">Ingresa tu nueva contraseña. (Debes haber verificado el código antes.)</p>

        <input class="input-login" type="password" name="password" id="resetPassword" placeholder="Nueva contraseña" required>

        <input class="input-login" type="password" name="confirm_password" id="resetConfirmPassword" placeholder="Confirmar nueva contraseña" required>

        <p id="resetPasswordError" class="error-login" style="text-align:center; display:none;">Las contraseñas no coinciden.</p>

        <button class="btn-login" type="submit">Cambiar contraseña</button>

        <?php if ($mensaje): ?>
            <p class="error-login" style="text-align: center;"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <div class="extra">
            <p><a href="/KorePrime/public/login.php">Volver al inicio de sesión</a></p>
        </div>
    </form>

    <?php require_once __DIR__ . '/includes/public_footer.php'; ?>
    <script>
        const resetForm = document.getElementById('resetPasswordForm');
        const resetPassword = document.getElementById('resetPassword');
        const resetConfirmPassword = document.getElementById('resetConfirmPassword');
        const resetPasswordError = document.getElementById('resetPasswordError');

        const validateResetPasswords = () => {
            if (!resetPassword || !resetConfirmPassword || !resetPasswordError) return true;
            const matches = resetPassword.value === resetConfirmPassword.value;
            if (!matches && resetConfirmPassword.value !== '') {
                resetPasswordError.style.display = 'block';
                resetConfirmPassword.setCustomValidity('Las contraseñas no coinciden.');
                return false;
            }
            resetPasswordError.style.display = 'none';
            resetConfirmPassword.setCustomValidity('');
            return true;
        };

        resetPassword?.addEventListener('input', validateResetPasswords);
        resetConfirmPassword?.addEventListener('input', validateResetPasswords);
        resetForm?.addEventListener('submit', (event) => {
            if (!validateResetPasswords()) {
                event.preventDefault();
            }
        });
    </script>
    <?php require_once __DIR__ . '/includes/public_menu_script.php'; ?>
</body>
</html>