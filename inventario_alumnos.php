<?php
session_start();
require "conexion.php";
$query = "SELECT * FROM material";
$resultado = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario Detallado - CREN Lab</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --azul-cren: #002D54; --sidebar-w: 250px; }
        body { margin: 0; display: flex; font-family: 'Segoe UI', sans-serif; background: #f8f9fa; }

        /* Barra Lateral */
        .sidebar { width: var(--sidebar-w); background: var(--azul-cren); height: 100vh; position: fixed; color: white; }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar a { display: block; color: #cbd5e0; padding: 15px 25px; text-decoration: none; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; border-left: 5px solid white; }

        /* Contenido */
        .main-content { margin-left: var(--sidebar-w); padding: 40px; width: 100%; }
        .grid-material { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        
        .item-card { background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .item-card img { width: 100%; height: 150px; object-fit: cover; background: #eee; }
        .item-body { padding: 15px; }
        .item-body h4 { margin: 0; color: var(--azul-cren); }
        .status { font-size: 12px; font-weight: bold; color: #27ae60; margin-bottom: 10px; display: block; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header"><h3>CREN LAB</h3></div>
    <a href="main_alumnos.php"><i class="fas fa-arrow-left"></i> Regresar al Main</a>
    <a href="inventario_alumnos.php" class="active"><i class="fas fa-boxes"></i> Inventario Completo</a>
    <a href="diseno1noadm.php"><i class="fas fa-shopping-cart"></i> Solicitar Préstamo</a>
    <a href="solicitud_instalaciones.php"><i class="fas fa-building"></i> Instalaciones</a>
</div>

<div class="main-content">
    <h2 style="color: var(--azul-cren);">Catálogo Detallado de Materiales</h2>
    <p>Consulta especificaciones y disponibilidad para tus prácticas.</p>
    <hr>

    <div class="grid-material">
        <?php while($m = $resultado->fetch_assoc()): ?>
        <div class="item-card">
            <img src="img/materiales/<?php echo $m['foto'] ?? 'default.jpg'; ?>" alt="Material">
            <div class="item-body">
                <span class="status">DISPONIBLE: <?php echo $m['cantidad']; ?></span>
                <h4><?php echo $m['nombre']; ?></h4>
                <p style="font-size: 13px; color: #666;">
                    <?php echo $m['descripcion'] ?? 'Sin descripción adicional.'; ?>
                </p>
                <small style="color: #999;">ID: #<?php echo $m['idMaterial']; ?></small>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

</body>
</html>