<?php
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . "/config/conexion.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Limpiar sesión anterior para forzar nueva verificación
    unset($_SESSION['usuario_reset']);
    unset($_SESSION['reset_email']);
    unset($_SESSION['reset_token_display']);
    
    $metodo = trim($_POST["metodo"] ?? "email");
    $email = trim($_POST["email"] ?? "");
    $celular = trim($_POST["celular"] ?? "");

    if ($metodo === "email" && $email !== "") {

        // Verificar si el email existe
        $sql = "SELECT id, nombre FROM usuarios WHERE email = :email LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {

            // Generar token como string
            $token = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Guardar token en BD de forma segura
            $sqlUpdate = "UPDATE usuarios 
                          SET reset_token = :token, reset_expires = :expires 
                          WHERE id = :id";
            $stmtUpdate = $conexion->prepare($sqlUpdate);
            $stmtUpdate->bindParam(":token", $token, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":expires", $expires, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":id", $usuario['id'], PDO::PARAM_INT);
            $stmtUpdate->execute();

            // 📧 Enviar correo con PHPMailer
            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'marcelarodriguezbonil5@gmail.com'; // ← Mi correo
                $mail->Password = 'xcupmbywsjenunri';     // ← Contraseña de aplicación
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('marcelarodriguezbonil5@gmail.com', 'KorePrime');
                $mail->addAddress($email, $usuario['nombre']);

                $mail->isHTML(true);
                $mail->Subject = 'Recuperar contraseña';

                $mail->Body = "<h3>Hola {$usuario['nombre']}</h3>"
                    . "<p>Tu código de recuperación es:</p>"
                    . "<h1 style='letter-spacing: 5px;'>$token</h1>"
                    . "<p>Este código expira en 1 hora.</p>"
                    . "<p><a href='http://localhost/KorePrime/verificar_codigo.php'>Haz clic aquí para restablecer tu contraseña</a></p>";

                $mail->send();

               $_SESSION['reset_email'] = $email;
                header("Location: verificar_codigo.php");
                exit();

            } catch (Exception $e) {
                // Si falla SMTP, NO mostrar código en pantalla (seguridad)
                // Solo mostrar mensaje de error y permitir reenviar
                $mensaje = "❌ Error al enviar el correo. Verifica tu conexión a internet o intenta de nuevo.";
                // No guardar token en sesión para evitar mostrarlo
            }

        } else {
            $mensaje = "❌ Correo electrónico no encontrado.";
        }

    } elseif ($metodo === "celular" && $celular !== "") {

        // Verificar celular
        $sql = "SELECT id, nombre, email FROM usuarios WHERE celular = :celular LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(":celular", $celular);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {

           $token = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $sqlUpdate = "UPDATE usuarios 
                          SET reset_token = :token, reset_expires = :expires 
                          WHERE id = :id";
            $stmtUpdate = $conexion->prepare($sqlUpdate);
            $stmtUpdate->bindParam(":token", $token, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":expires", $expires, PDO::PARAM_STR);
            $stmtUpdate->bindParam(":id", $usuario['id'], PDO::PARAM_INT);
            $stmtUpdate->execute();

            // Guardar email en sesión para seguir con verificación
            $_SESSION['reset_email'] = $usuario['email'];
            $_SESSION['reset_token_display'] = $token;
            header("Location: verificar_codigo.php");
            exit();

        } else {
            $mensaje = "Número de celular no encontrado.";
        }

    } else {
        $mensaje = "Selecciona un método y completa el campo.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Olvidé mi contraseña</title>
    <link rel="stylesheet" href="/KorePrime/css/login.css?v=5">
    <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
</head>
<body>

<?php
$activeMenu = 'login';
require_once __DIR__ . '/includes/public_header.php';
?>

    <img src="/KorePrime/uploads/fondo-login.png" class="body-img" alt="fondo">
<div class="overlay"></div>

<form class="form-login" method="POST" action="forgot_password.php" autocomplete="off">
    <h2 class="titulo-login">Recuperar contraseña</h2>
    <p class="subtitulo">Selecciona cómo recibir el código</p>

    <select class="input-login" name="metodo" id="metodo" required>
        <option value="email">Correo electrónico</option>
        <option value="celular">Número de celular</option>
    </select>

    <input class="input-login" type="email" name="email" id="email" placeholder="Correo electrónico">

    <input class="input-login" type="tel" name="celular" id="celular" placeholder="Número de celular" style="display:none;">

    <button class="btn-login" type="submit">Enviar código</button>

    <?php if ($mensaje): ?>
        <p class="error-login" style="text-align:center;"><?php echo htmlspecialchars($mensaje); ?></p>
    <?php endif; ?>

    <div class="extra">
        <p><a href="/KorePrime/public/login.php">Volver al inicio de sesión</a></p>
    </div>
</form>

<?php require_once __DIR__ . '/includes/public_footer.php'; ?>

<script>
document.getElementById('metodo').addEventListener('change', function() {
    var metodo = this.value;
    var emailField = document.getElementById('email');
    var celularField = document.getElementById('celular');

    if (metodo === 'email') {
        emailField.style.display = 'block';
        emailField.required = true;
        celularField.style.display = 'none';
        celularField.required = false;
    } else {
        emailField.style.display = 'none';
        emailField.required = false;
        celularField.style.display = 'block';
        celularField.required = true;
    }
});

</script>

<?php require_once __DIR__ . '/includes/public_menu_script.php'; ?>

</body>
</html>