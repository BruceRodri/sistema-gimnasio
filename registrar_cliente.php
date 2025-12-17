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

// Procesar el formulario de registro
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $cedula = $_POST['cedula'];
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];

    // Insertar el nuevo cliente en la base de datos
    $sql = "INSERT INTO clientes (nombre, apellido, cedula, telefono, email) VALUES ('$nombre', '$apellido', '$cedula', '$telefono', '$email')";

    if ($conn->query($sql) === TRUE) {
        $message = "Cliente registrado exitosamente.";
    } else {
        $message = "Error: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Registrar Cliente - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="registrar_cliente.css?v=<?php echo time(); ?>" />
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
            <a href="auditorias_dashboard.php">Auditorias</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </div>

    <!-- Contenedor principal para el formulario de registro -->
    <div class="form-container">
        <h2>Registrar Cliente</h2>

        <!-- Mostrar mensaje de éxito o error -->
        <?php if (isset($message)) {
            echo "<p class='message'>$message</p>";
        } ?>

        <form action="registrar_cliente.php" method="POST">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" required />

            <label for="apellido">Apellido:</label>
            <input type="text" id="apellido" name="apellido" required />

            <label for="cedula">Cédula:</label>
            <input type="text" id="cedula" name="cedula" required />

            <label for="telefono">Teléfono:</label>
            <input type="text" id="telefono" name="telefono" />

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" />

            <button type="submit">Registrar Cliente</button>
        </form>
    </div>
</body>

</html>