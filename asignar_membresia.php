<?php
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "sistema_gimnasio";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$message = "";
$message_type = "";
$cliente_encontrado = null;

// Buscar cliente
if (isset($_POST['buscar_cliente'])) {
    $cedula = trim($_POST['cedula']);

    if (empty($cedula)) {
        $message = "Por favor ingrese una cédula.";
        $message_type = "error";
    } else {
        $sql_cliente = "SELECT * FROM clientes WHERE cedula = ?";
        $stmt = $conn->prepare($sql_cliente);
        $stmt->bind_param("s", $cedula);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $cliente_encontrado = $result->fetch_assoc();
        } else {
            $message = "❌ Cliente no encontrado. Verifique la cédula.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Asignar membresía
if (isset($_POST['asignar_membresia'])) {
    $cliente_id = intval($_POST['cliente_id']);
    $tipo_membresia_id = intval($_POST['tipo_membresia_id']);

    // Obtener duración de la membresía
    $sql_tipo = "SELECT duracion_dias FROM tipos_membresia WHERE id = ?";
    $stmt_tipo = $conn->prepare($sql_tipo);
    $stmt_tipo->bind_param("i", $tipo_membresia_id);
    $stmt_tipo->execute();
    $result_tipo = $stmt_tipo->get_result();
    $tipo = $result_tipo->fetch_assoc();
    $duracion = $tipo['duracion_dias'];
    $stmt_tipo->close();

    // Calcular fechas
    $fecha_inicio = date('Y-m-d');
    $fecha_fin = date('Y-m-d', strtotime("+$duracion days"));

    // ELIMINAR todas las membresías anteriores del cliente antes de asignar la nueva
    $sql_delete = "DELETE FROM membresias WHERE cliente_id = ?";
    $stmt_del = $conn->prepare($sql_delete);
    $stmt_del->bind_param("i", $cliente_id);
    $stmt_del->execute();
    $stmt_del->close();

    // Insertar membresía
    $sql_insert = "INSERT INTO membresias (cliente_id, tipo_membresia_id, fecha_inicio, fecha_fin, estado) 
                   VALUES (?, ?, ?, ?, 'activa')";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("iiss", $cliente_id, $tipo_membresia_id, $fecha_inicio, $fecha_fin);

    if ($stmt_insert->execute()) {
        $message = "✅ ¡Membresía asignada exitosamente! Ya puede registrar pagos para este cliente.";
        $message_type = "success";
        $cliente_encontrado = null; // Limpiar para nueva búsqueda
    } else {
        $message = "❌ Error al asignar membresía: " . $conn->error;
        $message_type = "error";
    }
    $stmt_insert->close();
}

// Obtener tipos de membresía
$sql_tipos = "SELECT * FROM tipos_membresia ORDER BY precio ASC";
$result_tipos = $conn->query($sql_tipos);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignar Membresía - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="asignar_membresia.css?v=<?php echo time(); ?>">
</head>

<body>
    <div class="navbar">
        <div class="logo">
            <h2>Gimnasio PowerFit</h2>
        </div>
        <div class="menu">
            <a href="admin_dashboard.php">Inicio</a>
            <a href="clientes.php">Clientes</a>
            <a href="ver_membresias.php">Membresías</a>
            <a href="pagos.php">Pagos</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </div>

    <div class="container">
        <h1>Asignar Membresía a Cliente</h1>

        <?php if ($message != ""): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- PASO 1: Buscar Cliente -->
        <?php if ($cliente_encontrado == null): ?>
            <div class="form-section">
                <h2>Paso 1: Buscar Cliente por Cédula</h2>
                <form method="POST" action="asignar_membresia.php">
                    <div class="form-group">
                        <label for="cedula">Cédula del Cliente:</label>
                        <input type="text" id="cedula" name="cedula" placeholder="Ingrese la cédula del cliente" required
                            autofocus>
                    </div>
                    <button type="submit" name="buscar_cliente" class="btn btn-primary">Buscar Cliente</button>
                    <a href="clientes.php" class="btn btn-secondary">Ver todos los clientes</a>
                </form>
            </div>
        <?php endif; ?>

        <!-- PASO 2: Asignar Membresía -->
        <?php if ($cliente_encontrado != null): ?>
            <div class="cliente-info">
                <h3>✅ Cliente Encontrado</h3>
                <div class="info-row">
                    <span class="info-label">Nombre:</span>
                    <span
                        class="info-value"><?php echo htmlspecialchars($cliente_encontrado['nombre'] . ' ' . $cliente_encontrado['apellido']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Cédula:</span>
                    <span class="info-value"><?php echo htmlspecialchars($cliente_encontrado['cedula']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Teléfono:</span>
                    <span class="info-value"><?php echo htmlspecialchars($cliente_encontrado['telefono']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo htmlspecialchars($cliente_encontrado['email']); ?></span>
                </div>
            </div>

            <div class="form-section">
                <h2>Paso 2: Seleccionar Tipo de Membresía</h2>
                <form method="POST" action="asignar_membresia.php">
                    <input type="hidden" name="cliente_id" value="<?php echo $cliente_encontrado['id']; ?>">

                    <div class="form-group">
                        <label>Seleccione el tipo de membresía:</label>
                        <?php
                        if ($result_tipos->num_rows > 0) {
                            while ($tipo = $result_tipos->fetch_assoc()) {
                                echo '<div class="membresia-option">
                                    <label style="cursor: pointer; display: block;">
                                        <input type="radio" name="tipo_membresia_id" value="' . $tipo['id'] . '" required>
                                        <div class="membresia-title">' . htmlspecialchars($tipo['nombre']) . '</div>
                                        <div class="membresia-details">
                                            ' . htmlspecialchars($tipo['descripcion']) . '<br>
                                            ⏱️ Duración: ' . $tipo['duracion_dias'] . ' días<br>
                                            💵 Precio: <span class="precio">$' . number_format($tipo['precio'], 2) . '</span>
                                        </div>
                                    </label>
                                  </div>';
                            }
                        }
                        ?>
                    </div>

                    <button type="submit" name="asignar_membresia" class="btn btn-success">Asignar Membresía</button>
                    <a href="asignar_membresia.php" class="btn btn-secondary">🔄 Buscar Otro Cliente</a>
                </form>
            </div>
        <?php endif; ?>

        <div style="margin-top: 20px; text-align: center;">
            <a href="registrar_pago.php" class="btn btn-secondary">Ir a Registrar Pago</a>
        </div>
    </div>

    <footer>
        <p>&copy; 2025 Sistema de Gimnasio - Todos los derechos reservados</p>
    </footer>
</body>

</html>

<?php
$conn->close();
?>