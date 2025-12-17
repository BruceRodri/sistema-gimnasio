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
$cliente_id = isset($_GET['cliente_id']) ? intval($_GET['cliente_id']) : 0;

if ($cliente_id == 0) {
    header("Location: ver_membresias.php");
    exit();
}

// Obtener información del cliente
$sql_cliente = "SELECT * FROM clientes WHERE id = ?";
$stmt = $conn->prepare($sql_cliente);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result_cliente = $stmt->get_result();

if ($result_cliente->num_rows == 0) {
    header("Location: ver_membresias.php");
    exit();
}

$cliente = $result_cliente->fetch_assoc();
$stmt->close();

// Obtener membresía actual (activa o vencida más reciente)
$sql_membresia_actual = "SELECT 
                            membresias.*,
                            tipos_membresia.nombre as tipo_nombre,
                            tipos_membresia.precio,
                            tipos_membresia.duracion_dias
                         FROM membresias
                         JOIN tipos_membresia ON membresias.tipo_membresia_id = tipos_membresia.id
                         WHERE membresias.cliente_id = ?
                         ORDER BY membresias.fecha_fin DESC
                         LIMIT 1";
$stmt_actual = $conn->prepare($sql_membresia_actual);
$stmt_actual->bind_param("i", $cliente_id);
$stmt_actual->execute();
$result_actual = $stmt_actual->get_result();
$membresia_actual = $result_actual->fetch_assoc();
$stmt_actual->close();

// Obtener todos los tipos de membresía disponibles
$sql_tipos = "SELECT * FROM tipos_membresia ORDER BY precio ASC";
$result_tipos = $conn->query($sql_tipos);

