<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.php"); exit();
}

require "conexion.php";
$mensaje = "";

// --- LÓGICA DE ACCIONES ---

// 1. Confirmar Entrega (Por Token)
if (isset($_GET['confirmar_token'])) {
    $t = $conn->real_escape_string($_GET['confirmar_token']);
    $sql = "UPDATE prestamo SET estado = 'activo' WHERE token = '$t'";
    if ($conn->query($sql)) { $mensaje = "✅ Materiales entregados correctamente."; }
}

// 2. Rechazar Solicitud (Por Token)
if (isset($_GET['rechazar_token'])) {
    $t = $conn->real_escape_string($_GET['rechazar_token']);
    $sql = "UPDATE prestamo SET estado = 'rechazado' WHERE token = '$t'";
    if ($conn->query($sql)) { $mensaje = "❌ Solicitud rechazada."; }
}

// 3. Registrar Devolución (Individual - Como lo tenías)
if (isset($_GET['devolver'])) {
    $id = $_GET['devolver'];
    $sql = "UPDATE prestamo SET estado = 'devuelto', fecha_devolucion = NOW() WHERE idPrestamo = $id";
    if ($conn->query($sql)) { $mensaje = "🔄 Devolución registrada con éxito."; }
}

// --- CONSULTAS ---

// Solicitudes (Agrupadas por Token para el Carrito)
$pendientes = $conn->query("SELECT p.token, p.fecha, a.nombre as alumno, 
               GROUP_CONCAT(m.nombre SEPARATOR '<br>• ') as materiales, COUNT(m.idMaterial) as total
               FROM prestamo p 
               INNER JOIN alumno a ON p.idAlumno = a.idAlumno 
               INNER JOIN material m ON p.idMaterial = m.idMaterial 
               WHERE p.estado = 'solicitado' 
               GROUP BY p.token ORDER BY p.fecha DESC");

// Préstamos Activos (Individuales para poder devolver uno por uno)
$activos = $conn->query("SELECT p.idPrestamo, a.nombre as alumno, m.nombre as material, p.fecha, p.token 
               FROM prestamo p 
               INNER JOIN alumno a ON p.idAlumno = a.idAlumno 
               INNER JOIN material m ON p.idMaterial = m.idMaterial 
               WHERE p.estado = 'activo' ORDER BY p.fecha DESC");

// Historial (Devueltos y Rechazados)
$historial = $conn->query("SELECT p.idPrestamo, a.nombre as alumno, m.nombre as material, p.fecha, p.fecha_devolucion, p.estado 
               FROM prestamo p 
               INNER JOIN alumno a ON p.idAlumno = a.idAlumno 
               INNER JOIN material m ON p.idMaterial = m.idMaterial 
               WHERE p.estado IN ('devuelto', 'rechazado') ORDER BY p.fecha_devolucion DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Préstamos - CREN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: sans-serif; background: #f4f7f6; padding: 30px; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 30px; }
        h2 { border-bottom: 2px solid #2E5A27; padding-bottom: 10px; color: #2E5A27; font-size: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #eee; padding: 12px; text-align: left; font-size: 14px; }
        td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; }
        
        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 12px; display: inline-block; }
        .btn-confirm { background: #2ecc71; color: white; }
        .btn-reject { background: #e74c3c; color: white; margin-left: 5px; }
        .btn-return { background: #3498db; color: white; }
        
        .badge-token { background: #e1f5fe; color: #0288d1; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-weight: bold; }
        .status-devuelto { color: #2ecc71; font-weight: bold; }
        .status-rechazado { color: #e74c3c; font-weight: bold; }
        .alert { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>

<div class="container">
    <?php if($mensaje): ?> <div class="alert"><?php echo $mensaje; ?></div> <?php endif; ?>

    <div class="card">
        <h2><i class="fas fa-clock"></i> Solicitudes por Confirmar (Carritos)</h2>
        <table>
            <thead>
                <tr>
                    <th>Alumno</th>
                    <th>Materiales</th>
                    <th>Token</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $pendientes->fetch_assoc()): ?>
                <tr>
                    <td><b><?php echo $row['alumno']; ?></b></td>
                    <td>• <?php echo $row['materiales']; ?></td>
                    <td><span class="badge-token"><?php echo $row['token']; ?></span></td>
                    <td>
                        <a href="?confirmar_token=<?php echo $row['token']; ?>" class="btn btn-confirm">ENTREGAR TODO</a>
                        <a href="?rechazar_token=<?php echo $row['token']; ?>" class="btn btn-reject" onclick="return confirm('¿Rechazar solicitud?')"><i class="fas fa-times"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2><i class="fas fa-exchange-alt"></i> Préstamos en Curso</h2>
        <table>
            <thead>
                <tr>
                    <th>Alumno</th>
                    <th>Material</th>
                    <th>Fecha Préstamo</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $activos->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['alumno']; ?></td>
                    <td><?php echo $row['material']; ?></td>
                    <td><?php echo $row['fecha']; ?></td>
                    <td>
                        <a href="?devolver=<?php echo $row['idPrestamo']; ?>" class="btn btn-return">REGISTRAR DEVOLUCIÓN</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2><i class="fas fa-history"></i> Historial Reciente</h2>
        <table>
            <thead>
                <tr>
                    <th>Alumno</th>
                    <th>Material</th>
                    <th>Estado</th>
                    <th>Fecha Final</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $historial->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['alumno']; ?></td>
                    <td><?php echo $row['material']; ?></td>
                    <td><span class="status-<?php echo $row['estado']; ?>"><?php echo strtoupper($row['estado']); ?></span></td>
                    <td><?php echo $row['fecha_devolucion'] ? $row['fecha_devolucion'] : '---'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>