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

// Obtener el ID del cliente desde la URL
if (isset($_GET['id'])) {
    $cliente_id = $_GET['id'];

    // Consulta para obtener los datos del cliente (CORREGIDO: usando sentencia preparada)
    $sql = "SELECT * FROM clientes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $cliente = $result->fetch_assoc();
    } else {
        echo "Cliente no encontrado.";
        exit();
    }
}

// Variable para el mensaje de éxito
$mensaje = "";

// Actualizar datos del cliente
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Obtener los datos del formulario
    $nombre = $_POST['nombre'];
    $apellido = $_POST['apellido'];
    $cedula = $_POST['cedula'];
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];

    // Actualizar cliente en la base de datos
    $sql_update = "UPDATE clientes SET nombre = ?, apellido = ?, cedula = ?, telefono = ?, email = ? WHERE id = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("sssssi", $nombre, $apellido, $cedula, $telefono, $email, $cliente_id);

    if ($stmt->execute()) {
        // Registrar acción de auditoría
        $accion = 'UPDATE';
        $usuario = $_SESSION['usuario'];
        $ip_address = $_SERVER['REMOTE_ADDR'];

        // Guardar los datos anteriores y los nuevos
        $datos_anteriores = [
            'nombre' => $cliente['nombre'],
            'apellido' => $cliente['apellido'],
            'cedula' => $cliente['cedula'],
            'telefono' => $cliente['telefono'],
            'email' => $cliente['email']
        ];
        $datos_nuevos = [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'cedula' => $cedula,
            'telefono' => $telefono,
            'email' => $email
        ];

        // Convertir los arrays a JSON
        $datos_anteriores_json = json_encode($datos_anteriores);
        $datos_nuevos_json = json_encode($datos_nuevos);

        // Insertar auditoría (CORREGIDO: solo 5 parámetros en bind_param)
        $sql_auditoria = "INSERT INTO auditoria (tabla_afectada, accion, usuario, fecha_hora, datos_anteriores, datos_nuevos, ip_address) 
                          VALUES ('clientes', ?, ?, CURRENT_TIMESTAMP, ?, ?, ?)";
        $stmt_auditoria = $conn->prepare($sql_auditoria);
        $stmt_auditoria->bind_param("sssss", $accion, $usuario, $datos_anteriores_json, $datos_nuevos_json, $ip_address);
        
        if ($stmt_auditoria->execute()) {
            $mensaje = "¡Los cambios se guardaron correctamente y se registró la auditoría!";
        } else {
            $mensaje = "¡Los cambios se guardaron, pero hubo un error al registrar la auditoría! Error: " . $stmt_auditoria->error;
        }
    } else {
        $mensaje = "Error al actualizar el cliente. Error: " . $stmt->error;
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cliente - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="editar_cliente.css">
</head>

<body>

    <!-- Barra de navegación -->
    <div class="navbar">
        <div class="logo">
            <h2>Sistema de Gimnasio</h2>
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

    <!-- Contenedor principal -->
    <div class="container">
        <h2>Editar Cliente</h2>

        <!-- Mostrar el mensaje de éxito o error -->
        <?php if ($mensaje): ?>
            <div class="message <?php echo strpos($mensaje, 'correctamente') !== false ? 'success' : 'error'; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <form action="editar_cliente.php?id=<?php echo $cliente_id; ?>" method="POST">
            <label for="nombre">Nombre</label>
            <input type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($cliente['nombre']); ?>" required>

            <label for="apellido">Apellido</label>
            <input type="text" name="apellido" id="apellido" value="<?php echo htmlspecialchars($cliente['apellido']); ?>" required>

            <label for="cedula">Cédula</label>
            <input type="text" name="cedula" id="cedula" value="<?php echo htmlspecialchars($cliente['cedula']); ?>" required>

            <label for="telefono">Teléfono</label>
            <input type="text" name="telefono" id="telefono" value="<?php echo htmlspecialchars($cliente['telefono']); ?>" required>

            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($cliente['email']); ?>" required>

            <button type="submit" class="btn btn-primary">Guardar Cambios</button>
            
        </form>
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