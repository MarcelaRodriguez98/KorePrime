<?php
$pageTitle = 'Configuracion';
$extraStyles = ['/KorePrime/css/catalogo_cliente.css?v=7'];
require_once __DIR__ . '/cliente_header.php';

$configMensaje = '';
$error = '';

$fotoPerfilColumna = false;
$sqlCol = "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'foto_perfil'";
$fotoPerfilColumna = (bool) $conexion->query($sqlCol)->fetchColumn();

$selectCols = "SELECT id, nombre, email, celular";
if ($fotoPerfilColumna) {
    $selectCols .= ", foto_perfil";
}
$selectCols .= " FROM usuarios WHERE id = :id LIMIT 1";

$stmt = $conexion->prepare($selectCols);
$stmt->bindParam(':id', $usuario_id, PDO::PARAM_INT);
$stmt->execute();
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userData) {
    header("Location: /KorePrime/public/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'perfil_cliente') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $celular = trim($_POST['celular'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');
    $removePhoto = isset($_POST['remove_photo']) ? 1 : 0;

    $sqlEmail = "SELECT COUNT(*) FROM usuarios WHERE email = :email AND id != :id";
    $stmtEmail = $conexion->prepare($sqlEmail);
    $stmtEmail->bindParam(':email', $email);
    $stmtEmail->bindParam(':id', $usuario_id, PDO::PARAM_INT);
    $stmtEmail->execute();
    $emailExistente = $stmtEmail->fetchColumn();

    if ($emailExistente > 0) {
        $error = 'El correo ya esta en uso por otro usuario.';
    } elseif ($password !== '' && $password !== $confirmPassword) {
        $error = 'La confirmacion de la contrasena no coincide.';
    } else {
        $sqlUpdate = "UPDATE usuarios SET nombre = :nombre, email = :email, celular = :celular";
        $params = [
            ':nombre' => $nombre,
            ':email' => $email,
            ':celular' => $celular,
            ':id' => $usuario_id,
        ];

        if ($password !== '') {
            $sqlUpdate .= ", password = :password";
            $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($fotoPerfilColumna && $removePhoto) {
            $sqlUpdate .= ", foto_perfil = NULL";
        }

        if ($fotoPerfilColumna && isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $tmpFile = $_FILES['foto_perfil']['tmp_name'];
            $fileName = $_FILES['foto_perfil']['name'];
            $ext = pathinfo($fileName, PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array(strtolower($ext), $allowed, true)) {
                $uploadDir = __DIR__ . '/../uploads';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $targetName = "perfil_{$usuario_id}.{$ext}";
                $targetPath = $uploadDir . '/' . $targetName;
                if (move_uploaded_file($tmpFile, $targetPath)) {
                    $sqlUpdate .= ", foto_perfil = :foto";
                    $params[':foto'] = 'uploads/' . $targetName;
                }
            }
        }

        $sqlUpdate .= " WHERE id = :id";
        $stmtUpdate = $conexion->prepare($sqlUpdate);
        $stmtUpdate->execute($params);

        $_SESSION['nombre'] = $nombre;
        $userData['nombre'] = $nombre;
        $userData['email'] = $email;
        $userData['celular'] = $celular;

        if ($fotoPerfilColumna && $removePhoto) {
            $userData['foto_perfil'] = '';
            $_SESSION['foto_perfil'] = '';
        }

        if ($fotoPerfilColumna && isset($params[':foto'])) {
            $userData['foto_perfil'] = $params[':foto'];
            $_SESSION['foto_perfil'] = $params[':foto'];
        }

        $configMensaje = 'Tus datos se han guardado correctamente.';
    }
}

$fotoPerfilSrc = '';
if (!empty($userData['foto_perfil'])) {
    $fotoPerfilSrc = strpos($userData['foto_perfil'], '/') === 0
        ? $userData['foto_perfil']
        : '/KorePrime/' . ltrim($userData['foto_perfil'], '/');
}
?>

<div class="section-card">
    <div class="profile-header" style="display:flex; flex-direction:column; align-items:center; text-align:center; gap:1rem;">
        <div class="profile-avatar-large" style="width:110px; height:110px;">
            <?php if ($fotoPerfilSrc): ?>
                <img src="<?= htmlspecialchars($fotoPerfilSrc); ?>" alt="Foto de perfil">
            <?php else: ?>
                <span>Perfil</span>
            <?php endif; ?>
        </div>
        <div>
            <h1>Configuracion de perfil</h1>
            <p>Actualiza tu foto, nombre, telefono y contrasena para mantener tu cuenta al dia.</p>
        </div>
    </div>
</div>

<div class="section-card" style="margin-top:1.5rem;">
    <?php if ($configMensaje): ?>
        <div class="alert-message alert-success" style="margin-bottom:1rem; padding:1rem; background:rgba(34,197,94,0.12); border:1px solid rgba(16,185,129,0.25); border-radius:14px; color:#166534;">
            <?= htmlspecialchars($configMensaje); ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-message alert-error" style="margin-bottom:1rem; padding:1rem; background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.25); border-radius:14px; color:#991b1b;">
            <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="configuracion_cliente.php" enctype="multipart/form-data" class="settings-form" id="clienteConfigForm" novalidate>
        <input type="hidden" name="accion" value="perfil_cliente">

        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($userData['nombre']); ?>" required>

        <label for="email">Correo electronico</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($userData['email']); ?>" required>

        <label for="celular">Telefono</label>
        <input type="text" id="celular" name="celular" value="<?= htmlspecialchars($userData['celular']); ?>">

        <label for="password" type="password">Contrasena nueva</label>
        <div class="password-field">
            <input type="password" id="password" name="password" placeholder="Nuevo password" autocomplete="new-password">
            <button type="button" class="password-toggle" data-target="password" aria-label="Mostrar contrasena">Ver</button>
        </div>

        <label for="confirmPassword">Confirmar contrasena</label>
        <div class="password-field">
            <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirmar password" autocomplete="new-password">
            <button type="button" class="password-toggle" data-target="confirmPassword" aria-label="Mostrar confirmacion de contrasena">Ver</button>
        </div>
        <small id="clientePasswordError" style="display:none; color:#b91c1c;">Las contraseñas no coinciden.</small>

        <label for="foto_perfil">Foto de perfil</label>
        <div class="photo-row">
            <div class="photo-preview" id="photoPreview">
                <?php if ($fotoPerfilSrc): ?>
                    <img src="<?= htmlspecialchars($fotoPerfilSrc); ?>" alt="Foto de perfil" class="photo-preview-img">
                <?php else: ?>
                    <span>Sin foto</span>
                <?php endif; ?>
            </div>
            <input type="file" id="foto_perfil" name="foto_perfil" accept="image/png,image/jpeg,image/webp">
        </div>

        <?php if ($fotoPerfilColumna && !empty($userData['foto_perfil'])): ?>
            <label class="checkbox-label">
                <input type="checkbox" name="remove_photo" id="removePhoto"> Quitar foto de perfil
            </label>
        <?php endif; ?>

        <button type="submit" class="btn-submit">Guardar cambios</button>
    </form>
</div>

<script>
    const passwordToggles = document.querySelectorAll('.password-toggle');
    const clienteForm = document.getElementById('clienteConfigForm');
    const clientePassword = document.getElementById('password');
    const clienteConfirmPassword = document.getElementById('confirmPassword');
    const clientePasswordError = document.getElementById('clientePasswordError');
    const photoInput = document.getElementById('foto_perfil');
    const photoPreview = document.getElementById('photoPreview');

    passwordToggles.forEach(toggle => {
        const targetId = toggle.getAttribute('data-target');
        const targetInput = document.getElementById(targetId);
        toggle.addEventListener('click', () => {
            if (!targetInput) return;
            const isPassword = targetInput.type === 'password';
            targetInput.type = isPassword ? 'text' : 'password';
            toggle.setAttribute('aria-label', isPassword ? 'Ocultar contrasena' : 'Mostrar contrasena');
        });
    });

    const validateClientePasswords = () => {
        if (!clientePassword || !clienteConfirmPassword || !clientePasswordError) return true;
        if (clienteConfirmPassword.value === '') {
            clientePasswordError.style.display = 'none';
            clienteConfirmPassword.setCustomValidity('');
            return true;
        }
        const matches = clientePassword.value === clienteConfirmPassword.value;
        if (!matches) {
            clientePasswordError.style.display = 'block';
            clienteConfirmPassword.setCustomValidity('Las contraseñas no coinciden.');
            return false;
        }
        clientePasswordError.style.display = 'none';
        clienteConfirmPassword.setCustomValidity('');
        return true;
    };

    clientePassword?.addEventListener('input', validateClientePasswords);
    clienteConfirmPassword?.addEventListener('input', validateClientePasswords);
    clienteForm?.addEventListener('submit', event => {
        if (!validateClientePasswords()) {
            event.preventDefault();
        }
    });

    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', event => {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = e => {
                photoPreview.innerHTML = '<img src="' + e.target.result + '" alt="Foto de perfil">';
            };
            reader.readAsDataURL(file);
        });
    }
</script>

<?php require_once __DIR__ . '/_cliente_footer.php'; ?>
