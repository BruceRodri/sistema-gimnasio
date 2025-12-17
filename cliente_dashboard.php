<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['usuario']) || !isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}

// Verificar que sea cliente
if ($_SESSION['rol'] != 'cliente') {
    header("Location: login.php");
    exit();
}

// Datos de conexión
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "sistema_gimnasio";

// Conectar a MySQL
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Obtener el nombre de usuario de la sesión
$usuario = $_SESSION['usuario'];

// Consulta para buscar cliente
$sql_cliente = "SELECT c.id, c.nombre, c.apellido, c.cedula, c.telefono, c.email, c.fecha_registro 
                FROM clientes c
                WHERE LOWER(c.nombre) = LOWER(?)";

$stmt = $conn->prepare($sql_cliente);
$stmt->bind_param("s", $usuario);
$stmt->execute();
$result_cliente = $stmt->get_result();

if ($result_cliente->num_rows == 0) {
    // Buscar alternativa
    $sql_cliente2 = "SELECT c.id, c.nombre, c.apellido, c.cedula, c.telefono, c.email, c.fecha_registro 
                     FROM clientes c
                     WHERE c.nombre LIKE ? OR c.email LIKE ?";

    $stmt2 = $conn->prepare($sql_cliente2);
    $busqueda = "%$usuario%";
    $stmt2->bind_param("ss", $busqueda, $busqueda);
    $stmt2->execute();
    $result_cliente = $stmt2->get_result();

    if ($result_cliente->num_rows == 0) {
        $cliente = null;
        $error_message = "No se encontró información de cliente para tu usuario.";
    } else {
        $cliente = $result_cliente->fetch_assoc();
    }
    if (isset($stmt2))
        $stmt2->close();
} else {
    $cliente = $result_cliente->fetch_assoc();
}

if (isset($cliente)) {
    // Consultar la membresía
    $sql_membresia = "SELECT tm.nombre AS tipo_membresia, 
                             m.fecha_inicio, 
                             m.fecha_fin, 
                             m.estado 
                      FROM membresias m 
                      JOIN tipos_membresia tm ON m.tipo_membresia_id = tm.id
                      WHERE m.cliente_id = ? 
                      ORDER BY m.fecha_inicio DESC
                      LIMIT 1";

    $stmt_membresia = $conn->prepare($sql_membresia);
    $stmt_membresia->bind_param("i", $cliente['id']);
    $stmt_membresia->execute();
    $result_membresia = $stmt_membresia->get_result();

    if ($result_membresia->num_rows > 0) {
        $membresia = $result_membresia->fetch_assoc();

        // Calcular estado real basado en fecha
        $hoy = new DateTime();
        $fecha_fin = new DateTime($membresia['fecha_fin']);
        $diferencia = $hoy->diff($fecha_fin);

        // Determinar estado real
        if ($fecha_fin < $hoy) {
            $estado_real = 'VENCIDA';
            $dias_vencidos = $diferencia->days;
        } else {
            $estado_real = 'ACTIVA';
            $dias_restantes = $diferencia->days;
        }
    } else {
        $membresia = null;
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Cliente - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="cliente_dashboard.css">

</head>

<body>
    <!-- Barra de navegación -->
    <div class="navbar">
        <div class="logo">
            <h2>🏋️ Gimnasio PowerFit</h2>
        </div>
        <div class="menu">
            <div class="user-profile">
                <span>👤 <?php echo $_SESSION['usuario']; ?></span>
            </div>
            <a href="logout.php" style="background-color: #f44336;">Cerrar sesión</a>
        </div>
    </div>

    <!-- Contenedor principal -->
    <div class="container">
        <div class="welcome-message">
            <h1>¡Bienvenido, <?php echo isset($cliente) ? $cliente['nombre'] : $_SESSION['usuario']; ?>!</h1>
            <p>Gestiona tu membresía y revisa tu información personal</p>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="error">
                <h3>⚠️ Información importante</h3>
                <p><?php echo $error_message; ?></p>
                <p>Por favor, contacta con la administración para asociar tu cuenta correctamente.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($cliente)): ?>
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
                <div class="card">
                    <h2>Información Personal</h2>
                    <p><strong>Nombre completo:</strong>
                        <?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?></p>
                    <p><strong>Cédula:</strong> <?php echo htmlspecialchars($cliente['cedula']); ?></p>
                    <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente['telefono']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($cliente['email']); ?></p>
                    <?php if (isset($cliente['fecha_registro']) && !empty($cliente['fecha_registro'])): ?>
                        <p><strong>Registrado desde:</strong>
                            <?php
                            $fecha_registro = new DateTime($cliente['fecha_registro']);
                            echo htmlspecialchars($fecha_registro->format('d/m/Y'));
                            ?>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2>Detalles de Membresía</h2>
                    <?php if (isset($membresia)): ?>
                        <p><strong>Tipo:</strong> <?php echo htmlspecialchars($membresia['tipo_membresia']); ?></p>
                        <p><strong>Inicio:</strong> <?php echo htmlspecialchars($membresia['fecha_inicio']); ?></p>
                        <p><strong>Vencimiento:</strong> <?php echo htmlspecialchars($membresia['fecha_fin']); ?></p>
                        <p><strong>Estado:</strong>
                            <?php if ($estado_real == 'ACTIVA'): ?>
                                <span class="status-activa">ACTIVA</span>
                            <?php else: ?>
                                <span class="status-vencida">VENCIDA</span>
                            <?php endif; ?>
                        </p>

                        <?php if ($estado_real == 'ACTIVA' && $dias_restantes <= 7): ?>
                            <div class="alerta-vencimiento">
                                ⏳ Tu membresía vence en <strong><?php echo $dias_restantes; ?> días</strong>
                            </div>
                        <?php elseif ($estado_real == 'ACTIVA'): ?>
                            <p><strong>Días restantes:</strong> <?php echo $dias_restantes; ?> días</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="color: #f44336; font-weight: bold;">🚫 No tienes una membresía activa</p>
                        <p>Visita recepción para adquirir una membresía y disfrutar de nuestros servicios.</p>
                        <div style="margin-top: 20px; text-align: center;">
                            <a href="membresias_cliente.php" style="
                                background-color: #4CAF50;
                                color: white;
                                padding: 10px 20px;
                                text-decoration: none;
                                border-radius: 4px;
                                display: inline-block;
                            ">Ver opciones de membresía</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>Gimnasio PowerFit &copy; <?php echo date('Y'); ?> - Todos los derechos reservados</p>
        <p style="margin-top: 10px; font-size: 0.9em; color: #bbb;">Horario: Lunes a Viernes 5:00 AM - 10:00 PM |
            Sábados y Domingos 7:00 AM - 8:00 PM</p>
    </footer>

</body>

</html>

<?php
// Cerrar las conexiones
if (isset($stmt))
    $stmt->close();
if (isset($stmt_membresia))
    $stmt_membresia->close();
$conn->close();
?>