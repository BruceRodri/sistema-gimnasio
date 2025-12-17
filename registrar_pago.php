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
$membresias_disponibles = [];

// PASO 1: Buscar cliente por cédula
if (isset($_POST['buscar_cliente'])) {
    $cedula = trim($_POST['cedula']);

    if (empty($cedula)) {
        $message = "Por favor ingrese una cédula.";
        $message_type = "error";
    } else {
        // Buscar cliente
        $sql_cliente = "SELECT * FROM clientes WHERE cedula = ?";
        $stmt = $conn->prepare($sql_cliente);
        $stmt->bind_param("s", $cedula);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $cliente_encontrado = $result->fetch_assoc();

            // Buscar membresías activas del cliente
            $sql_membresias = "SELECT 
                                membresias.id,
                                tipos_membresia.nombre AS tipo_membresia,
                                tipos_membresia.precio,
                                membresias.fecha_inicio,
                                membresias.fecha_fin,
                                membresias.estado
                               FROM membresias
                               JOIN tipos_membresia ON membresias.tipo_membresia_id = tipos_membresia.id
                               WHERE membresias.cliente_id = ? AND membresias.estado = 'activa'";

            $stmt_memb = $conn->prepare($sql_membresias);
            $stmt_memb->bind_param("i", $cliente_encontrado['id']);
            $stmt_memb->execute();
            $result_memb = $stmt_memb->get_result();

            while ($row = $result_memb->fetch_assoc()) {
                $membresias_disponibles[] = $row;
            }

            if (count($membresias_disponibles) == 0) {
                $message = "El cliente no tiene membresías activas. Por favor, asigne una membresía primero.";
                $message_type = "warning";
            }

            $stmt_memb->close();
        } else {
            $message = "❌ Cliente no encontrado. Verifique la cédula o regístrelo primero.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// PASO 2: Registrar el pago
if (isset($_POST['registrar_pago'])) {
    $cliente_id = intval($_POST['cliente_id']);
    $membresia_id = intval($_POST['membresia_id']);
    $monto = floatval($_POST['monto']);
    $metodo_pago = $_POST['metodo_pago'];

    // Validaciones
    if ($cliente_id <= 0 || $membresia_id <= 0 || $monto <= 0) {
        $message = "Datos inválidos. Por favor complete todos los campos.";
        $message_type = "error";
    } else {
        // Insertar el pago
        $sql_insert = "INSERT INTO pagos (cliente_id, membresia_id, monto, metodo_pago) VALUES (?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iids", $cliente_id, $membresia_id, $monto, $metodo_pago);

        if ($stmt_insert->execute()) {
            $message = "✅ ¡Pago registrado exitosamente! ID de pago: #" . $stmt_insert->insert_id;
            $message_type = "success";

            // Limpiar variables para nuevo registro
            $cliente_encontrado = null;
            $membresias_disponibles = [];
        } else {
            $message = "❌ Error al registrar el pago: " . $conn->error;
            $message_type = "error";
        }
        $stmt_insert->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Pago - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="registrar_pago.css?v=<?php echo time(); ?>">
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
            <a href="ver_pagos.php">Pagos</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </div>

    <div class="container">
        <h1>Registrar Nuevo Pago</h1>

        <!-- Indicador de pasos -->
        <div class="steps">
            <div class="step <?php echo ($cliente_encontrado == null) ? 'active' : ''; ?>">
                <div class="step-number">1</div>
                <div class="step-title">Buscar Cliente</div>
            </div>
            <div
                class="step <?php echo ($cliente_encontrado != null && count($membresias_disponibles) > 0) ? 'active' : ''; ?>">
                <div class="step-number">2</div>
                <div class="step-title">Registrar Pago</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-title">Confirmación</div>
            </div>
        </div>

        <?php if ($message != ""): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- PASO 1: Buscar Cliente -->
        <?php if ($cliente_encontrado == null): ?>
            <div class="form-section">
                <h2>🔍 Paso 1: Buscar Cliente por Cédula</h2>
                <form method="POST" action="registrar_pago.php">
                    <div class="form-group">
                        <label for="cedula">Cédula del Cliente:</label>
                        <input type="text" id="cedula" name="cedula" placeholder="Ingrese la cédula del cliente" required
                            autofocus>
                    </div>
                    <button type="submit" name="buscar_cliente" class="btn btn-primary">🔍 Buscar Cliente</button>
                    <a href="clientes.php" class="btn btn-secondary">👥 Ver todos los clientes</a>
                </form>
            </div>
        <?php endif; ?>

        <!-- PASO 2: Información del Cliente y Registro de Pago -->
        <?php if ($cliente_encontrado != null): ?>
            <div class="cliente-info">
                <h3>Cliente Encontrado</h3>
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

            <?php if (count($membresias_disponibles) > 0): ?>
                <div class="form-section">
                    <h2>Paso 2: Registrar Pago</h2>
                    <form method="POST" action="registrar_pago.php" id="form-pago">
                        <input type="hidden" name="cliente_id" value="<?php echo $cliente_encontrado['id']; ?>">

                        <div class="form-group">
                            <label>Seleccione la Membresía:</label>
                            <?php foreach ($membresias_disponibles as $membresia): ?>
                                <div class="membresia-card"
                                    onclick="seleccionarMembresia(<?php echo $membresia['id']; ?>, <?php echo $membresia['precio']; ?>)">
                                    <div class="membresia-title">
                                        <input type="radio" name="membresia_id" value="<?php echo $membresia['id']; ?>"
                                            id="memb_<?php echo $membresia['id']; ?>" required>
                                        <?php echo htmlspecialchars($membresia['tipo_membresia']); ?>
                                    </div>
                                    <div class="membresia-details">
                                        Vigencia: <?php echo date('d/m/Y', strtotime($membresia['fecha_inicio'])); ?> -
                                        <?php echo date('d/m/Y', strtotime($membresia['fecha_fin'])); ?>
                                        <br>
                                        Precio: <span
                                            class="precio-destacado">$<?php echo number_format($membresia['precio'], 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="form-group">
                            <label for="monto">Monto a Pagar:</label>
                            <input type="number" id="monto" name="monto" step="0.01" min="0.01" placeholder="0.00" readonly
                                required>
                        </div>

                        <div class="form-group">
                            <label for="metodo_pago">Método de Pago:</label>
                            <select id="metodo_pago" name="metodo_pago" required>
                                <option value="">Seleccione un método</option>
                                <option value="efectivo">Efectivo</option>
                                <option value="tarjeta">Tarjeta de Crédito/Débito</option>
                                <option value="transferencia">Transferencia Bancaria</option>
                            </select>
                        </div>

                        <button type="submit" name="registrar_pago" class="btn btn-success">✅ Registrar Pago</button>
                        <a href="registrar_pago.php" class="btn btn-secondary">🔄 Buscar Otro Cliente</a>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div style="margin-top: 20px; text-align: center;">
            <a href="pagos.php" class="btn btn-secondary">📋 Ver Todos los Pagos</a>
        </div>
    </div>

    <footer>
        <p>&copy; 2025 Sistema de Gimnasio - Todos los derechos reservados</p>
    </footer>

    <script>
        function seleccionarMembresia(membresiaId, precio) {
            // Seleccionar el radio button
            document.getElementById('memb_' + membresiaId).checked = true;

            // Actualizar el monto automáticamente
            document.getElementById('monto').value = precio.toFixed(2);

            // Remover clase selected de todas las tarjetas
            const tarjetas = document.querySelectorAll('.membresia-card');
            tarjetas.forEach(t => t.classList.remove('selected'));

            // Agregar clase selected a la tarjeta clickeada
            event.currentTarget.classList.add('selected');
        }
    </script>
</body>

</html>

<?php
$conn->close();
?>