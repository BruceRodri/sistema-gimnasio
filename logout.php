<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");  // Si no está logueado, redirigir al login
    exit();
}

// Datos de conexión
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "sistema_gimnasio";  // Asegúrate de usar la base de datos correcta

// Conectar a MySQL
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Registrar el evento LOGOUT en auditoría
$ip_address = $_SERVER['REMOTE_ADDR']; // Obtener la IP del usuario
$usuario = $_SESSION['usuario']; // Usuario que está cerrando sesión
$accion = 'LOGOUT';
$sql_auditoria = "INSERT INTO auditoria (tabla_afectada, accion, usuario, fecha_hora, ip_address) 
                  VALUES ('logout', ?, ?, CURRENT_TIMESTAMP, ?)";
$stmt_auditoria = $conn->prepare($sql_auditoria);
$stmt_auditoria->bind_param("sss", $accion, $usuario, $ip_address);
$stmt_auditoria->execute();

// Destruir la sesión
session_destroy();

// Redirigir al login
header("Location: login.php");
exit();
?>