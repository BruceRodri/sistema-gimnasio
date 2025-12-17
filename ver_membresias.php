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

// =============================================
// ACTUALIZACIÓN AUTOMÁTICA DE ESTADOS
// =============================================
// 1. Marcar como 'vencida' las que tienen fecha_fin < hoy
$sql_update_vencidas = "UPDATE membresias 
                        SET estado = 'vencida' 
                        WHERE fecha_fin < CURDATE() 
                        AND estado = 'activa'";
$conn->query($sql_update_vencidas);

// 2. Marcar como 'activa' las que tienen fecha_fin >= hoy (por si se renovó)
$sql_update_activas = "UPDATE membresias 
                       SET estado = 'activa' 
                       WHERE fecha_fin >= CURDATE() 
                       AND estado = 'vencida'";
$conn->query($sql_update_activas);

// =============================================
// CONSULTAS PRINCIPALES CON LÓGICA EN TIEMPO REAL
// =============================================

// Consulta para membresías ACTIVAS (fecha_fin >= hoy)
$sql_activas = "SELECT 
                    clientes.id as cliente_id,
                    clientes.nombre, 
                    clientes.apellido,
                    clientes.cedula,
                    tipos_membresia.nombre AS tipo_membresia, 
                    membresias.id as membresia_id,
                    membresias.fecha_inicio, 
                    membresias.fecha_fin, 
                    membresias.estado,
                    DATEDIFF(membresias.fecha_fin, CURDATE()) as dias_restantes
                FROM membresias
                JOIN clientes ON membresias.cliente_id = clientes.id
                JOIN tipos_membresia ON membresias.tipo_membresia_id = tipos_membresia.id
                WHERE membresias.fecha_fin >= CURDATE() -- LÓGICA CLAVE AQUÍ
                ORDER BY membresias.fecha_fin ASC";

// Consulta para membresías VENCIDAS (fecha_fin < hoy)
$sql_vencidas = "SELECT 
                    clientes.id as cliente_id,
                    clientes.nombre, 
                    clientes.apellido,
                    clientes.cedula,
                    tipos_membresia.nombre AS tipo_membresia, 
                    membresias.id as membresia_id,
                    membresias.fecha_inicio, 
                    membresias.fecha_fin, 
                    membresias.estado
                FROM membresias
                JOIN clientes ON membresias.cliente_id = clientes.id
                JOIN tipos_membresia ON membresias.tipo_membresia_id = tipos_membresia.id
                WHERE membresias.fecha_fin < CURDATE() -- LÓGICA CLAVE AQUÍ
                ORDER BY membresias.fecha_fin DESC";

// Consulta para clientes SIN membresía (NUNCA han tenido membresía)
$sql_sin_membresia = "SELECT 
                        clientes.id as cliente_id,
                        clientes.nombre,
                        clientes.apellido,
                        clientes.cedula,
                        clientes.telefono,
                        clientes.email
                      FROM clientes
                      WHERE clientes.id NOT IN (
                          SELECT DISTINCT cliente_id FROM membresias
                      )
                      ORDER BY clientes.nombre ASC";

$result_activas = $conn->query($sql_activas);
$result_vencidas = $conn->query($sql_vencidas);
$result_sin_membresia = $conn->query($sql_sin_membresia);

