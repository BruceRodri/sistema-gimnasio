<?php
session_start(); // INICIA LA SESIÓN PARA GUARDAR USUARIO Y ROL

// DATOS DE CONEXIÓN A LA BASE
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "sistema_gimnasio";

// CONEXIÓN A MYSQL
$conn = new mysqli($servername, $username, $password, $dbname);

// VALIDAR CONEXIÓN
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error); // SI FALLA, SE DETIENE AQUÍ
}

// SOLO ENTRA SI SE ENVIÓ EL FORMULARIO
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $_POST['usuario']; // USUARIO INGRESADO
    $contrasena = $_POST['contrasena']; // CLAVE INGRESADA

    // PRIMERO REVISA SI ES USUARIO DEL SISTEMA (ADMIN O CLIENTE)
    $sql_sistema = "SELECT * FROM usuarios_sistema WHERE nombre_usuario = ? AND contrasena = ?";
    $stmt_sistema = $conn->prepare($sql_sistema); // PREPARA CONSULTA
    $stmt_sistema->bind_param("ss", $usuario, $contrasena); // PROTEGE CONTRA INYECCIÓN
    $stmt_sistema->execute(); // EJECUTA
    $result_sistema = $stmt_sistema->get_result(); // RESULTADO

    // SI EXISTE EN usuarios_sistema
    if ($result_sistema->num_rows > 0) {
        $row = $result_sistema->fetch_assoc(); // TOMA LOS DATOS
        $_SESSION['usuario'] = $usuario; // GUARDA USUARIO EN SESIÓN
        $_SESSION['rol'] = $row['rol']; // GUARDA ROL EN SESIÓN

        // AQUÍ SE REGISTRA EL LOGIN EN LA TABLA AUDITORIA
        $ip_address = $_SERVER['REMOTE_ADDR']; // CAPTURA LA IP
        $accion = 'LOGIN'; // ACCIÓN LOGIN
        $sql_auditoria = "INSERT INTO auditoria (tabla_afectada, accion, usuario, fecha_hora, ip_address) 
                          VALUES ('login', ?, ?, CURRENT_TIMESTAMP, ?)";
        $stmt_auditoria = $conn->prepare($sql_auditoria); // PREPARA INSERT
        $stmt_auditoria->bind_param("sss", $accion, $usuario, $ip_address); // ENVÍA DATOS
        $stmt_auditoria->execute(); // GUARDA EN AUDITORIA

        // REDIRECCIÓN SEGÚN ROL
        if ($_SESSION['rol'] == 'admin') {
            header("Location: admin_dashboard.php"); // SI ES ADMIN
        } else {
            header("Location: cliente_dashboard.php"); // SI NO, LO MANDA A CLIENTE
        }
        exit(); // CORTA EL SCRIPT
    }

    // SI NO ES USUARIO DEL SISTEMA, INTENTA VER SI ES CLIENTE
    $sql_cliente = "SELECT c.* FROM clientes c 
                   INNER JOIN usuarios_sistema u ON c.nombre = u.nombre_usuario 
                   WHERE u.nombre_usuario = ? AND u.contrasena = ?";
    $stmt_cliente = $conn->prepare($sql_cliente); // PREPARA CONSULTA
    $stmt_cliente->bind_param("ss", $usuario, $contrasena); // ENVÍA DATOS
    $stmt_cliente->execute(); // EJECUTA
    $result_cliente = $stmt_cliente->get_result(); // RESULTADO

    // SI ES CLIENTE
    if ($result_cliente->num_rows > 0) {
        $_SESSION['usuario'] = $usuario; // GUARDA USUARIO
        $_SESSION['rol'] = 'cliente'; // PONE ROL CLIENTE

        // AQUÍ TAMBIÉN SE REGISTRA EL LOGIN EN AUDITORIA
        $ip_address = $_SERVER['REMOTE_ADDR']; // IP
        $accion = 'LOGIN'; // ACCIÓN
        $sql_auditoria = "INSERT INTO auditoria (tabla_afectada, accion, usuario, fecha_hora, ip_address) 
                          VALUES ('login', ?, ?, CURRENT_TIMESTAMP, ?)";
        $stmt_auditoria = $conn->prepare($sql_auditoria); // PREPARA INSERT
        $stmt_auditoria->bind_param("sss", $accion, $usuario, $ip_address); // ENVÍA DATOS
        $stmt_auditoria->execute(); // GUARDA

        // ENVÍA AL PANEL DEL CLIENTE
        header("Location: cliente_dashboard.php");
        exit();
    } else {
        $error_message = "Usuario o contraseña incorrectos."; // MENSAJE SI FALLA TODO
    }
}

$conn->close(); // CIERRA CONEXIÓN
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="./login.css" />
</head>

<body>
    <div class="login-container">
        <h2>Iniciar Sesión</h2>
        <img src="Logo.png" class="logo" alt=""> <!-- LOGO -->

        <!-- FORMULARIO QUE ENVÍA A login.php -->
        <form action="login.php" method="POST">
            <label for="usuario">Nombre de Usuario:</label>
            <input type="text" id="usuario" name="usuario" required />

            <label for="contrasena">Contraseña:</label>
            <input type="password" id="contrasena" name="contrasena" required />

            <button type="submit">Iniciar Sesión</button>
        </form>
        <?php if (isset($error_message)) {
            echo "<p class='error'>$error_message</p>";
        } ?>
    </div>
</body>

</html>