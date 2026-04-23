<?php
$pageTitle = 'Métodos de pago';
require_once __DIR__ . '/cliente_header.php';

$sqlCreate = "CREATE TABLE IF NOT EXISTS metodos_pago (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    titular VARCHAR(255) NOT NULL,
    banco VARCHAR(100) NOT NULL,
    numero VARCHAR(50) NOT NULL,
    fecha_expiracion VARCHAR(5) DEFAULT NULL,
    cvc VARCHAR(3) DEFAULT NULL,
    tipo VARCHAR(50) NOT NULL,
    es_principal TINYINT(1) NOT NULL DEFAULT 0,
    cuenta_reembolso VARCHAR(255) DEFAULT NULL,
    creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
)";
$conexion->exec($sqlCreate);

$hasFechaExp = (bool) $conexion->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'metodos_pago' AND COLUMN_NAME = 'fecha_expiracion'")->fetchColumn();
if (!$hasFechaExp) {
    $conexion->exec("ALTER TABLE metodos_pago ADD COLUMN fecha_expiracion VARCHAR(5) DEFAULT NULL AFTER numero");
}

$hasCvc = (bool) $conexion->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'metodos_pago' AND COLUMN_NAME = 'cvc'")->fetchColumn();
if (!$hasCvc) {
    $conexion->exec("ALTER TABLE metodos_pago ADD COLUMN cvc VARCHAR(3) DEFAULT NULL AFTER fecha_expiracion");
}

$errorMetodo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accion']) && $_POST['accion'] === 'guardar_metodo') {
        $titular = trim($_POST['titular'] ?? '');
        $banco = trim($_POST['banco'] ?? '');
        $numero = trim($_POST['numero'] ?? '');
        $tipo = trim($_POST['tipo'] ?? '');
        $principal = isset($_POST['principal']) ? 1 : 0;
        $reembolso = trim($_POST['reembolso'] ?? '');
        $fechaExpiracion = strtoupper(trim($_POST['fecha_expiracion'] ?? ''));
        $cvc = trim($_POST['cvc'] ?? '');

        $esTarjeta = in_array($tipo, ['Tarjeta de crédito', 'Tarjeta débito'], true);

        if ($esTarjeta) {
            if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $fechaExpiracion)) {
                $errorMetodo = 'La fecha de expiración debe tener formato MM/AA.';
            } elseif (!preg_match('/^\d{3}$/', $cvc)) {
                $errorMetodo = 'El CVC debe tener exactamente 3 dígitos.';
            }
        } else {
            $fechaExpiracion = null;
            $cvc = null;
        }

        if ($titular !== '' && $banco !== '' && $numero !== '' && $tipo !== '' && $errorMetodo === '') {
            if ($principal) {
                $update = $conexion->prepare('UPDATE metodos_pago SET es_principal = 0 WHERE usuario_id = :usuario_id');
                $update->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
                $update->execute();
            }
            $insert = $conexion->prepare('INSERT INTO metodos_pago (usuario_id, titular, banco, numero, fecha_expiracion, cvc, tipo, es_principal, cuenta_reembolso) VALUES (:usuario_id, :titular, :banco, :numero, :fecha_expiracion, :cvc, :tipo, :principal, :reembolso)');
            $insert->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
            $insert->bindParam(':titular', $titular);
            $insert->bindParam(':banco', $banco);
            $insert->bindParam(':numero', $numero);
            $insert->bindParam(':fecha_expiracion', $fechaExpiracion);
            $insert->bindParam(':cvc', $cvc);
            $insert->bindParam(':tipo', $tipo);
            $insert->bindParam(':principal', $principal, PDO::PARAM_INT);
            $insert->bindParam(':reembolso', $reembolso);
            $insert->execute();
        }
    }
    if (isset($_POST['accion']) && $_POST['accion'] === 'marcar_principal') {
        $metodoId = (int)($_POST['metodo_id'] ?? 0);
        $update = $conexion->prepare('UPDATE metodos_pago SET es_principal = 0 WHERE usuario_id = :usuario_id');
        $update->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
        $update->execute();
        $setPrimary = $conexion->prepare('UPDATE metodos_pago SET es_principal = 1 WHERE id = :id AND usuario_id = :usuario_id');
        $setPrimary->bindParam(':id', $metodoId, PDO::PARAM_INT);
        $setPrimary->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
        $setPrimary->execute();
    }
}

$metodos = $conexion->prepare('SELECT * FROM metodos_pago WHERE usuario_id = :usuario_id ORDER BY es_principal DESC, id DESC');
$metodos->bindParam(':usuario_id', $usuario_id, PDO::PARAM_INT);
$metodos->execute();
$metodosPago = $metodos->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="section-card">
    <h2>Métodos de pago</h2>
    <p class="metodos-intro">Guarda tus tarjetas y cuentas para pagar más rápido en tus próximas compras.</p>
