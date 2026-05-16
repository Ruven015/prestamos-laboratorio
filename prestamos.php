<?php
session_start();

// Si la variable de sesión 'rol' no existe o no es 'admin'
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    // Destruimos cualquier sesión a medias para limpiar basura
    session_destroy();
    // Redirigimos al formulario de login (ajusta el nombre si tu login es index.php)
    header("Location: index.php?error=acceso_denegado");
    exit();
}
?>
<?php
require "conexion.php"; 
$mensaje = ""; $tipo_alerta = "";

// A) ALTAS: Corregido para coincidir con los nombres del formulario
if (isset($_POST['alta'])) {
    // Recibimos usando los nombres exactos de los 'name' de tus inputs
    $id  = $_POST['id_pres']; 
    $alu = $_POST['id_alumno'];
    $mat = $_POST['id_material'];
    
    // Verificamos si el Folio ya existe
    $check = $conn->query("SELECT idPrestamo FROM prestamo WHERE idPrestamo = '$id'");
    
    if ($check && $check->num_rows > 0) {
        $mensaje = "Error: El Folio '$id' ya existe.";
        $tipo_alerta = "error";
    } else {
        // Agregamos los campos que vimos en tu imagen de la BD (Encargado, ciclo, curso, grupo)
        // Puedes cambiar '1', '2025-2026', etc., por variables si las tienes
        $sql = "INSERT INTO prestamo 
                (idPrestamo, idAlumno, idEncargado, idMaterial, fecha, cicloEscolar, curso, grupo, estado) 
                VALUES 
                ('$id', '$alu', '1', '$mat', NOW(), '2025-2026', 'General', '3A', 'activo')";
        
        if ($conn->query($sql)) { 
            $mensaje = "Préstamo registrado con éxito."; 
            $tipo_alerta = "success"; 
        } else {
            $mensaje = "Error en base de datos: " . $conn->error;
            $tipo_alerta = "error";
        }
    }
}

// C) MODIFICACIONES
if (isset($_POST['confirmar_mod'])) {
    $id = $_POST['id_mod']; $estado = $_POST['estado_mod'];
    $conn->query("UPDATE prestamo SET estado = '$estado' WHERE idPrestamo = '$id'");
    $mensaje = "Estado del préstamo actualizado."; $tipo_alerta = "success";
}

// D) BAJAS
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    $conn->query("DELETE FROM prestamo WHERE idPrestamo = '$id'");
    $mensaje = "Registro eliminado correctamente."; $tipo_alerta = "info";
}

