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

// 1. CONEXIÓN

require "conexion.php"; 



$mensaje = "";

$tipo_alerta = "";



// --- LÓGICA DE ALTAS (REQUISITO A) ---

if (isset($_POST['alta'])) {

    $id = $_POST['id_material'];

    $nombre = $_POST['nombre'];

    $check = $conn->query("SELECT idMaterial FROM material WHERE idMaterial = '$id'");

    

    if ($check && $check->num_rows > 0) {

        $mensaje = "Error: La clave '$id' ya existe.";

        $tipo_alerta = "error";

    } else {

        $sql_insert = "INSERT INTO material (idMaterial, nombre, estado) VALUES ('$id', '$nombre', 'disponible')";

        if ($conn->query($sql_insert)) {

            $mensaje = "Material registrado con éxito.";

            $tipo_alerta = "success";

        }

    }

}



// --- LÓGICA DE MODIFICACIONES (REQUISITO C) ---

if (isset($_POST['confirmar_mod'])) {

    $id = $_POST['id_mod'];

    $nuevo_nombre = $_POST['nombre_mod'];

    

    if (!empty($id)) {

        $sql_update = "UPDATE material SET nombre = '$nuevo_nombre' WHERE idMaterial = '$id'";

        if ($conn->query($sql_update)) {

            $mensaje = "Registro actualizado correctamente.";

            $tipo_alerta = "success";

        }

    }

}



// --- LÓGICA DE BAJAS (REQUISITO D) ---

if (isset($_GET['eliminar'])) {

    $id_borrar = $_GET['eliminar'];

    $conn->query("DELETE FROM material WHERE idMaterial = '$id_borrar'");

    $mensaje = "Registro eliminado correctamente.";

    $tipo_alerta = "info";

}



// --- LÓGICA DE CONSULTA (REQUISITO B) ---

$busqueda_especifica = null;

if (isset($_GET['buscar']) && !empty($_GET['termino'])) {

    $t = $_GET['termino'];

    $busqueda_especifica = $conn->query("SELECT * FROM material WHERE idMaterial = '$t' OR nombre LIKE '%$t%'");

}



// --- CONSULTA PARA LA LISTA GENERAL ---

$lista_materiales = $conn->query("SELECT * FROM material ORDER BY idMaterial DESC");

?>



