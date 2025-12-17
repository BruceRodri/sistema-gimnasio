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

// Consulta para obtener todos los pagos con información completa
$sql = "SELECT 
            pagos.id,
            pagos.monto,
            pagos.fecha_pago,
            pagos.metodo_pago,
            clientes.nombre AS cliente_nombre,
            clientes.apellido AS cliente_apellido,
            clientes.cedula,
            tipos_membresia.nombre AS tipo_membresia,
            tipos_membresia.precio,
            membresias.fecha_inicio,
            membresias.fecha_fin,
            membresias.estado AS estado_membresia
        FROM pagos
        JOIN clientes ON pagos.cliente_id = clientes.id
        JOIN membresias ON pagos.membresia_id = membresias.id
        JOIN tipos_membresia ON membresias.tipo_membresia_id = tipos_membresia.id
        ORDER BY pagos.fecha_pago DESC";

$result = $conn->query($sql);

// Calcular estadísticas
$total_ingresos = 0;
$pagos_efectivo = 0;
$pagos_tarjeta = 0;
$pagos_transferencia = 0;
$total_pagos = 0;

if ($result->num_rows > 0) {
    $result->data_seek(0);
    while ($row = $result->fetch_assoc()) {
        $total_ingresos += $row['monto'];
        $total_pagos++;

        switch ($row['metodo_pago']) {
            case 'efectivo':
                $pagos_efectivo++;
                break;
            case 'tarjeta':
                $pagos_tarjeta++;
                break;
            case 'transferencia':
                $pagos_transferencia++;
                break;
        }
    }
    $result->data_seek(0);
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Pagos Realizados - Gimnasio PowerFit</title>
    <link rel="stylesheet" href="pagos.css?v=<?php echo time(); ?>">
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
            <a href="auditorias_dashboard.php">Auditorías</a>
            <a href="logout.php">Cerrar sesión</a>
        </div>
    </div>

    <div class="container">
        <h1>Registro de Pagos Realizados</h1>

        <div class="stats-container">
            <div class="stat-card green">
                <h3>Total Ingresos</h3>
                <div class="value">$<?php echo number_format($total_ingresos, 2); ?></div>
                <div class="subtitle">Acumulado total</div>
            </div>

            <div class="stat-card blue">
                <h3>Total Pagos</h3>
                <div class="value"><?php echo $total_pagos; ?></div>
                <div class="subtitle">Transacciones registradas</div>
            </div>

            <div class="stat-card orange">
                <h3>Promedio por Pago</h3>
                <div class="value">
                    $<?php echo $total_pagos > 0 ? number_format($total_ingresos / $total_pagos, 2) : '0.00'; ?>
                </div>
                <div class="subtitle">Monto promedio</div>
            </div>

            <div class="stat-card purple">
                <h3>Métodos de Pago</h3>
                <div class="value" style="font-size: 18px;">
                    💵 <?php echo $pagos_efectivo; ?> | 
                    💳 <?php echo $pagos_tarjeta; ?> | 
                    🏦 <?php echo $pagos_transferencia; ?>
                </div>
                <div class="subtitle">Efectivo | Tarjeta | Transferencia</div>
            </div>
        </div>

        <a href="registrar_pago.php" class="btn-primary">Registrar Nuevo Pago</a>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Cédula</th>
                        <th>Tipo Membresía</th>
                        <th>Monto</th>
                        <th>Método</th>
                        <th>Fecha Pago</th>
                        <th>Vigencia</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            $metodo_class = "badge-" . $row['metodo_pago'];
                            $estado_class = "badge-" . $row['estado_membresia'];
                            $fecha_pago = date('d/m/Y H:i', strtotime($row['fecha_pago']));
                            $vigencia = date('d/m/Y', strtotime($row['fecha_inicio'])) . ' - ' . date('d/m/Y', strtotime($row['fecha_fin']));

                            echo "<tr>
                                    <td><strong>#" . $row['id'] . "</strong></td>
                                    <td>" . htmlspecialchars($row['cliente_nombre'] . ' ' . $row['cliente_apellido']) . "</td>
                                    <td>" . htmlspecialchars($row['cedula']) . "</td>
                                    <td><strong>" . htmlspecialchars($row['tipo_membresia']) . "</strong></td>
                                    <td class='monto'>$" . number_format($row['monto'], 2) . "</td>
                                    <td><span class='badge $metodo_class'>" . ucfirst($row['metodo_pago']) . "</span></td>
                                    <td>" . $fecha_pago . "</td>
                                    <td style='font-size: 13px;'>" . $vigencia . "</td>
                                    <td><span class='badge $estado_class'>" . ucfirst($row['estado_membresia']) . "</span></td>
                                  </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='9' class='no-data'>
                                <div>No hay pagos registrados</div>
                                <div style='margin-top: 10px; font-size: 14px;'>Comienza registrando el primer pago</div>
                              </td></tr>";
                    }
                    ?>
                </tbody>
            </table>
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