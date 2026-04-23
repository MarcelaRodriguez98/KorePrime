<?php
session_start();
require_once "../config/conexion.php";

/* 🔐 PROTECCIÓN */
if (!isset($_SESSION['rol']) || !in_array(strtolower(trim($_SESSION['rol'])), ['admin', 'administrador'])) {
    header("Location: ../index.php");
    exit;
}

/* ⚙️ ACCIONES (Mantenemos tu lógica igual) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $celular = trim($_POST['celular'] ?? '');
        $password = $_POST['password'] ?? '';
        $rol = trim($_POST['rol'] ?? 'cliente');
        $activo = isset($_POST['estado']) && (string)$_POST['estado'] === '0' ? 0 : 1;

        $rolesPermitidos = ['cliente', 'vendedor', 'administrador'];
        if (!in_array($rol, $rolesPermitidos, true)) {
            $rol = 'cliente';
        }

        if ($nombre === '' || $email === '' || $password === '') {
            http_response_code(400);
            echo 'Completa nombre, email y password.';
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo 'El email no es valido.';
            exit;
        }

        $stmtEmail = $conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE email = ?");
        $stmtEmail->execute([$email]);
        if ($stmtEmail->fetchColumn() > 0) {
            http_response_code(409);
            echo 'El email ya esta registrado.';
            exit;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmtCrear = $conexion->prepare("INSERT INTO usuarios (nombre, celular, email, password, rol, activo) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtCrear->execute([$nombre, $celular, $email, $passwordHash, $rol, $activo]);

        echo 'ok';
        exit;
    }
    if ($accion === 'eliminar') {
        $id = $_POST['id'];
        if ($id != 1) $conexion->prepare("DELETE FROM usuarios WHERE id=?")->execute([$id]);
    }
    if ($accion === 'editar') {
        $conexion->prepare("UPDATE usuarios SET nombre=?, email=?, celular=? WHERE id=?")
        ->execute([$_POST['nombre'], $_POST['email'], $_POST['celular'], $_POST['id']]);
    }
    if ($accion === 'cambiar_rol') {
        $conexion->prepare("UPDATE usuarios SET rol=? WHERE id=?")->execute([$_POST['rol'], $_POST['id']]);
    }
    if ($accion === 'cambiar_estado') {
        $conexion->prepare("UPDATE usuarios SET activo=? WHERE id=?")->execute([$_POST['estado'], $_POST['id']]);
    }
    exit;
}

/* 🔎 AJAX */
if (isset($_GET['ajax'])) {
    $sql = "SELECT * FROM usuarios WHERE 1=1";
    if (!empty($_GET['nombre'])) $sql .= " AND nombre LIKE '%".$_GET['nombre']."%'";
    if (!empty($_GET['email'])) $sql .= " AND email LIKE '%".$_GET['email']."%'";
    if (!empty($_GET['celular'])) $sql .= " AND celular LIKE '%".$_GET['celular']."%'";
    if (!empty($_GET['rol'])) $sql .= " AND rol='".$_GET['rol']."'";
    if ($_GET['estado'] !== '') $sql .= " AND activo=".$_GET['estado'];

    $usuarios = $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($usuarios as $u) echo filaUsuario($u);
    exit;
}