<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Inventario CREN - Sistema de Gestión</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>

        body { background-color: #f5f5f7; margin: 0; padding-top: 100px; font-family: -apple-system, sans-serif; }

        header {

            height: 80px; background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(20px);

            border-bottom: 1px solid #d2d2d7; position: fixed; top: 0; width: 100%; z-index: 999;

            display: flex; align-items: center;

        }

        .nav-container { width: 100%; max-width: 1100px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; padding: 0 40px; }

        .nav-links { display: flex; gap: 40px; list-style: none; align-items: center; margin:0; padding:0; }

        .nav-links a { text-decoration: none; color: #1d1d1f; font-weight: 500; }

        .btn-logout { color: #1e3a8a !important; font-weight: 600 !important; padding: 8px 20px; border: 2px solid #1e3a8a; border-radius: 12px; transition: 0.3s; }

        .btn-logout:hover { background: #1e3a8a; color: white !important; }



        .main-wrapper { max-width: 1100px; margin: 0 auto; padding: 0 40px; }

        .card-form { background: white; padding: 30px; border-radius: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 30px; border: 1px solid #e5e7eb; }

        .grid-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }

        

        input { width: 100%; padding: 12px; margin: 10px 0 15px; border: 1px solid #d2d2d7; border-radius: 10px; background: #f5f5f7; box-sizing: border-box; outline: none; }

        .readonly-field { background: #e5e5e7; cursor: not-allowed; color: #86868b; }

        

        .btn-primario { padding: 14px 25px; border: none; border-radius: 12px; background: #1e3a8a; color: white; font-weight: 600; cursor: pointer; transition: 0.3s; }

        .btn-primario:hover { background: #152a63; transform: translateY(-1px); }



        table { width: 100%; border-collapse: collapse; margin-top: 10px; }

        th { text-align: left; padding: 12px; color: #86868b; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid #eee; }

        td { padding: 12px; border-bottom: 1px solid #f5f5f7; font-size: 14px; }



        .alert-box { padding: 15px; border-radius: 12px; margin-bottom: 20px; text-align: center; font-weight: 600; }

        .error { background: #ffeded; color: #e53935; }

        .success { background: #eafaf1; color: #2ecc71; }

        .info { background: #e8f4fd; color: #3498db; }

        .status-pill { padding: 4px 10px; border-radius: 20px; font-size: 11px; background: #eafaf1; color: #2ecc71; font-weight: 700; }

    </style>

</head>

<body>



<header>

    <div class="nav-container">

        <div class="logo"><img src="logo-cren.png" alt="Logo" style="height:40px;"></div>

        <ul class="nav-links">

            <li><a href="diseno1adm.php">Inicio</a></li>

            <li><a href="prestamos.php">Préstamos</a></li>

            <!--<a href="reportes.php" class="menu-item">Reportes</a> -->

            <li><a href="usuarios.php">Usuarios</a></li>

        </ul>

    </div>

</header>



<div class="main-wrapper">

    

    <?php if($mensaje): ?>

        <div class="alert-box <?php echo $tipo_alerta; ?>"><?php echo $mensaje; ?></div>

    <?php endif; ?>



    <div class="card-form">

        <h3><i class="fas fa-search"></i> Consultar Material</h3>

        <form method="GET" autocomplete="off" style="display:flex; gap:10px;">

            <input type="text" id="buscador" name="termino" placeholder="Escribe el nombre o ID para buscar..." list="sugerencias" required>

            <datalist id="sugerencias"></datalist>

            <button type="submit" name="buscar" class="btn-primario" style="margin-top:10px; height:45px;">Buscar</button>

        </form>



        <?php if(isset($_GET['buscar'])): ?>

            <div style="margin-top:20px; border-top:1px solid #eee; padding-top:10px;">

                <?php if($busqueda_especifica && $busqueda_especifica->num_rows > 0): ?>

                    <table>

                        <thead><tr><th>ID</th><th>Nombre</th><th>Estado</th><th>Acciones</th></tr></thead>

                        <tbody>

                            <?php while($b = $busqueda_especifica->fetch_assoc()): ?>

                            <tr>

                                <td><strong><?php echo $b['idMaterial']; ?></strong></td>

                                <td><?php echo $b['nombre']; ?></td>

                                <td><span class="status-pill"><?php echo $b['estado']; ?></span></td>

                                <td>

                                    <button onclick="cargarDatos('<?php echo $b['idMaterial']; ?>', '<?php echo $b['nombre']; ?>')" style="border:none; background:none; color:#1e3a8a; cursor:pointer;"><i class="fas fa-edit"></i></button>

                                </td>

                            </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                <?php else: ?>

                    <p style="color:#e53935; font-weight:bold;"><i class="fas fa-exclamation-triangle"></i> El material no existe en la base de datos.</p>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>



    <div class="grid-layout">

        <div class="card-form">

            <h3><i class="fas fa-plus-circle"></i> Alta de Material</h3>

            <form method="POST">

                <label>ID Material:</label>

                <input type="text" name="id_material" required placeholder="Ej: MAT-01">

                <label>Nombre:</label>

                <input type="text" name="nombre" required placeholder="Nombre del material">

                <button type="submit" name="alta" class="btn-primario" style="width:100%;">Registrar Nuevo</button>

            </form>

        </div>



        <div class="card-form" id="mod-seccion">

            <h3><i class="fas fa-edit"></i> Modificar</h3>

            <form method="POST">

                <label>ID (Campo Llave - Protegido):</label>

                <input type="text" name="id_mod" id="id_mod" readonly class="readonly-field" placeholder="Selecciona de la lista">

                <label>Nombre a actualizar:</label>

                <input type="text" name="nombre_mod" id="nombre_mod" required placeholder="Nuevo nombre">

                <button type="submit" name="confirmar_mod" class="btn-primario" style="width:100%;">Actualizar Datos</button>

            </form>

        </div>

    </div>



    <div class="card-form">

        <h3><i class="fas fa-inventory"></i> Inventario General</h3>

        <table>

            <thead><tr><th>ID</th><th>Nombre</th><th>Estado</th><th>Acciones</th></tr></thead>

            <tbody>

                <?php while($row = $lista_materiales->fetch_assoc()): ?>

                <tr>

                    <td><code><?php echo $row['idMaterial']; ?></code></td>

                    <td><?php echo $row['nombre']; ?></td>

                    <td><span class="status-pill"><?php echo $row['estado']; ?></span></td>

                    <td>

                        <button onclick="cargarDatos('<?php echo $row['idMaterial']; ?>', '<?php echo $row['nombre']; ?>')" style="border:none; background:none; color:#1e3a8a; cursor:pointer; margin-right:15px;"><i class="fas fa-edit"></i></button>

                        <a href="?eliminar=<?php echo $row['idMaterial']; ?>" style="color:#e53935;" onclick="return confirm('¿Seguro que deseas eliminar este registro?');"><i class="fas fa-trash"></i></a>

                    </td>

                </tr>

                <?php endwhile; ?>

            </tbody>

        </table>

    </div>

</div>



<script>

// Carga datos al formulario de modificación

function cargarDatos(id, nombre) {

    document.getElementById('id_mod').value = id;

    document.getElementById('nombre_mod').value = nombre;

    window.scrollTo({ top: document.getElementById('mod-seccion').offsetTop - 120, behavior: 'smooth' });

}



// Sugerencias asíncronas para el buscador

document.getElementById('buscador').addEventListener('input', function() {

    let texto = this.value;

    if (texto.length >= 2) {

        fetch('obtener_sugerencias.php?query=' + texto)

            .then(res => res.json())

            .then(data => {

                let dl = document.getElementById('sugerencias');

                dl.innerHTML = '';

                data.forEach(item => {

                    let opt = document.createElement('option');

                    opt.value = item.nombre;

                    dl.appendChild(opt);

                });

            });

    }

});

</script>

</body>

</html>