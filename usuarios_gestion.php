<?php
session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.php"); exit();
}

require "conexion.php";

$mensaje = "";
$tipo_mensaje = "";

// 1. Aprobar alumno
if (isset($_GET['aprobar'])) {
    $id = (int)$_GET['aprobar'];
    if ($conn->query("UPDATE Alumnos SET estado = 'activo' WHERE matricula = $id")) {
        $mensaje = "Alumno aprobado correctamente.";
        $tipo_mensaje = "exito";
    }
}

// 2. Rechazar alumno
if (isset($_GET['rechazar'])) {
    $id = (int)$_GET['rechazar'];
    if ($conn->query("UPDATE Alumnos SET estado = 'rechazado' WHERE matricula = $id")) {
        $mensaje = "Solicitud rechazada.";
        $tipo_mensaje = "info";
    }
}

// 3. Eliminar alumno
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if ($conn->query("DELETE FROM Alumnos WHERE matricula = $id")) {
        $mensaje = "Usuario eliminado.";
        $tipo_mensaje = "info";
    }
}

// 4. Editar alumno
if (isset($_POST['editar_usuario'])) {
    $mat  = (int)$_POST['ed_matricula'];
    $nom  = $conn->real_escape_string($_POST['ed_nombre']);
    $grup = $conn->real_escape_string($_POST['ed_grupo']);
    if ($conn->query("UPDATE Alumnos SET nombre = '$nom', grupo = '$grup' WHERE matricula = $mat")) {
        $mensaje = "Datos actualizados correctamente.";
        $tipo_mensaje = "exito";
    }
}

