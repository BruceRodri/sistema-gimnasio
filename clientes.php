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

// Verificar si se ha recibido la solicitud de eliminación
if (isset($_GET['eliminar'])) {
    $cliente_id = $_GET['eliminar'];

    // Consulta para obtener los datos del cliente antes de eliminar
    $sql = "SELECT * FROM clientes WHERE id = $cliente_id";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $cliente = $result->fetch_assoc();

        // Eliminar las membresías del cliente antes de eliminar al cliente
        $sql_delete_membresias = "DELETE FROM membresias WHERE cliente_id = ?";
        $stmt_membresias = $conn->prepare($sql_delete_membresias);
        $stmt_membresias->bind_param("i", $cliente_id);
        $stmt_membresias->execute();

        // Eliminar al cliente de la base de datos
        $sql_delete_cliente = "DELETE FROM clientes WHERE id = ?";
        $stmt_cliente = $conn->prepare($sql_delete_cliente);
        $stmt_cliente->bind_param("i", $cliente_id);

        if ($stmt_cliente->execute()) {
            // Registrar acción de auditoría para eliminación
            $accion = 'DELETE';
            $usuario = $_SESSION['usuario'];
            $ip_address = $_SERVER['REMOTE_ADDR'];

            // Guardar los datos anteriores en un formato legible (NO JSON)
            $datos_anteriores = [
                'nombre' => $cliente['nombre'],
                'apellido' => $cliente['apellido'],
                'cedula' => $cliente['cedula'],
                'telefono' => $cliente['telefono'],
                'email' => $cliente['email']
            ];

            // Convertir los datos anteriores a un string legible
            $datos_anteriores_str = "Nombre: {$datos_anteriores['nombre']}, Apellido: {$datos_anteriores['apellido']}, Cédula: {$datos_anteriores['cedula']}";

            // Insertar solo un registro en la tabla de auditoría
            $fecha_hora = date("Y-m-d H:i:s");
            $sql_auditoria = "INSERT INTO auditoria (tabla_afectada, accion, usuario, fecha_hora, datos_anteriores, ip_address) 
                              VALUES ('clientes', ?, ?, CURRENT_TIMESTAMP, ?, ?)";
            $stmt_auditoria = $conn->prepare($sql_auditoria);
            $stmt_auditoria->bind_param("ssss", $accion, $usuario, $datos_anteriores_str, $ip_address);
            $stmt_auditoria->execute();

            // Mensaje de éxito
            $mensaje = "¡Cliente eliminado correctamente!";
        } else {
            $mensaje = "Error al eliminar el cliente.";
        }
    } else {
        $mensaje = "Cliente no encontrado.";
    }
}

// Consulta para obtener todos los clientes
$sql = "SELECT id, nombre, apellido, cedula, telefono, email FROM clientes";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Clientes - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="clientes.css">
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
        <h2>Listado de Clientes</h2>

        <!-- Mostrar el mensaje de éxito o error -->
        <?php if (isset($mensaje)): ?>
            <div class="message success"><?php echo $mensaje; ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Apellido</th>
                    <th>Cédula</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <!-- Mostrar los resultados de la consulta -->
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>
                                <td>" . $row['nombre'] . "</td>
                                <td>" . $row['apellido'] . "</td>
                                <td>" . $row['cedula'] . "</td>
                                <td>" . $row['telefono'] . "</td>
                                <td>" . $row['email'] . "</td>
                                <td>
                                    <a href='editar_cliente.php?id=" . $row['id'] . "'>Editar</a> | 
                                    <a href='clientes.php?eliminar=" . $row['id'] . "'>Eliminar</a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>No hay clientes registrados.</td></tr>";
                }
                ?>
            </tbody>
        </table>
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