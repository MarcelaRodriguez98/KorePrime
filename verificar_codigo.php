<?php
session_start();
require_once __DIR__ . "/config/conexion.php";

$mensaje = "";

if (isset($_SESSION['usuario_reset'])) {
    // Ya pasó verificación, redirige al formulario seguro
    header("Location: reset_password.php");
    exit();
}

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $codigo = trim($_POST['codigo'] ?? '');
    
    // Estandarizar: asegurar que sea string de 6 dígitos
    $codigo = str_pad($codigo, 6, '0', STR_PAD_LEFT);

    // Validar que sea número de 6 dígitos
    if (!preg_match('/^\d{6}$/', $codigo)) {
        $mensaje = "❌ El código debe ser de 6 dígitos";
    } else {
        // DEBUG: Verificar qué datos se están usando
        error_log("DEBUG - Email: $email, Código: $codigo");
        
        // Primero: verificar si existe token para este email
        $sqlCheck = "SELECT reset_token, reset_expires FROM usuarios WHERE email = :email";
        $stmtCheck = $conexion->prepare($sqlCheck);
        $stmtCheck->bindParam(":email", $email, PDO::PARAM_STR);
        $stmtCheck->execute();
        $tokenData = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        
        error_log("DEBUG - Token en BD: " . ($tokenData['reset_token'] ?? 'NULL') . ", Expira: " . ($tokenData['reset_expires'] ?? 'NULL'));
        
        // Ahora hacer la consulta completa
        $sql = "SELECT * FROM usuarios 
                WHERE email = :email 
                AND reset_token = :token 
                AND reset_expires > NOW()";

        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(":email", $email, PDO::PARAM_STR);
        $stmt->bindParam(":token", $codigo, PDO::PARAM_STR);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            $_SESSION['usuario_reset'] = $usuario['id'];
            unset($_SESSION['reset_email']);
            header("Location: reset_password.php");
            exit();
        } else {
            $mensaje = "❌ Código inválido o expirado";
            error_log("DEBUG - Consulta falló. Email: $email, Código ingresado: $codigo");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar codigo</title>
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

<form class="form-login" method="POST" action="verificar_codigo.php" autocomplete="off">
    <h2 class="titulo-login">Verificar codigo</h2>
    <p class="subtitulo">Ingresa el codigo de 6 digitos enviado a tu correo.</p>

    <input class="input-login" type="text" name="codigo" placeholder="Codigo de 6 digitos" inputmode="numeric" maxlength="6" pattern="\d{6}" title="Seis digitos" required>

    <button class="btn-login" type="submit">Verificar</button>

    <?php if ($mensaje): ?>
        <p class="error-login" style="text-align:center;"><strong><?php echo htmlspecialchars($mensaje); ?></strong></p>
    <?php endif; ?>

    <div class="extra">
        <p><a href="forgot_password.php">Volver a enviar codigo</a></p>
        <p><a href="/KorePrime/public/login.php">Volver al inicio de sesion</a></p>
    </div>
</form>

<?php require_once __DIR__ . '/includes/public_footer.php'; ?>
<?php require_once __DIR__ . '/includes/public_menu_script.php'; ?>
</body>
</html>