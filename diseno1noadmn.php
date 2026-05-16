<?php
session_start();
require "conexion.php";

// Consulta con "Cosas extra" (asumiendo que tienes columnas como descripcion y cantidad en tu tabla material)
$query = "SELECT * FROM material WHERE estado_funcional = 'operativo'";
$res = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario Detallado - CREN Lab</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --azul-cren: #002D54; --sidebar-w: 250px; }
        body { margin: 0; display: flex; background: #f8f9fa; font-family: sans-serif; }

        /* Sidebar de navegación rápida */
        .sidebar { width: var(--sidebar-w); background: var(--azul-cren); height: 100vh; position: fixed; color: white; padding-top: 20px; }
        .sidebar h2 { text-align: center; font-size: 1.2rem; border-bottom: 1px solid #ffffff33; padding-bottom: 15px; }
        .sidebar a { display: block; color: #adb5bd; padding: 15px 25px; text-decoration: none; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #ffffff11; color: white; border-left: 4px solid white; }

        /* Contenido Principal */
        .main-content { margin-left: var(--sidebar-w); padding: 40px; width: 100%; }
        .header-title { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }

        /* Grid de Materiales */
        .inventory-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; }
        .item-card { background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #eee; }
        .item-img { height: 180px; background: #eee; display: flex; align-items: center; justify-content: center; color: #ccc; }
        .item-info { padding: 20px; }
        .item-info h4 { margin: 0 0 10px; color: var(--azul-cren); }
        .item-info p { font-size: 0.85rem; color: #666; line-height: 1.4; margin-bottom: 15px; }
        .stock-badge { background: #d4edda; color: #155724; padding: 4px 8px; border-radius: 5px; font-size: 11px; font-weight: bold; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>CREN Lab</h2>
    <a href="main_alumnos.php"><i class="fas fa-home"></i> Volver al Inicio</a>
    <a href="inventario_detalle.php" class="active"><i class="fas fa-boxes"></i> Inventario Completo</a>
    <a href="diseno1noadmn.php"><i class="fas fa-shopping-cart"></i> Ir a Préstamos</a>
    <a href="solicitud_instalaciones.php"><i class="fas fa-building"></i> Instalaciones</a>
</div>

<div class="main-content">
    <div class="header-title">
        <h1>Inventario de Laboratorio</h1>
        <div class="search-box">
            <input type="text" placeholder="Buscar material..." style="padding:10px; border-radius:5px; border:1px solid #ccc; width:250px;">
        </div>
    </div>

    <div class="inventory-grid">
        <?php while($m = $res->fetch_assoc()): ?>
        <div class="item-card">
            <div class="item-img">
                <i class="fas fa-microscope fa-4x"></i>
            </div>
            <div class="item-info">
                <span class="stock-badge">DISPONIBLE: <?php echo $m['cantidad']; ?></span>
                <h4><?php echo $m['nombre']; ?></h4>
                <p><?php echo $m['descripcion'] ?? 'Sin descripción técnica disponible por el momento.'; ?></p>
                <hr>
                <small style="color:#999;">Ubicación: Estante A-12</small>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

</body>
</html>