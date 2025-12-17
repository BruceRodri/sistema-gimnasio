<?php
session_start();

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['usuario'])) {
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

// CONSULTA MODIFICADA: Agrupar por los campos principales para evitar duplicados
$sql_auditoria = "SELECT 
                    tabla_afectada,
                    accion,
                    usuario,
                    MAX(fecha_hora) as fecha_hora,
                    MAX(CASE WHEN datos_anteriores LIKE '{%' OR datos_anteriores LIKE 'Nombre:%' THEN datos_anteriores END) as datos_anteriores,
                    MAX(CASE WHEN datos_nuevos LIKE '{%' OR datos_nuevos LIKE 'Nombre:%' THEN datos_nuevos END) as datos_nuevos
                  FROM auditoria 
                  GROUP BY tabla_afectada, accion, usuario, DATE(fecha_hora), HOUR(fecha_hora), MINUTE(fecha_hora)
                  ORDER BY fecha_hora DESC";
                  
$result_auditoria = $conn->query($sql_auditoria);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditorías - Sistema de Gimnasio</title>
    <link rel="stylesheet" href="auditorias_dashboard.css">
    <style>
        .datos-auditoria {
            max-width: 300px;
            word-wrap: break-word;
            background-color: #f5f5f5;
            padding: 8px;
            border-radius: 4px;
            font-size: 14px;
            border: 1px solid #ddd;
        }
        
        .campo-item {
            margin-bottom: 4px;
            padding-bottom: 4px;
            border-bottom: 1px dotted #ccc;
        }
        
        .campo-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .campo-nombre {
            font-weight: bold;
            color: #333;
        }
    </style>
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
        <h1>Historial de Auditorías</h1>

        <table>
            <thead>
                <tr>
                    <th>Tabla Afectada</th>
                    <th>Acción</th>
                    <th>Usuario</th>
                    <th>Fecha y Hora</th>
                    <th>Datos Anteriores</th>
                    <th>Datos Nuevos</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_auditoria->num_rows > 0): ?>
                    <?php while ($row = $result_auditoria->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['tabla_afectada']); ?></td>
                            <td><?php echo htmlspecialchars($row['accion']); ?></td>
                            <td><?php echo htmlspecialchars($row['usuario']); ?></td>
                            <td><?php echo htmlspecialchars($row['fecha_hora']); ?></td>
                            <td>
                                <div class="datos-auditoria">
                                    <?php 
                                    echo formatAuditoriaData($row['datos_anteriores']);
                                    ?>
                                </div>
                            </td>
                            <td>
                                <div class="datos-auditoria">
                                    <?php 
                                    echo formatAuditoriaData($row['datos_nuevos']);
                                    ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No se han registrado auditorías aún.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <footer>
        <p>&copy; 2025 Sistema de Gimnasio - Todos los derechos reservados</p>
    </footer>

</body>

</html>

<?php
// Función para formatear los datos de auditoría
function formatAuditoriaData($data) {
    if (empty($data)) {
        return '<em>Sin datos</em>';
    }
    
    $output = '';
    
    // Intentar decodificar como JSON
    if (strpos($data, '{') === 0) {
        $json_data = json_decode($data, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($json_data)) {
            foreach ($json_data as $key => $value) {
                if (!empty($value)) {
                    $output .= '<div class="campo-item">';
                    $output .= '<span class="campo-nombre">' . htmlspecialchars(ucfirst($key)) . ':</span> ';
                    $output .= htmlspecialchars($value);
                    $output .= '</div>';
                }
            }
            return $output;
        }
    }
    
    // Si es texto con formato "Campo: valor, Campo: valor"
    if (strpos($data, ':') !== false) {
        // Separar por comas
        $items = explode(', ', $data);
        foreach ($items as $item) {
            if (strpos($item, ':') !== false) {
                list($campo, $valor) = explode(':', $item, 2);
                $output .= '<div class="campo-item">';
                $output .= '<span class="campo-nombre">' . htmlspecialchars(trim($campo)) . ':</span> ';
                $output .= htmlspecialchars(trim($valor));
                $output .= '</div>';
            } else {
                $output .= '<div class="campo-item">' . htmlspecialchars($item) . '</div>';
            }
        }
        return $output;
    }
    
    // Si no tiene formato conocido, mostrar tal cual
    return htmlspecialchars($data);
}

// Cerrar la conexión
$conn->close();
?>