</div>

<div class="section-grid metodos-grid">
    <div class="section-card">
        <h3>Tu método principal</h3>
        <?php if (count($metodosPago) > 0): ?>
            <?php foreach ($metodosPago as $metodo): ?>
                <div class="metodo-card">
                    <div class="metodo-card-header">
                        <div>
                            <p class="metodo-titular"><?= htmlspecialchars($metodo['titular']); ?> · <?= htmlspecialchars($metodo['tipo']); ?></p>
                            <p class="metodo-detalle">Banco: <?= htmlspecialchars($metodo['banco']); ?></p>
                            <p class="metodo-detalle">Número: <?= htmlspecialchars($metodo['numero']); ?></p>
                            <?php if (!empty($metodo['fecha_expiracion'])): ?>
                                <p class="metodo-detalle">Expira: <?= htmlspecialchars($metodo['fecha_expiracion']); ?></p>
                            <?php endif; ?>
                            <p class="metodo-detalle">Reembolso: <?= htmlspecialchars($metodo['cuenta_reembolso'] ?: 'No definida'); ?></p>
                        </div>
                        <span class="metodo-badge <?= $metodo['es_principal'] ? 'principal' : 'secundario'; ?>"><?= $metodo['es_principal'] ? 'Principal' : 'Secundario'; ?></span>
                    </div>
                    <?php if (!$metodo['es_principal']): ?>
                        <form method="post" class="metodo-principal-form">
                            <input type="hidden" name="accion" value="marcar_principal">
                            <input type="hidden" name="metodo_id" value="<?= (int)$metodo['id']; ?>">
                            <button type="submit" class="btn-primario-mini">Marcar como principal</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No tienes métodos de pago guardados.</p>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h3>Agregar método de pago</h3>
        <?php if ($errorMetodo !== ''): ?>
            <p class="metodo-error"><?= htmlspecialchars($errorMetodo); ?></p>
        <?php endif; ?>
        <form method="post" class="settings-form">
            <input type="hidden" name="accion" value="guardar_metodo">
            <label for="titular">Nombre titular</label>
            <input type="text" id="titular" name="titular" required>
            <label for="banco">Banco</label>
            <input type="text" id="banco" name="banco" required>
            <label for="numero">Número de tarjeta / cuenta</label>
            <input type="text" id="numero" name="numero" required>
            <label for="tipo">Tipo de pago</label>
            <select id="tipo" name="tipo" required>
                <option value="">Selecciona tipo de pago</option>
                <option value="Tarjeta de crédito">Tarjeta de crédito</option>
                <option value="Tarjeta débito">Tarjeta débito</option>
                <option value="Efectivo">Efectivo</option>
            </select>

            <div id="campos-tarjeta" class="payment-card-fields" style="display:none;">
                <div>
                    <label for="fecha_expiracion">Fecha de expiración (MM/AA)</label>
                    <input type="text" id="fecha_expiracion" name="fecha_expiracion" placeholder="08/28" maxlength="5" inputmode="numeric" pattern="(0[1-9]|1[0-2])\/\d{2}">
                </div>
                <div>
                    <label for="cvc">CVC (3 dígitos)</label>
                    <input type="text" id="cvc" name="cvc" placeholder="123" maxlength="3" inputmode="numeric" pattern="\d{3}">
                </div>
            </div>

            <label for="reembolso">Cuenta de reembolso (opcional)</label>
            <input type="text" id="reembolso" name="reembolso" placeholder="Cuenta para reembolso">
            <label class="checkbox-label">
                <input type="checkbox" name="principal" id="principal">
                Marcar como método principal
            </label>
            <button type="submit" class="btn-submit">Guardar método</button>
        </form>
    </div>
</div>

<script>
const tipoMetodo = document.getElementById('tipo');
const camposTarjeta = document.getElementById('campos-tarjeta');
const inputFechaExp = document.getElementById('fecha_expiracion');
const inputCvc = document.getElementById('cvc');

function toggleCamposTarjeta() {
    const esTarjeta = tipoMetodo && (tipoMetodo.value === 'Tarjeta de crédito' || tipoMetodo.value === 'Tarjeta débito');

    if (camposTarjeta) {
        camposTarjeta.style.display = esTarjeta ? 'grid' : 'none';
    }

    if (inputFechaExp) {
        inputFechaExp.required = esTarjeta;
        if (!esTarjeta) {
            inputFechaExp.value = '';
        }
    }

    if (inputCvc) {
        inputCvc.required = esTarjeta;
        if (!esTarjeta) {
            inputCvc.value = '';
        }
    }
}

if (tipoMetodo) {
    tipoMetodo.addEventListener('change', toggleCamposTarjeta);
    toggleCamposTarjeta();
}
</script>

<?php require_once __DIR__ . '/_cliente_footer.php'; ?>
