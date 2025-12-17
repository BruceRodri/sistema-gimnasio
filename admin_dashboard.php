<?php
session_start();

// Verificar si el usuario ha iniciado sesión y si es admin
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.html");
    exit();
}

// Datos de conexión
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "sistema_gimnasio";  // Nombre de la base de datos

// Conectar a MySQL
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Consulta para obtener el número de clientes registrados
$sql_clientes = "SELECT COUNT(*) AS total_clientes FROM clientes";
$result_clientes = $conn->query($sql_clientes);
$row_clientes = $result_clientes->fetch_assoc();
$total_clientes = $row_clientes['total_clientes'];

// Consulta para obtener el número de membresías activas
$sql_membresias = "SELECT COUNT(*) AS total_membresias FROM membresias WHERE estado = 'activa'";
$result_membresias = $conn->query($sql_membresias);
$row_membresias = $result_membresias->fetch_assoc();
$total_membresias = $row_membresias['total_membresias'];

// Consulta para obtener los ingresos mensuales de las membresías activas
$sql_ingresos = "SELECT SUM(pagos.monto) AS total_ingresos
                 FROM pagos
                 JOIN membresias ON pagos.membresia_id = membresias.id
                 WHERE membresias.estado = 'activa'
                 AND MONTH(pagos.fecha_pago) = MONTH(CURRENT_DATE)
                 AND YEAR(pagos.fecha_pago) = YEAR(CURRENT_DATE)";

$result_ingresos = $conn->query($sql_ingresos);
$row_ingresos = $result_ingresos->fetch_assoc();
$total_ingresos = $row_ingresos['total_ingresos'] ?: 0;  // Si no hay ingresos, devolver 0
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="admin_dashboard.css">
</head>

<body>
    <!-- Barra de navegación -->
    <div class="navbar">
        <div class="logo">
            <h2>Gimnasio PowerFit</h2>
        </div>
        <div class="menu">
            <a href="admin_dashboard.php">Inicio</a>
            <a href="clientes.php">Clientes</a>
            <a href="ver_membresias.php">Membresías</a>
            <a href="pagos.php">Pagos</a>
            <a href="auditorias_dashboard.php">Auditorías</a> <!-- Enlace de auditorías -->
            <a href="login.php">Cerrar sesión</a>
        </div>
    </div>

    <!-- Contenedor principal -->
    <div class="container">
        <h1>Bienvenido, Administrador</h1>

        <div class="dashboard-stats">
            <div class="card">
                <h3>Clientes Registrados</h3>
                <p><?php echo $total_clientes; ?></p>
            </div>
            <div class="card">
                <h3>Membresías Activas</h3>
                <p><?php echo $total_membresias; ?></p>
            </div>
            <div class="card">
                <h3>Ingresos Mensuales</h3>
                <p>$<?php echo number_format($total_ingresos, 2); ?></p>
            </div>
        </div>

        <div class="actions">
            <div class="card">
                <h3>Añadir Nuevo Cliente</h3>
                <p><a href="registrar_cliente.php">Registrar Cliente</a></p>
            </div>
            <div class="card">
                <h3>Gestionar Membresías</h3>
                <p><a href="ver_membresias.php">Ver Membresías</a></p>
            </div>
            <div class="card">
                <h3>Ver Pagos Realizados</h3>
                <p><a href="pagos.php">Ver Pagos</a></p>
            </div>
            <div class="card">
                <h3>Ver Auditorías</h3> <!-- Tarjeta de auditorías -->
                <p><a href="auditorias_dashboard.php">Ver Auditorías</a></p>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2025 Sistema de Gimnasio - Todos los derechos reservados</p>
    </footer>

</body>

</html>

<?php
// Cerrar la conexión
$conn->close();
?>