$usuarios = $conexion->query("SELECT * FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);

/* 🧩 FUNCIÓN FILA CORREGIDA */
function filaUsuario($u) {
    $estado = $u['activo'] ? 'Activo' : 'Inactivo';
    return "<tr id='fila_{$u['id']}'>
    <td><input id='nombre_{$u['id']}' value='{$u['nombre']}' disabled></td>
    <td><input id='email_{$u['id']}' value='{$u['email']}' disabled></td>
    <td><input id='celular_{$u['id']}' value='{$u['celular']}' disabled></td>
    <td>
        <select onchange='confirmarCambioRol({$u['id']}, this.value)'>
    <option value='cliente' " . ($u['rol']=='cliente' ? 'selected' : '') . ">Cliente</option>
    <option value='vendedor' " . ($u['rol']=='vendedor' ? 'selected' : '') . ">Vendedor</option>
    <option value='administrador' " . ($u['rol']=='administrador' ? 'selected' : '') . ">Administrador</option>
</select>
    </td>
    <td>
        <select onchange='confirmarCambioEstado({$u['id']}, this.value)'>
            <option value='1' " . ($u['activo'] ? 'selected' : '') . ">Activo</option>
            <option value='0' " . (!$u['activo'] ? 'selected' : '') . ">Inactivo</option>
        </select>
    </td>
    <td id='acciones_{$u['id']}'>
        <button class='btn-accion btn-edit' onclick='activarEdicion({$u['id']})'>Editar</button>
        <button class='btn-accion btn-delete' onclick='eliminarUsuario({$u['id']})'>Eliminar</button>
    </td>
</tr>";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios</title>
    <link rel="stylesheet" href="/KorePrime/css/usuarios_admin.css">
     <link rel="icon" href="/KorePrime/uploads/logo_empresa.jpg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="layout">
<?php
$adminActivePage = 'usuarios';
require_once __DIR__ . '/admin_header.php';
?>

<main class="contenido">
<header class="top-bar">
    <div class="breadcrumb">Indicadores > <strong>Gestión de Usuarios</strong></div>
    <div class="user-info">
        ¡Hola, <strong><?= htmlspecialchars($_SESSION['nombre'] ?? 'Admin'); ?></strong>!
    </div>
</header>
<div class="header-section">
    <h1 class="titulo">Gestión de Usuarios</h1>
    <button class="btn-add" onclick="toggleCrearUsuario()">+ Crear usuario</button>
</div>

<section id="panelCrearUsuario" class="create-user-card hidden">
    <h2>Nuevo usuario</h2>
    <form id="formCrearUsuario" class="create-user-form" onsubmit="crearUsuario(event)">
        <div class="input-group">
            <label>Nombre</label>
            <input type="text" name="nombre" required>
        </div>

        <div class="input-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>

        <div class="input-group">
            <label>Celular</label>
            <input type="text" name="celular" placeholder="Opcional">
        </div>

        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" minlength="6" required>
        </div>

        <div class="input-group">
            <label>Rol</label>
            <select name="rol">
                <option value="cliente">Cliente</option>
                <option value="vendedor">Vendedor</option>
                <option value="administrador">Administrador</option>
            </select>
        </div>

        <div class="input-group">
            <label>Estado</label>
            <select name="estado">
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
            </select>
        </div>

        <div class="create-user-actions">
            <button type="button" class="btn-clear" onclick="cancelarCrearUsuario()">Cancelar</button>
            <button type="submit" class="btn-buscar">Guardar usuario</button>
        </div>
    </form>
</section>

<div class="container-filtros">
    <input type="text" id="nombre" placeholder="Nombre..." oninput="buscar()">
    <input type="text" id="email" placeholder="Email..." oninput="buscar()">
    <input type="text" id="celular" placeholder="Celular..." oninput="buscar()">
    <select id="rol" onchange="buscar()">
        <option value="">Todos los Roles</option>
        <option value="cliente">Cliente</option>
        <option value="vendedor">Vendedor</option>
        <option value="administrador">Administrador</option>
    </select>
    <select id="estado" onchange="buscar()">
        <option value="">Todos los Estados</option>
        <option value="1">Activo</option>
        <option value="0">Inactivo</option>
    </select>
    <div class="filter-buttons">
        <button class="btn-buscar" onclick="buscar()">Buscar</button>
        <button class="btn-clear" onclick="limpiar()">Limpiar</button>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Email</th>
            <th>Celular</th>
            <th>Rol</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody id="tablaUsuarios">
        <?php foreach ($usuarios as $u) echo filaUsuario($u); ?>
    </tbody>
</table>
</main>
</div>

    <script>
        function toggleCrearUsuario(){
            document.getElementById("panelCrearUsuario").classList.toggle("hidden");
        }

        function cancelarCrearUsuario(){
            const form = document.getElementById("formCrearUsuario");
            form.reset();
            document.getElementById("panelCrearUsuario").classList.add("hidden");
        }

        function crearUsuario(e){
            e.preventDefault();
            const form = document.getElementById("formCrearUsuario");
            const f = new FormData(form);
            f.append("accion", "crear");

            fetch("usuarios.php", { method:"POST", body:f })
                .then(async (r) => {
                    const txt = await r.text();
                    if (!r.ok) throw new Error(txt || "No se pudo crear el usuario");
                    return txt;
                })
                .then(() => {
                    alert("Usuario creado correctamente");
                    cancelarCrearUsuario();
                    buscar();
                })
                .catch((err) => {
                    alert(err.message || "Error al crear el usuario");
                });
        }

        function buscar(){
            fetch(`usuarios.php?ajax=1&nombre=${nombre.value}&email=${email.value}&celular=${celular.value}&rol=${rol.value}&estado=${estado.value}`)
            .then(r=>r.text())
            .then(d=>tablaUsuarios.innerHTML=d);
        }

        function limpiar(){
            nombre.value=""; email.value=""; celular.value=""; rol.value=""; estado.value="";
            buscar();
        }

        function eliminarUsuario(id){
            if(!confirm("¿Eliminar usuario?")) return;
            let f=new FormData();
            f.append("accion","eliminar"); f.append("id",id);
            fetch("usuarios.php",{method:"POST",body:f}).then(()=>buscar());
        }

        function activarEdicion(id){
            document.getElementById("nombre_"+id).disabled=false;
            document.getElementById("email_"+id).disabled=false;
            document.getElementById("celular_"+id).disabled=false;
            document.getElementById("acciones_"+id).innerHTML=`
                <button class='btn-accion btn-edit' onclick="guardar(${id})">Guardar</button>
                <button class='btn-accion btn-delete' onclick="cancelar(${id})">Cancelar</button>
            `;
        }

        function guardar(id){
            if(!confirm("¿Guardar cambios?")) return;
            let f=new FormData();
            f.append("accion","editar");
            f.append("id",id);
            f.append("nombre",document.getElementById("nombre_"+id).value);
            f.append("email",document.getElementById("email_"+id).value);
            f.append("celular",document.getElementById("celular_"+id).value);
            fetch("usuarios.php",{method:"POST",body:f}).then(()=>buscar());
        }

        function cancelar(id){ buscar(); }

        function confirmarCambioRol(id,rol){
            if(!confirm("¿Cambiar rol?")){buscar();return;}
            let f=new FormData();
            f.append("accion","cambiar_rol"); f.append("id",id); f.append("rol",rol);
            fetch("usuarios.php",{method:"POST",body:f}).then(()=>buscar());
        }

        function confirmarCambioEstado(id,estado){
            if(!confirm("¿Cambiar estado?")){buscar();return;}
            let f=new FormData();
            f.append("accion","cambiar_estado"); f.append("id",id); f.append("estado",estado);
            fetch("usuarios.php",{method:"POST",body:f}).then(()=>buscar());
        }
    </script>
</body>
</html>