// Procesar renovación
if (isset($_POST['renovar'])) {
    $tipo_membresia_id = intval($_POST['tipo_membresia_id']);
    
    // Obtener duración del tipo de membresía
    $sql_duracion = "SELECT duracion_dias FROM tipos_membresia WHERE id = ?";
    $stmt_dur = $conn->prepare($sql_duracion);
    $stmt_dur->bind_param("i", $tipo_membresia_id);
    $stmt_dur->execute();
    $result_dur = $stmt_dur->get_result();
    $tipo_data = $result_dur->fetch_assoc();
    $duracion = $tipo_data['duracion_dias'];
    $stmt_dur->close();
    
    // Calcular fechas
    $fecha_inicio = date('Y-m-d');
    
    if ($membresia_actual && $membresia_actual['estado'] == 'activa') {
        // La nueva inicia después de la actual
        $fecha_inicio = date('Y-m-d', strtotime($membresia_actual['fecha_fin'] . ' +1 day'));
    }
    
    $fecha_fin = date('Y-m-d', strtotime("$fecha_inicio +$duracion days"));
    
    // ELIMINAR TODAS las membresías anteriores del cliente (activas y vencidas)
    $sql_delete_all = "DELETE FROM membresias WHERE cliente_id = ?";
    $stmt_del_all = $conn->prepare($sql_delete_all);
    $stmt_del_all->bind_param("i", $cliente_id);
    $stmt_del_all->execute();
    $stmt_del_all->close();
    
    // Insertar nueva membresía
    $sql_insert = "INSERT INTO membresias (cliente_id, tipo_membresia_id, fecha_inicio, fecha_fin, estado) 
                   VALUES (?, ?, ?, ?, 'activa')";
    $stmt_ins = $conn->prepare($sql_insert);
    $stmt_ins->bind_param("iiss", $cliente_id, $tipo_membresia_id, $fecha_inicio, $fecha_fin);
    
    if ($stmt_ins->execute()) {
        $message = "✅ ¡Membresía renovada exitosamente!<br>Nueva vigencia: " . date('d/m/Y', strtotime($fecha_inicio)) . " al " . date('d/m/Y', strtotime($fecha_fin));
        $message_type = "success";
        
        // Recargar datos de membresía actual
        $stmt_actual = $conn->prepare($sql_membresia_actual);
        $stmt_actual->bind_param("i", $cliente_id);
        $stmt_actual->execute();
        $result_actual = $stmt_actual->get_result();
        $membresia_actual = $result_actual->fetch_assoc();
        $stmt_actual->close();
    } else {
        $message = "❌ Error al renovar membresía: " . $conn->error;
        $message_type = "error";
    }
    $stmt_ins->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Renovar Membresía - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="renovar_membresia.css?v=<?php echo time(); ?>">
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
        <h1>🔄 Renovar Membresía</h1>

        <?php if ($message != ""): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
                <div style="margin-top: 15px;">
                    <a href="ver_membresias.php" class="btn btn-primary">← Volver a Membresías</a>
                    <a href="registrar_pago.php?cedula=<?php echo urlencode($cliente['cedula']); ?>" class="btn btn-success">💰 Registrar Pago</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Información del Cliente -->
        <div class="cliente-info">
            <h2>👤 Información del Cliente</h2>
            <div class="info-row">
                <span>Nombre:</span>
                <span><strong><?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?></strong></span>
            </div>
            <div class="info-row">
                <span>Cédula:</span>
                <span><?php echo htmlspecialchars($cliente['cedula']); ?></span>
            </div>
            <div class="info-row">
                <span>Teléfono:</span>
                <span><?php echo htmlspecialchars($cliente['telefono']); ?></span>
            </div>
            <div class="info-row">
                <span>Email:</span>
                <span><?php echo htmlspecialchars($cliente['email']); ?></span>
            </div>
        </div>

        <!-- Membresía Actual -->
        <?php if ($membresia_actual): ?>
        <div class="membresia-actual">
            <h3>📋 Membresía Actual</h3>
            <p><strong>Tipo:</strong> <?php echo htmlspecialchars($membresia_actual['tipo_nombre']); ?></p>
            <p><strong>Vigencia:</strong> <?php echo date('d/m/Y', strtotime($membresia_actual['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($membresia_actual['fecha_fin'])); ?></p>
            <p><strong>Estado:</strong> <span class="badge badge-<?php echo $membresia_actual['estado']; ?>"><?php echo ucfirst($membresia_actual['estado']); ?></span></p>
            
            <?php if ($membresia_actual['estado'] == 'vencida'): ?>
                <p style="color: #721c24; margin-top: 10px;">⚠️ <strong>Esta membresía está vencida. La renovación comenzará desde hoy.</strong></p>
            <?php else: ?>
                <p style="color: #155724; margin-top: 10px;">✅ La renovación comenzará el día siguiente al vencimiento actual.</p>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="membresia-actual">
            <h3>⚠️ Sin Membresía</h3>
            <p>Este cliente no tiene ninguna membresía registrada. Se creará una nueva desde hoy.</p>
        </div>
        <?php endif; ?>

        <!-- Formulario de Renovación -->
        <div class="form-section">
            <h2>🎫 Seleccione el Tipo de Membresía</h2>
            <form method="POST" action="">
                <?php
                if ($result_tipos->num_rows > 0) {
                    while ($tipo = $result_tipos->fetch_assoc()) {
                        $selected = ($membresia_actual && $tipo['id'] == $membresia_actual['tipo_membresia_id']) ? 'selected' : '';
                        echo '<div class="membresia-option ' . $selected . '" onclick="seleccionarMembresia(' . $tipo['id'] . ')">
                                <label style="cursor: pointer; display: block;">
                                    <input type="radio" name="tipo_membresia_id" value="' . $tipo['id'] . '" id="tipo_' . $tipo['id'] . '" required ' . ($selected ? 'checked' : '') . '>
                                    <div class="membresia-title">🎫 ' . htmlspecialchars($tipo['nombre']) . '</div>
                                    <div class="membresia-details">
                                        📝 ' . htmlspecialchars($tipo['descripcion']) . '<br>
                                        ⏱️ Duración: ' . $tipo['duracion_dias'] . ' días<br>
                                        💵 Precio: <span class="precio">$' . number_format($tipo['precio'], 2) . '</span>
                                    </div>
                                </label>
                              </div>';
                    }
                }
                ?>

                <div style="margin-top: 20px;">
                    <button type="submit" name="renovar" class="btn btn-primary">✅ Renovar Membresía</button>
                    <a href="ver_membresias.php" class="btn btn-secondary">❌ Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2025 Sistema de Gimnasio - Todos los derechos reservados</p>
    </footer>

    <script>
        function seleccionarMembresia(id) {
            // Seleccionar el radio button
            document.getElementById('tipo_' + id).checked = true;
            
            // Remover clase selected de todas las opciones
            const opciones = document.querySelectorAll('.membresia-option');
            opciones.forEach(o => o.classList.remove('selected'));
            
            // Agregar clase selected a la opción clickeada
            event.currentTarget.classList.add('selected');
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>