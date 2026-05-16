<?php
require "conexion.php"; 
$mensaje = ""; $tipo_alerta = "";

// A) ALTAS - Usando tabla 'devolucion' de tu imagen
if (isset($_POST['alta'])) {
    $id = $_POST['id_dev'];
    $obs = $_POST['observaciones'];
    $sql = "INSERT INTO devolucion (idDevolucion, observaciones, fecha) VALUES ('$id', '$obs', NOW())";
    if ($conn->query($sql)) { $mensaje = "Incidencia registrada."; $tipo_alerta = "success"; }
}

// B) CONSULTA
$lista = $conn->query("SELECT * FROM devolucion ORDER BY idDevolucion DESC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes/Devoluciones - CREN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f5f5f7; margin: 0; padding-top: 100px; font-family: -apple-system, sans-serif; }
        header { height: 80px; background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid #d2d2d7; position: fixed; top: 0; width: 100%; z-index: 999; display: flex; align-items: center; }
        .nav-container { width: 100%; max-width: 1100px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 40px; }
        .nav-links { display: flex; gap: 40px; list-style: none; align-items: center; margin:0; padding:0; }
        .nav-links a { text-decoration: none; color: #1d1d1f; font-weight: 500; }
        .main-wrapper { max-width: 1100px; margin: 0 auto; padding: 0 40px; }
        .card-form { background: white; padding: 30px; border-radius: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); border: 1px solid #e5e7eb; }
        input { width: 100%; padding: 12px; margin: 10px 0 15px; border: 1px solid #d2d2d7; border-radius: 10px; background: #f5f5f7; box-sizing: border-box; }
        .btn-primario { padding: 14px 25px; border: none; border-radius: 12px; background: #1e3a8a; color: white; font-weight: 600; cursor: pointer; width: 100%; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; color: #86868b; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #f5f5f7; font-size: 14px; }
    </style>
</head>
<body>
<header>
    <div class="nav-container">
        <div class="logo"><strong>CREN</strong> Lab</div>
        <ul class="nav-links">
            <li><a href="diseno1adm.php">Inicio</a></li>
            <li><a href="prestamos.php">Préstamos</a></li>
            <li><a href="inventario.php">Inventario</a></li>
            <li><a href="usuarios.php">Usuarios</a></li>
        </ul>
    </div>
</header>

<div class="main-wrapper">
    <div class="card-form">
        <h3><i class="fas fa-exclamation-triangle"></i> Registrar Incidencia (Devolución)</h3>
        <form method="POST">
            <input type="text" name="id_dev" placeholder="Folio de Devolución" required>
            <input type="text" name="observaciones" placeholder="¿Qué sucedió con el material?" required>
            <button type="submit" name="alta" class="btn-primario">Guardar Reporte</button>
        </form>
    </div>

    <div class="card-form">
        <h3><i class="fas fa-list"></i> Historial</h3>
        <table>
            <thead><tr><th>Folio</th><th>Observaciones</th><th>Fecha</th></tr></thead>
            <tbody>
                <?php while($row = $lista->fetch_assoc()): ?>
                <tr>
                    <td><code><?php echo $row['idDevolucion']; ?></code></td>
                    <td><?php echo $row['observaciones']; ?></td>
                    <td><?php echo $row['fecha']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>