// Contar estadísticas
$total_activas = $result_activas->num_rows;
$total_vencidas = $result_vencidas->num_rows;
$total_sin_membresia = $result_sin_membresia->num_rows;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Membresías - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="ver_membresias.css?v=<?php echo time(); ?>">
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
            <a href="auditorias_dashboard.php">Auditorias</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </div>

    <div class="container">
        <h1>Gestión de Membresías</h1>

        <!-- Nota informativa -->
        <div class="alert alert-info">
            <strong>Nota:</strong> Los estados se actualizan automáticamente según la fecha actual.
            <small>Fecha actual: <?php echo date('d/m/Y'); ?></small>
        </div>

        <!-- Estadísticas -->
        <div class="stats-container">
            <div class="stat-card green">
                <h3>Membresías Activas</h3>
                <div class="value"><?php echo $total_activas; ?></div>
            </div>
            <div class="stat-card red">
                <h3>Membresías Vencidas</h3>
                <div class="value"><?php echo $total_vencidas; ?></div>
            </div>
            <div class="stat-card orange">
                <h3>Clientes Sin Membresía</h3>
                <div class="value"><?php echo $total_sin_membresia; ?></div>
            </div>
        </div>

        <!-- Clientes sin membresía -->
        <?php if ($total_sin_membresia > 0): ?>
            <div class="alert alert-warning">
                Hay <strong><?php echo $total_sin_membresia; ?></strong> cliente(s) sin membresía activa. Revise la lista
                a continuación.
            </div>

            <h2> Clientes Sin Membresía Activa</h2>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Cédula</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result_sin_membresia->data_seek(0);
                    while ($row = $result_sin_membresia->fetch_assoc()) {
                        echo "<tr>
                            <td><strong>" . htmlspecialchars($row['nombre'] . ' ' . $row['apellido']) . "</strong></td>
                            <td>" . htmlspecialchars($row['cedula']) . "</td>
                            <td>" . htmlspecialchars($row['telefono']) . "</td>
                            <td>" . htmlspecialchars($row['email']) . "</td>
                            <td class='actions'>
                                <a href='asignar_membresia.php?cedula=" . urlencode($row['cedula']) . "' class='btn btn-success'>➕ Asignar Membresía</a>
                            </td>
                          </tr>";
                    }
                    ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- Membresías Activas -->
        <h2>Membresías Activas (Fecha fin: <?php echo date('d/m/Y'); ?> o posterior)</h2>
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Cédula</th>
                    <th>Tipo Membresía</th>
                    <th>Fecha Inicio</th>
                    <th>Fecha Fin</th>
                    <th>Días Restantes</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result_activas->num_rows > 0) {
                    while ($row = $result_activas->fetch_assoc()) {
                        $dias = $row['dias_restantes'];
                        $badge_dias = $dias <= 7 ? 'badge-proxima' : 'badge-activa';
                        $estado_display = ($row['estado'] == 'activa') ? 'Activa' : 'Activa (Reactivada)';

                        echo "<tr>
                                <td><strong>" . htmlspecialchars($row['nombre'] . ' ' . $row['apellido']) . "</strong></td>
                                <td>" . htmlspecialchars($row['cedula']) . "</td>
                                <td>" . htmlspecialchars($row['tipo_membresia']) . "</td>
                                <td>" . date('d/m/Y', strtotime($row['fecha_inicio'])) . "</td>
                                <td>" . date('d/m/Y', strtotime($row['fecha_fin'])) . "</td>
                                <td><span class='badge $badge_dias'>$dias días</span></td>
                                <td><span class='badge badge-activa'>" . $estado_display . "</span></td>
                                <td class='actions'>
                                    <a href='renovar_membresia.php?cliente_id=" . $row['cliente_id'] . "' class='btn btn-warning'>🔄 Renovar</a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' class='no-data'>No hay membresías activas.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Membresías Vencidas -->
        <h2>Membresías Vencidas (Fecha fin anterior a <?php echo date('d/m/Y'); ?>)</h2>
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Cédula</th>
                    <th>Tipo Membresía</th>
                    <th>Fecha Inicio</th>
                    <th>Fecha Fin</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result_vencidas->num_rows > 0) {
                    while ($row = $result_vencidas->fetch_assoc()) {
                        echo "<tr>
                                <td><strong>" . htmlspecialchars($row['nombre'] . ' ' . $row['apellido']) . "</strong></td>
                                <td>" . htmlspecialchars($row['cedula']) . "</td>
                                <td>" . htmlspecialchars($row['tipo_membresia']) . "</td>
                                <td>" . date('d/m/Y', strtotime($row['fecha_inicio'])) . "</td>
                                <td>" . date('d/m/Y', strtotime($row['fecha_fin'])) . "</td>
                                <td><span class='badge badge-vencida'>Vencida</span></td>
                                <td class='actions'>
                                    <a href='renovar_membresia.php?cliente_id=" . $row['cliente_id'] . "' class='btn btn-primary'>🔄 Renovar Membresía</a>
                                </td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' class='no-data'>No hay membresías vencidas.</td></tr>";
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
$conn->close();
?>