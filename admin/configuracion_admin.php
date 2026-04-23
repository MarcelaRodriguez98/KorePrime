<?php
session_start();

if (!isset($_SESSION['rol']) || strtolower(trim($_SESSION['rol'])) !== 'administrador') {
    header("Location: /KorePrime/public/login.php");
    exit;
}

require_once __DIR__ . "/../config/conexion.php";

$userId = $_SESSION['id'] ?? null;
if (!$userId) {
    header("Location: /KorePrime/public/login.php");
    exit;
}

$message = '';
$error = '';

$sql = "SELECT id, nombre, email, celular FROM usuarios WHERE id = :id LIMIT 1";
$stmt = $conexion->prepare($sql);
$stmt->bindParam(':id', $userId, PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: /KorePrime/public/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $celular = trim($_POST['celular'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

if ($nombre === '' || $email === '') {
    $error = 'Nombre y correo son obligatorios.';
} elseif ($password !== '' && $password !== $confirmPassword) {
    $error = 'La confirmación de la contraseña no coincide.';
} elseif ($password === '' && $confirmPassword !== '') {
    $error = 'Ingresa la contraseña nueva y confirmala correctamente.';
} else {
    $updateFields = 'nombre = :nombre, email = :email, celular = :celular';
    $params = [
        ':nombre' => $nombre,
        ':email' => $email,
        ':celular' => $celular,
        ':id' => $userId,
    ];

if ($password !== '') {
    $updateFields .= ', password = :password';
    $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
}

$sqlUpdate = "UPDATE usuarios SET {$updateFields} WHERE id = :id";
$stmtUpdate = $conexion->prepare($sqlUpdate);
if ($stmtUpdate->execute($params)) {
    $message = 'Datos actualizados correctamente.';
    $_SESSION['nombre'] = $nombre;
    $user['nombre'] = $nombre;
    $user['email'] = $email;
    $user['celular'] = $celular;
} else {
    $error = 'No se pudo guardar la configuración. Intente nuevamente.';
}
}
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Configuración Admin</title>
<link rel="stylesheet" href="../css/dashboard.css">
<link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="bg"></div>
<div class="layout">
<?php
$adminActivePage = 'configuracion';
require_once __DIR__ . '/admin_header.php';
?>
<main class="main config-page">
    <header class="header">
        <div class="breadcrumb">Administración > <strong>Configuración</strong></div>
        <div class="user-info">
            ¡Hola, <strong><?= htmlspecialchars($_SESSION['nombre']); ?></strong>!
        </div>
    </header>
    <section class="content config-card">
        <div class="config-header">
            <div>
                <h1>Configuración del administrador</h1>
                <p>Actualiza tu perfil, correo, teléfono y contraseña para el acceso al panel administrativo.</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert-message alert-success">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-message alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="configuracion_admin.php" autocomplete="off" class="settings-form" id="adminConfigForm" novalidate>
            <div class="form-group">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($user['nombre']); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']); ?>" required>
            </div>
            <div class="form-group">
                <label for="celular">Teléfono</label>
                <input type="text" id="celular" name="celular" value="<?= htmlspecialchars($user['celular']); ?>">
            </div>
            <div class="form-group">
                <label for="password">Contraseña nueva</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" autocomplete="new-password">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Mostrar contraseña">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirmar contraseña nueva</label>
                <div class="password-field">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Vuelve a escribir la nueva contraseña" autocomplete="new-password">
                    <button type="button" class="toggle-password" id="toggleConfirmPassword" aria-label="Mostrar contraseña">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <small id="adminPasswordError" style="display:none; color:#fecaca;">Las contraseñas no coinciden.</small>
            </div>
            <button type="submit" class="btn-action btn-save">Guardar cambios</button>
        </form>
    </section>
        </main>
        <?php require_once __DIR__ . '/admin_footer.php'; ?>
    </div>
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const confirmPasswordInput = document.getElementById('confirm_password');

        const setupToggle = (toggleButton, inputField) => {
            if (!toggleButton || !inputField) return;
            toggleButton.addEventListener('click', () => {
                const isPassword = inputField.type === 'password';
                inputField.type = isPassword ? 'text' : 'password';
                const icon = toggleButton.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                }
                toggleButton.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });
        };

        setupToggle(togglePassword, passwordInput);
        setupToggle(toggleConfirmPassword, confirmPasswordInput);

        const adminForm = document.getElementById('adminConfigForm');
        const adminPasswordError = document.getElementById('adminPasswordError');

        const validateAdminPasswords = () => {
            if (!passwordInput || !confirmPasswordInput || !adminPasswordError) return true;
            if (confirmPasswordInput.value === '') {
                adminPasswordError.style.display = 'none';
                confirmPasswordInput.setCustomValidity('');
                return true;
            }
            const matches = passwordInput.value === confirmPasswordInput.value;
            if (!matches) {
                adminPasswordError.style.display = 'block';
                confirmPasswordInput.setCustomValidity('Las contraseñas no coinciden.');
                return false;
            }
            adminPasswordError.style.display = 'none';
            confirmPasswordInput.setCustomValidity('');
            return true;
        };

        passwordInput?.addEventListener('input', validateAdminPasswords);
        confirmPasswordInput?.addEventListener('input', validateAdminPasswords);
        adminForm?.addEventListener('submit', (event) => {
            if (!validateAdminPasswords()) {
                event.preventDefault();
            }
        });
    </script>
</body>
</html>
