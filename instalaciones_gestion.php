<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.php"); exit();
}

require "conexion.php";
$mensaje = "";
$tipo_mensaje = "";

// 1. Confirmar solicitud por token
if (isset($_GET['confirmar'])) {
    $t = $conn->real_escape_string($_GET['confirmar']);
    if ($conn->query("UPDATE Solicitudes_Instalacion SET estado = 'confirmado' WHERE token = '$t'")) {
        $mensaje = "Solicitud confirmada correctamente.";
        $tipo_mensaje = "exito";
    }
}

// 2. Rechazar solicitud por token
if (isset($_GET['rechazar'])) {
    $t = $conn->real_escape_string($_GET['rechazar']);
    if ($conn->query("UPDATE Solicitudes_Instalacion SET estado = 'rechazado' WHERE token = '$t'")) {
        $mensaje = "Solicitud rechazada.";
        $tipo_mensaje = "info";
    }
}

// --- CONSULTAS ---
$pendientes  = $conn->query("SELECT * FROM Solicitudes_Instalacion WHERE estado = 'pendiente'  ORDER BY fecha ASC,  hora_de ASC");
$confirmadas = $conn->query("SELECT * FROM Solicitudes_Instalacion WHERE estado = 'confirmado' ORDER BY fecha DESC, hora_de DESC");
$historial   = $conn->query("SELECT * FROM Solicitudes_Instalacion WHERE estado = 'rechazado'  ORDER BY created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Instalaciones - CREN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: sans-serif; background: #f4f7f6; padding: 30px; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; }

        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .top-bar h1 { color: #2E5A27; font-size: 22px; margin: 0; }
        .top-bar a { text-decoration: none; color: #666; font-size: 14px; }

        .card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.07); margin-bottom: 30px; }
        h2 { border-bottom: 2px solid #2E5A27; padding-bottom: 10px; color: #2E5A27; font-size: 18px; margin-top: 0; }
        .conteo { font-size: 13px; color: #888; font-weight: normal; margin-left: 8px; }

        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #eee; padding: 11px 14px; text-align: left; font-size: 13px; }
        td { padding: 12px 14px; border-bottom: 1px solid #eee; font-size: 13px; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }

        /* Badges */
        .badge-token { background: #e1f5fe; color: #0288d1; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-weight: bold; font-size: 13px; }
        .badge-cct   { background: #e8f5e9; color: #2E5A27; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-size: 12px; }
        .badge-lab   { background: #f3e5f5; color: #6a1b9a; padding: 3px 8px; border-radius: 4px; font-size: 12px; }

        /* Botones */
        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 12px; display: inline-block; cursor: pointer; border: none; }
        .btn-confirm { background: #2E5A27; color: white; }
        .btn-reject  { background: #e74c3c; color: white; margin-left: 5px; }

        /* Hora */
        .hora-rango { font-size: 13px; color: #555; white-space: nowrap; }
        .hora-rango i { color: #aaa; margin: 0 3px; }

        /* Estado confirmado */
        .status-confirmado { color: #2E5A27; font-weight: bold; }
        .status-rechazado  { color: #e74c3c; font-weight: bold; }

        /* Alertas */
        .alert-exito { background: #d4edda; color: #155724; padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; font-size: 14px; }
        .alert-info  { background: #E6F1FB; color: #185FA5; padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #B5D4F4; font-size: 14px; }

        .empty-msg { color: #bbb; text-align: center; padding: 24px; font-size: 14px; }

        /* Detalle expandible */
        .btn-detalle { background: none; border: 1px solid #ddd; color: #666; padding: 4px 10px; border-radius: 4px; font-size: 12px; cursor: pointer; }
        .btn-detalle:hover { background: #f5f5f5; }
        .fila-detalle { display: none; background: #fafafa; }
        .fila-detalle td { padding: 12px 20px; }
        .detalle-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; font-size: 13px; }
        .detalle-item label { display: block; font-size: 11px; color: #aaa; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 2px; }
        .detalle-item span  { color: #333; font-weight: 500; }
    </style>
</head>
<body>
<div class="container">

    <div class="top-bar">
        <h1><i class="fas fa-door-open"></i> Gestión de Instalaciones</h1>
        <a href="admin_prestamos.php"><i class="fas fa-arrow-left"></i> Volver a Préstamos</a>
    </div>

    <?php if ($mensaje): ?>
        <div class="alert-<?php echo $tipo_mensaje; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <!-- ── PENDIENTES ── -->
    <div class="card">
        <h2>
            <i class="fas fa-clock"></i> Solicitudes pendientes
            <span class="conteo"><?php echo $pendientes->num_rows; ?> en espera</span>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>Escuela / CCT</th>
                    <th>Profesor</th>
                    <th>Laboratorio</th>
                    <th>Fecha y hora</th>
                    <th>Token</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendientes->num_rows === 0): ?>
                    <tr><td colspan="6" class="empty-msg"><i class="fas fa-check-circle"></i> Sin solicitudes pendientes</td></tr>
                <?php else: ?>
                    <?php $i = 0; while ($row = $pendientes->fetch_assoc()): $i++; ?>
                    <tr>
                        <td>
                            <b><?php echo htmlspecialchars($row['nombre_escuela']); ?></b><br>
                            <span class="badge-cct"><?php echo htmlspecialchars($row['cct']); ?></span>
                            <span style="font-size:12px; color:#aaa; margin-left:4px;"><?php echo htmlspecialchars($row['municipio']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($row['nombre_profesor']); ?></td>
                        <td><span class="badge-lab"><?php echo htmlspecialchars($row['laboratorio']); ?></span></td>
                        <td>
                            <div><?php echo date('d/m/Y', strtotime($row['fecha'])); ?></div>
                            <div class="hora-rango">
                                <?php echo substr($row['hora_de'], 0, 5); ?>
                                <i class="fas fa-arrow-right"></i>
                                <?php echo substr($row['hora_hasta'], 0, 5); ?>
                            </div>
                        </td>
                        <td><span class="badge-token"><?php echo htmlspecialchars($row['token']); ?></span></td>
                        <td>
                            <button class="btn-detalle" onclick="toggleDetalle('d<?php echo $i; ?>')">
                                <i class="fas fa-info-circle"></i> Ver más
                            </button><br><br>
                            <a href="?confirmar=<?php echo urlencode($row['token']); ?>" class="btn btn-confirm"
                               onclick="return confirm('¿Confirmar la solicitud de <?php echo htmlspecialchars($row['nombre_escuela'], ENT_QUOTES); ?>?')">
                                <i class="fas fa-check"></i> CONFIRMAR
                            </a>
                            <a href="?rechazar=<?php echo urlencode($row['token']); ?>" class="btn btn-reject"
                               onclick="return confirm('¿Rechazar esta solicitud?')">
                                <i class="fas fa-times"></i>
                            </a>
                        </td>
                    </tr>
                    <!-- Fila de detalle expandible -->
                    <tr class="fila-detalle" id="d<?php echo $i; ?>">
                        <td colspan="6">
                            <div class="detalle-grid">
                                <div class="detalle-item">
                                    <label>Curso / Materia</label>
                                    <span><?php echo htmlspecialchars($row['curso']); ?></span>
                                </div>
                                <div class="detalle-item">
                                    <label>Ciclo escolar</label>
                                    <span><?php echo htmlspecialchars($row['ciclo_escolar']); ?></span>
                                </div>
                                <div class="detalle-item">
                                    <label>Fecha de solicitud</label>
                                    <span><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></span>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ── CONFIRMADAS ── -->
    <div class="card">
        <h2>
            <i class="fas fa-calendar-check"></i> Reservaciones confirmadas
            <span class="conteo"><?php echo $confirmadas->num_rows; ?></span>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>Escuela / CCT</th>
                    <th>Profesor</th>
                    <th>Laboratorio</th>
                    <th>Fecha y hora</th>
                    <th>Curso</th>
                    <th>Token</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($confirmadas->num_rows === 0): ?>
                    <tr><td colspan="6" class="empty-msg">Sin reservaciones confirmadas</td></tr>
                <?php else: ?>
                    <?php while ($row = $confirmadas->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <b><?php echo htmlspecialchars($row['nombre_escuela']); ?></b><br>
                            <span class="badge-cct"><?php echo htmlspecialchars($row['cct']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($row['nombre_profesor']); ?></td>
                        <td><span class="badge-lab"><?php echo htmlspecialchars($row['laboratorio']); ?></span></td>
                        <td>
                            <div><?php echo date('d/m/Y', strtotime($row['fecha'])); ?></div>
                            <div class="hora-rango">
                                <?php echo substr($row['hora_de'], 0, 5); ?>
                                <i class="fas fa-arrow-right"></i>
                                <?php echo substr($row['hora_hasta'], 0, 5); ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($row['curso']); ?></td>
                        <td><span class="badge-token"><?php echo htmlspecialchars($row['token']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ── HISTORIAL RECHAZADAS ── -->
    <div class="card">
        <h2>
            <i class="fas fa-times-circle"></i> Solicitudes rechazadas
            <span class="conteo">últimas 10</span>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>Escuela</th>
                    <th>CCT</th>
                    <th>Laboratorio</th>
                    <th>Fecha solicitada</th>
                    <th>Token</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($historial->num_rows === 0): ?>
                    <tr><td colspan="5" class="empty-msg">Sin solicitudes rechazadas</td></tr>
                <?php else: ?>
                    <?php while ($row = $historial->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['nombre_escuela']); ?></td>
                        <td><span class="badge-cct"><?php echo htmlspecialchars($row['cct']); ?></span></td>
                        <td><span class="badge-lab"><?php echo htmlspecialchars($row['laboratorio']); ?></span></td>
                        <td><?php echo date('d/m/Y', strtotime($row['fecha'])); ?></td>
                        <td><span class="badge-token"><?php echo htmlspecialchars($row['token']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script>
    function toggleDetalle(id) {
        const fila = document.getElementById(id);
        fila.style.display = fila.style.display === 'table-row' ? 'none' : 'table-row';
    }
</script>
</body>
</html>