<?php
require_once "../config/conexion.php";
?>

<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Registro</title>
        <!-- RUTA CSS -->
        <link rel="stylesheet" href="/KorePrime/css/formulario_registro.css">
        <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
    </head>

    <body>
<!-- HEADER -->
<?php
$activeMenu = 'registro';
require_once __DIR__ . '/../includes/public_header.php';
?>

<img src="/KorePrime/uploads/fondo-login.png" class="body-img" alt="fondo">
<div class="overlay"></div>


<!-- FORMULARIO -->
<form class="form-registro" action="/KorePrime/cliente/guardar_usuario.php" method="POST" autocomplete="off" onsubmit="return validatePasswords()">
    <h2>Registro de Usuario</h2>
        <input type="text" name="nombre" placeholder="Nombre completo" required>
        <input type="text" name="celular" placeholder="Celular" required>
        <input type="email" name="email" placeholder="Correo electrónico" required autocomplete="off">
        

    <select name="departamento" id="departamento" required>
        <option value="">Seleccione departamento</option>
        <option>Amazonas</option>
        <option>Antioquia</option>
        <option>Arauca</option>
        <option>Atlántico</option>
        <option>Bolívar</option>
        <option>Boyacá</option>
        <option>Caldas</option>
        <option>Caquetá</option>
        <option>Casanare</option>
        <option>Cauca</option>
        <option>Cesar</option>
        <option>Chocó</option>
        <option>Córdoba</option>
        <option>Cundinamarca</option>
        <option>Guainía</option>
        <option>Guaviare</option>
        <option>Huila</option>
        <option>La Guajira</option>
        <option>Magdalena</option>
        <option>Meta</option>
        <option>Nariño</option>
        <option>Norte de Santander</option>
        <option>Putumayo</option>
        <option>Quindío</option>
        <option>Risaralda</option>
        <option>San Andrés y Providencia</option>
        <option>Santander</option>
        <option>Sucre</option>
        <option>Tolima</option>
        <option>Valle del Cauca</option>
        <option>Vaupés</option>
        <option>Vichada</option>
    </select>

    <select name="municipio" id="municipio" required>
        <option value="">Seleccione municipio</option>
    </select>

    <div class="password-container">
        <input type="password" id="password" name="password" placeholder="Contraseña" required autocomplete="new-password">
        <button type="button" onclick="togglePassword('password')" class="toggle-password">👁</button>
    </div>

    <div class="password-container">
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmar Contraseña" required autocomplete="new-password">
        <button type="button" onclick="togglePassword('confirm_password')" class="toggle-password">👁</button>
    </div>

    <p id="registroPasswordError" class="error-message" style="display:none;">Las contraseñas no coinciden.</p>

<button type="submit">Registrarse</button>

    <div class="registro-mensajes">
        <?php if (isset($_GET['registro']) && $_GET['registro'] === 'ok'): ?>
            <div class="alerta-registro alerta-exito">
                Registro exitoso
                <a href="/KorePrime/index.php" class="btn-volver">Ir al inicio</a>
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'email'): ?>
            <div class="alerta-registro alerta-error">
                Este correo ya está registrado
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'datos'): ?>
            <div class="alerta-registro alerta-error">
                Completa todos los campos del formulario.
            </div>
        <?php endif; ?>
    </div>

</form>
<?php require_once __DIR__ . '/../includes/public_footer.php'; ?>
</body>


<script>
const municipios = {

"Amazonas": ["Leticia", "Puerto Nariño"],
"Antioquia": ["Medellín", "Envigado", "Bello", "Itagüí", "Rionegro", "Apartadó"],
"Arauca": ["Arauca", "Saravena", "Tame"],
"Atlántico": ["Barranquilla", "Soledad", "Malambo", "Puerto Colombia"],
"Bolívar": ["Cartagena", "Magangué", "Turbaco"],
"Boyacá": ["Tunja", "Duitama", "Sogamoso", "Chiquinquirá"],
"Caldas": ["Manizales", "Villamaría", "La Dorada"],
"Caquetá": ["Florencia", "San Vicente del Caguán"],
"Casanare": ["Yopal", "Aguazul", "Villanueva"],
"Cauca": ["Popayán", "Santander de Quilichao"],
"Cesar": ["Valledupar", "Aguachica"],
"Chocó": ["Quibdó", "Istmina"],
"Córdoba": ["Montería", "Cereté", "Sahagún"],
"Cundinamarca": ["Bogotá", "Soacha", "Chía", "Zipaquirá", "Facatativá", "Girardot"],
"Guainía": ["Inírida"],
"Guaviare": ["San José del Guaviare"],
"Huila": ["Neiva", "Pitalito", "Garzón"],
"La Guajira": ["Riohacha", "Maicao", "Uribia"],
"Magdalena": ["Santa Marta", "Ciénaga"],
"Meta": ["Villavicencio", "Acacías", "Granada"],
"Nariño": ["Pasto", "Tumaco", "Ipiales"],
"Norte de Santander": ["Cúcuta", "Ocaña", "Pamplona"],
"Putumayo": ["Mocoa", "Puerto Asís"],
"Quindío": ["Armenia", "Calarcá", "La Tebaida"],
"Risaralda": ["Pereira", "Dosquebradas", "Santa Rosa de Cabal"],
"San Andrés y Providencia": ["San Andrés", "Providencia"],
"Santander": ["Bucaramanga", "Floridablanca", "Girón", "Piedecuesta"],
"Sucre": ["Sincelejo", "Corozal"],
"Tolima": ["Ibagué", "Espinal", "Honda"],
"Valle del Cauca": ["Cali", "Palmira", "Buenaventura", "Tuluá", "Buga", "Cartago", "Jamundí"],
"Vaupés": ["Mitú"],
"Vichada": ["Puerto Carreño"]
};

document.getElementById("departamento").addEventListener("change", function() {

    let depto = this.value;
    let municipioSelect = document.getElementById("municipio");

    municipioSelect.innerHTML = '<option value="">Seleccione municipio</option>';

    if (municipios[depto]) {
        municipios[depto].forEach(function(muni) {

            let option = document.createElement("option");
            option.value = muni;
            option.textContent = muni;

            municipioSelect.appendChild(option);
        });
    }

});
    </script>

    <script>
        function togglePassword(id) {
            const input = document.getElementById(id);
            if (input.type === 'password') {
                input.type = 'text';
            } else {
                input.type = 'password';
            }
        }

        function validatePasswords() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const registroPasswordError = document.getElementById('registroPasswordError');
            if (password !== confirmPassword) {
                if (registroPasswordError) {
                    registroPasswordError.style.display = 'block';
                }
                return false;
            }
            if (registroPasswordError) {
                registroPasswordError.style.display = 'none';
            }
            return true;
        }

        document.getElementById('password')?.addEventListener('input', validatePasswords);
        document.getElementById('confirm_password')?.addEventListener('input', validatePasswords);

    </script>

    <?php require_once __DIR__ . '/../includes/public_menu_script.php'; ?>
    
</html>