// --- CONSULTAS ---
$pendientes = $conn->query("SELECT matricula, nombre, grupo FROM Alumnos WHERE estado = 'pendiente' ORDER BY nombre");
$activos    = $conn->query("SELECT matricula, nombre, grupo FROM Alumnos WHERE estado = 'activo'    ORDER BY nombre");
$rechazados = $conn->query("SELECT matricula, nombre, grupo FROM Alumnos WHERE estado = 'rechazado' ORDER BY nombre");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios - CREN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: sans-serif; background: #f4f7f6; padding: 30px; color: #333; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 30px; }
        h2 { border-bottom: 2px solid #2E5A27; padding-bottom: 10px; color: #2E5A27; font-size: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #eee; padding: 12px; text-align: left; font-size: 14px; }
        td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }

        .btn { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 12px; display: inline-block; cursor: pointer; border: none; }
        .btn-confirm { background: #2ecc71; color: white; }
        .btn-reject  { background: #e74c3c; color: white; margin-left: 5px; }
        .btn-edit    { background: #f39c12; color: white; }
        .btn-delete  { background: #c0392b; color: white; margin-left: 5px; }
        .btn-aprobar { background: #2E5A27; color: white; }

        .badge-mat { background: #e8f5e9; color: #2E5A27; padding: 3px 8px; border-radius: 4px; font-family: monospace; font-weight: bold; }
        .badge-grupo { background: #e3f2fd; color: #185FA5; padding: 3px 8px; border-radius: 4px; font-size: 12px; }
        .empty-msg { color: #aaa; text-align: center; padding: 20px; font-size: 14px; }

        .alert-exito { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
        .alert-info  { background: #E6F1FB; color: #185FA5; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #B5D4F4; }

        /* Modal de edición */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 10% auto; padding: 30px; border-radius: 12px; width: 400px; }
        .modal-title { font-size: 18px; font-weight: bold; color: #2E5A27; margin-bottom: 20px; }
        .input-admin { width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        .btn-guardar { width: 100%; background: #2E5A27; color: white; padding: 12px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        .btn-cancelar { width: 100%; background: none; border: none; color: #999; cursor: pointer; margin-top: 8px; font-size: 13px; }

        .conteo { font-size: 13px; color: #888; font-weight: normal; margin-left: 8px; }
    </style>
</head>
<body>

<div class="container">

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <h1 style="color:#2E5A27; margin:0;"><i class="fas fa-users"></i> Gestión de Usuarios</h1>
        <a href="admin_prestamos.php" style="text-decoration:none; color:#666; font-size:14px;"><i class="fas fa-arrow-left"></i> Volver a Préstamos</a>
    </div>

    <?php if ($mensaje): ?>
        <div class="alert-<?php echo $tipo_mensaje; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <!-- PENDIENTES -->
    <div class="card">
        <h2>
            <i class="fas fa-clock"></i> Solicitudes Pendientes
            <span class="conteo"><?php echo $pendientes->num_rows; ?> en espera</span>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>Matrícula</th>
                    <th>Nombre</th>
                    <th>Grupo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pendientes->num_rows === 0): ?>
                    <tr><td colspan="4" class="empty-msg"><i class="fas fa-check-circle"></i> Sin solicitudes pendientes</td></tr>
                <?php else: ?>
                    <?php while ($row = $pendientes->fetch_assoc()): ?>
                    <tr>
                        <td><span class="badge-mat"><?php echo htmlspecialchars($row['matricula']); ?></span></td>
                        <td><b><?php echo htmlspecialchars($row['nombre']); ?></b></td>
                        <td><span class="badge-grupo"><?php echo htmlspecialchars($row['grupo'] ?: '—'); ?></span></td>
                        <td>
                            <a href="?aprobar=<?php echo (int)$row['matricula']; ?>" class="btn btn-aprobar">
                                <i class="fas fa-check"></i> APROBAR
                            </a>
                            <a href="?rechazar=<?php echo (int)$row['matricula']; ?>" class="btn btn-reject"
                               onclick="return confirm('¿Rechazar a <?php echo htmlspecialchars($row['nombre']); ?>?')">
                                <i class="fas fa-times"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ACTIVOS -->
    <div class="card">
        <h2>
            <i class="fas fa-user-check"></i> Usuarios Activos
            <span class="conteo"><?php echo $activos->num_rows; ?> registrados</span>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>Matrícula</th>
                    <th>Nombre</th>
                    <th>Grupo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($activos->num_rows === 0): ?>
                    <tr><td colspan="4" class="empty-msg">Sin usuarios activos aún</td></tr>
                <?php else: ?>
                    <?php while ($row = $activos->fetch_assoc()): ?>
                    <tr>
                        <td><span class="badge-mat"><?php echo htmlspecialchars($row['matricula']); ?></span></td>
                        <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                        <td><span class="badge-grupo"><?php echo htmlspecialchars($row['grupo'] ?: '—'); ?></span></td>
                        <td>
                            <button class="btn btn-edit"
                                onclick="abrirEditar('<?php echo (int)$row['matricula']; ?>',
                                                     '<?php echo htmlspecialchars($row['nombre'], ENT_QUOTES); ?>',
                                                     '<?php echo htmlspecialchars($row['grupo'] ?? '', ENT_QUOTES); ?>')">
                                <i class="fas fa-pen"></i> EDITAR
                            </button>
                            <a href="?eliminar=<?php echo (int)$row['matricula']; ?>" class="btn btn-delete"
                               onclick="return confirm('¿Eliminar a <?php echo htmlspecialchars($row['nombre'], ENT_QUOTES); ?>? Esta acción no se puede deshacer.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- RECHAZADOS -->
    <div class="card">
        <h2>
            <i class="fas fa-user-times"></i> Usuarios Rechazados
            <span class="conteo"><?php echo $rechazados->num_rows; ?></span>
        </h2>
        <table>
            <thead>
                <tr>
                    <th>Matrícula</th>
                    <th>Nombre</th>
                    <th>Grupo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rechazados->num_rows === 0): ?>
                    <tr><td colspan="4" class="empty-msg">Sin usuarios rechazados</td></tr>
                <?php else: ?>
                    <?php while ($row = $rechazados->fetch_assoc()): ?>
                    <tr>
                        <td><span class="badge-mat"><?php echo htmlspecialchars($row['matricula']); ?></span></td>
                        <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                        <td><span class="badge-grupo"><?php echo htmlspecialchars($row['grupo'] ?: '—'); ?></span></td>
                        <td>
                            <a href="?aprobar=<?php echo (int)$row['matricula']; ?>" class="btn btn-aprobar">
                                <i class="fas fa-redo"></i> APROBAR
                            </a>
                            <a href="?eliminar=<?php echo (int)$row['matricula']; ?>" class="btn btn-delete"
                               onclick="return confirm('¿Eliminar permanentemente a <?php echo htmlspecialchars($row['nombre'], ENT_QUOTES); ?>?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- MODAL EDITAR -->
<div id="modalEditar" class="modal">
    <div class="modal-content">
        <div class="modal-title"><i class="fas fa-pen"></i> Editar Usuario</div>
        <form method="POST">
            <input type="hidden" name="ed_matricula" id="ed_matricula">
            <label style="font-size:13px; color:#666;">Matrícula</label>
            <input type="text" id="ed_matricula_show" class="input-admin" disabled style="background:#f5f5f5;">
            <label style="font-size:13px; color:#666;">Nombre completo</label>
            <input type="text" name="ed_nombre" id="ed_nombre" class="input-admin" required>
            <label style="font-size:13px; color:#666;">Grupo / Carrera</label>
            <input type="text" name="ed_grupo" id="ed_grupo" class="input-admin" placeholder="Ej: 3°A Biología">
            <button type="submit" name="editar_usuario" class="btn-guardar">GUARDAR CAMBIOS</button>
            <button type="button" onclick="cerrarEditar()" class="btn-cancelar">Cancelar</button>
        </form>
    </div>
</div>

<script>
    function abrirEditar(matricula, nombre, grupo) {
        document.getElementById('ed_matricula').value       = matricula;
        document.getElementById('ed_matricula_show').value  = matricula;
        document.getElementById('ed_nombre').value          = nombre;
        document.getElementById('ed_grupo').value           = grupo;
        document.getElementById('modalEditar').style.display = 'block';
    }
    function cerrarEditar() {
        document.getElementById('modalEditar').style.display = 'none';
    }
    window.onclick = function(e) {
        if (e.target === document.getElementById('modalEditar')) cerrarEditar();
    }
</script>

</body>
</html>