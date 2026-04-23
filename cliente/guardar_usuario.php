<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = trim($_POST['nombre'] ?? '');
    $celular = trim($_POST['celular'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $departamento = trim($_POST['departamento'] ?? '');
    $municipio = trim($_POST['municipio'] ?? '');
    $rol = 'cliente';

    if ($nombre === '' || $celular === '' || $email === '' || $password === '' || $departamento === '' || $municipio === '') {
        header("Location: /KorePrime/public/registro.php?error=datos");
        exit;
    }

    // 🔐 Encriptar contraseña
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {

        // VALIDAR SI EL CORREO YA EXISTE 
        $sqlVerificar = "SELECT COUNT(*) FROM usuarios WHERE email = ?";
        $stmtVerificar = $conexion->prepare($sqlVerificar);
        $stmtVerificar->execute([$email]);

        if ($stmtVerificar->fetchColumn() > 0) {
            if (isset($_SESSION['last_registered_email']) && $_SESSION['last_registered_email'] === $email) {
                header("Location: /KorePrime/public/registro.php?registro=ok");
                exit;
            }
            header("Location: /KorePrime/public/registro.php?error=email");
            exit;
        }

        // INSERTAR USUARIO
        $sql = "INSERT INTO usuarios 
        (nombre, celular, email, password, departamento, municipio, rol) 
        VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            $nombre,
            $celular,
            $email,
            $passwordHash,
            $departamento,
            $municipio,
            $rol
        ]);

        $_SESSION['last_registered_email'] = $email;

        // REDIRECCIÓN CORRECTA A LA PÁGINA DE REGISTRO CON MENSAJE DE ÉXITO
        header("Location: /KorePrime/public/registro.php?registro=ok");
        exit;

    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>