// B) CONSULTA
$busqueda = null;
if (isset($_GET['buscar'])) {
    $t = $_GET['termino'];
    $busqueda = $conn->query("SELECT p.*, a.nombre as alu, m.nombre as mat 
                             FROM prestamo p 
                             JOIN alumno a ON p.idAlumno = a.idAlumno 
                             JOIN material m ON p.idMaterial = m.idMaterial 
                             WHERE p.idPrestamo = '$t'");
}
$lista = $conn->query("SELECT p.*, a.nombre as alu, m.nombre as mat FROM prestamo p JOIN alumno a ON p.idAlumno = a.idAlumno JOIN material m ON p.idMaterial = m.idMaterial ORDER BY p.idPrestamo DESC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Préstamos - CREN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f5f5f7; margin: 0; padding-top: 100px; font-family: -apple-system, sans-serif; }
        header { height: 80px; background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px); border-bottom: 1px solid #d2d2d7; position: fixed; top: 0; width: 100%; z-index: 999; display: flex; align-items: center; }
        .nav-container { width: 100%; max-width: 1100px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 40px; }
        .nav-links { display: flex; gap: 40px; list-style: none; align-items: center; margin:0; padding:0; }
        .nav-links a { text-decoration: none; color: #1d1d1f; font-weight: 500; }
        .main-wrapper { max-width: 1100px; margin: 0 auto; padding: 0 40px; }
        .card-form { background: white; padding: 30px; border-radius: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 30px; border: 1px solid #e5e7eb; }
        .grid-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        input, select { width: 100%; padding: 12px; margin: 10px 0 15px; border: 1px solid #d2d2d7; border-radius: 10px; background: #f5f5f7; box-sizing: border-box; outline: none; }
        .readonly-field { background: #e5e5e7; cursor: not-allowed; color: #86868b; }
        .btn-primario { padding: 14px 25px; border: none; border-radius: 12px; background: #1e3a8a; color: white; font-weight: 600; cursor: pointer; transition: 0.3s; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; color: #86868b; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #f5f5f7; font-size: 14px; }
        .alert-box { padding: 15px; border-radius: 12px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .error { background: #ffeded; color: #e53935; } .success { background: #eafaf1; color: #2ecc71; } .info { background: #e8f4fd; color: #3498db; }
        .status-pill { padding: 4px 10px; border-radius: 20px; font-size: 11px; background: #eafaf1; color: #2ecc71; font-weight: 700; }
    </style>
</head>
<body>
<header>
    <div class="nav-container">
        <div class="logo"><img src="logo-cren.png" style="height:40px;"></div>
        <ul class="nav-links">
            <li><a href="diseno1adm.php">Inicio</a></li>
            <li><a href="inventario.php">Inventario</a></li>
           <!--<a href="reportes.php" class="menu-item">Reportes</a> -->
            <li><a href="usuarios.php">Usuarios</a></li>
        </ul>
    </div>
</header>

<div class="main-wrapper">
    <?php if($mensaje): ?> <div class="alert-box <?php echo $tipo_alerta; ?>"><?php echo $mensaje; ?></div> <?php endif; ?>

    <!-- B) CONSULTA -->
    <div class="card-form">
        <h3><i class="fas fa-search"></i> Consultar Folio</h3>
        <form method="GET" style="display:flex; gap:10px;">
            <input type="text" name="termino" placeholder="ID del préstamo..." required>
            <button type="submit" name="buscar" class="btn-primario">Buscar</button>
        </form>
        <?php if(isset($_GET['buscar'])): ?>
            <?php if($busqueda && $busqueda->num_rows > 0): $b = $busqueda->fetch_assoc(); ?>
                <div style="margin-top:15px; padding:15px; background:#f8f9fa; border-radius:15px;">
                    <p><b>Alumno:</b> <?php echo $b['alu']; ?> | <b>Material:</b> <?php echo $b['mat']; ?> | <b>Estado:</b> <?php echo $b['estado']; ?></p>
                </div>
            <?php else: ?>
                <p class="error" style="padding:10px; border-radius:10px;">El préstamo solicitado no existe.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="grid-layout">
        <!-- A) ALTAS -->
        <div class="card-form">
            <h3><i class="fas fa-plus-circle"></i> Nuevo Préstamo</h3>
            <form method="POST">
                <input type="text" name="id_pres" placeholder="ID Préstamo" required>
                <input type="text" name="id_alumno" placeholder="Matrícula Alumno" required>
                <input type="text" name="id_material" placeholder="ID Material" required>
                <button type="submit" name="alta" class="btn-primario" style="width:100%;">Registrar</button>
            </form>
        </div>

        <!-- C) MODIFICACIONES -->
        <div class="card-form" id="mod-seccion">
            <h3><i class="fas fa-edit"></i> Actualizar Estado</h3>
            <form method="POST">
                <input type="text" name="id_mod" id="id_mod" readonly class="readonly-field" placeholder="ID Seleccionado">
                <select name="estado_mod">
                    <option value="activo">Activo</option>
                    <option value="devuelto">Devuelto</option>
                </select>
                <button type="submit" name="confirmar_mod" class="btn-primario" style="width:100%;">Actualizar</button>
            </form>
        </div>
    </div>

    <!-- LISTA GENERAL / D) BAJAS -->
    <div class="card-form">
        <h3><i class="fas fa-list"></i> Préstamos Recientes</h3>
        <table>
            <thead><tr><th>Folio</th><th>Alumno</th><th>Material</th><th>Estado</th><th>Acción</th></tr></thead>
            <tbody>
                <?php while($row = $lista->fetch_assoc()): ?>
                <tr>
                    <td><code><?php echo $row['idPrestamo']; ?></code></td>
                    <td><?php echo $row['alu']; ?></td>
                    <td><?php echo $row['mat']; ?></td>
                    <td><span class="status-pill"><?php echo $row['estado']; ?></span></td>
                    <td>
                        <button onclick="cargar('<?php echo $row['idPrestamo']; ?>')" style="border:none; background:none; color:#1e3a8a; cursor:pointer;"><i class="fas fa-edit"></i></button>
                        <a href="?eliminar=<?php echo $row['idPrestamo']; ?>" style="color:#e53935; margin-left:10px;" onclick="return confirm('⚠️ ¿Eliminar permanentemente?');"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function cargar(id) {
    document.getElementById('id_mod').value = id;
    window.scrollTo({ top: document.getElementById('mod-seccion').offsetTop - 120, behavior: 'smooth' });
}
</script>
</body>
</html>