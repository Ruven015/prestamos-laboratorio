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

session_start();

require "conexion.php";



if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== "admin") {

    header("Location: index.php");

    exit();

}



// ===== FUNCION TIEMPO =====

function tiempo($fecha) {

    $diff = time() - strtotime($fecha);



    if ($diff < 3600) {

        $m = floor($diff / 60);

        return ($m <= 1) ? "Hace 1 min" : "Hace $m min";

    }



    if ($diff < 86400) {

        $h = floor($diff / 3600);

        return ($h == 1) ? "Hace 1 hora" : "Hace $h horas";

    }



    $d = floor($diff / 86400);

    return ($d == 1) ? "Hace 1 día" : "Hace $d días";

}



// ===== KPIs =====

$materiales = $conn->query("SELECT COUNT(*) total FROM material")->fetch_assoc()['total'];

$activos = $conn->query("SELECT COUNT(*) total FROM prestamo WHERE estado='activo'")->fetch_assoc()['total'];

$danados = $conn->query("SELECT COUNT(*) total FROM material WHERE estado='danado'")->fetch_assoc()['total'];

$pendientes = $activos;



// ===== ACTIVIDAD =====

$actividad = $conn->query("

SELECT m.nombre, p.estado, p.fecha

FROM prestamo p

JOIN material m ON p.idMaterial = m.idMaterial

ORDER BY p.fecha DESC

LIMIT 5

");



// ===== ALERTAS =====

$noDevueltos = $activos;

$porVencer = $conn->query("

SELECT COUNT(*) total FROM prestamo 

WHERE estado='activo' 

AND fecha_devolucion <= DATE_ADD(NOW(), INTERVAL 2 DAY)

")->fetch_assoc()['total'];



?>



<!DOCTYPE html>

<html lang="es">

<head>

<meta charset="UTF-8">

<title>Sistema de Laboratorio - CREN</title>

<link rel="stylesheet" href="stylesadm.css">

<style>

    /* Variables de color para no tocar el CSS original pero asegurar el tono */

    :root {

        --rojo-cren: #8B0000;

        --verde-lab: #2E5A27;

        --gris-descanso: #F4F7F6;

    }

    body { background-color: var(--gris-descanso); }

    /* MENÚ ESTILO GLOBOS GRANDES */

    .navbar {

        height: 90px;

        background: var(--blanco);

        border-bottom: 4px solid var(--verde-lab);

        position: fixed;

        top: 0; width: 100%;

        z-index: 1000;

        display: flex;

        align-items: center;

        box-shadow: 0 4px 10px rgba(0,0,0,0.05);

    }



    .nav-container {

        width: 95%; margin: 0 auto;

        display: flex; justify-content: space-between; align-items: center;

    }



    .menu { 

        display: flex; 

        gap: 15px; 

    }



    .menu-item {

        text-decoration: none;

        color: var(--verde-lab);

        font-weight: 700;
        font-size: 20px;
        padding: 12px 28px;

        border-radius: 50px; /* Forma de globo */

        background: var(--gris-descanso);

        transition: all 0.3s ease;

        border: 1px solid rgba(0,0,0,0.05);

    }



    .menu-item:hover {

        background: var(--verde-lab);

        color: var(--blanco);

        transform: translateY(-2px);

        box-shadow: 0 5px 15px rgba(46, 90, 39, 0.2);

    }

    .stat-card { border-top: 5px solid var(--verde-lab) !important; }

    .stat-card.alert { border-top: 5px solid var(--rojo-cren) !important; }

    .stat-card p { color: var(--verde-lab); }

    .hero h1 { color: var(--rojo-cren); }

    .panel h2 { color: var(--verde-lab); border-bottom: 2px solid var(--verde-lab); }

    .logout-btn { background: var(--rojo-cren) !important; border: none; color: white; }

    .alert-item { background: #FFF5F5; color: var(--rojo-cren); border-left: 4px solid var(--rojo-cren); }

</style>

</head>

<body>

    

<div id="welcome-card" style="

    position:fixed;

    top:80px;

    left:50%;

    transform:translateX(-50%);

    background:white;

    padding:15px 25px;

    border-radius:15px;

    box-shadow:0 10px 30px rgba(0,0,0,0.1);

    z-index:9999;

    display:none;

">

    Bienvenido al Laboratorio, <?= $_SESSION['usuario']; ?> 👋

</div>



<header class="navbar">

    <div class="nav-container">

        <div class="logo">

            <img src="logo-cren.png" alt="CREN">

        </div>



        <div class="menu">

            <a href="index.php" class="menu-item">Inicio</a>

            <a href="prestamos.php" class="menu-item">Préstamos</a>

            <a href="inventario.php" class="menu-item">Inventario</a>
			<a href="prestamos_gestion.php" class="menu-item">Prestamos Gestion</a>
            <!--<a href="reportes.php" class="menu-item">Reportes</a> -->

            <a href="usuarios.php" class="menu-item">Usuarios</a>
			 <a href="usuarios_gestion.php" class="menu-item">Usuarios Gestion</a>
            <a href="instalaciones_gestion.php" class="menu-item">Instalaciones Gestion</a>
        </div>



        <form action="logout.php" method="POST" style="position:absolute; top:18px; right:20px;">
    <button type="submit" class="logout-btn" style="
        background: var(--rojo-cren) !important;
        border: none;
        color: white;
        padding: 12px 24px;
        border-radius: 50px;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 12px rgba(139,0,0,0.3);
        transition: all 0.3s ease;
    " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 18px rgba(139,0,0,0.4)'"
       onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 12px rgba(139,0,0,0.3)'">
        Cerrar sesión
    </button>
</form>

        </form>

    </div>

</header>



<div class="overlay"></div>



<main class="container">



<section class="hero" style="padding-top: 60px;">
    <h1>Panel de Control de Laboratorio</h1>
    <p>Gestión técnica de materiales y equipos en tiempo real</p>
</section>



<!-- CARDS -->

<section class="stats">

    <div class="stat-card">

        <h3>Equipos Totales</h3>

        <p><?= $materiales ?> disponibles</p>

    </div>



    <div class="stat-card">

        <h3>Préstamos activos</h3>

        <p><?= $activos ?> en curso</p>

    </div>



    <div class="stat-card">

        <h3>Por Devolver</h3>

        <p><?= $pendientes ?> pendientes</p>

    </div>



    <div class="stat-card alert">

        <h3>Incidencias</h3>

        <p><?= $danados ?> equipos dañados</p>

    </div>

</section>



<!-- DASHBOARD -->

<section class="dashboard">



<div class="panel">

    <h2>Actividad del Laboratorio</h2>



    <?php while($row = $actividad->fetch_assoc()): ?>

        <div class="item">

            <p><strong><?= $row['nombre'] ?></strong> → <?= $row['estado'] ?></p>

            <span><?= tiempo($row['fecha']) ?></span>

        </div>

    <?php endwhile; ?>

</div>



<div class="panel">

    <h2>Alertas de Inventario</h2>



    <div class="alert-item" style="padding:10px; margin-bottom:10px; border-radius:8px;">

        ⚠️ <?= $noDevueltos ?> equipos fuera de plazo

    </div>



    <div class="alert-item" style="padding:10px; margin-bottom:10px; border-radius:8px;">

        ⚠️ <?= $danados ?> materiales requieren revisión

    </div>



    <div class="alert-item" style="padding:10px; margin-bottom:10px; border-radius:8px;">

        ⚠️ <?= $porVencer ?> préstamos por vencer

    </div>

</div>



</section>



<!-- GRAFICA -->

<section class="panel" style="margin:20px;">

    <h2>Resumen Estadístico del Laboratorio</h2>

    <canvas id="grafica" height="100"></canvas>

</section>



</main>



<footer class="footer">

    <div class="footer-container">

        <div>

            <h4>Laboratorio CREN</h4>

            <p>Centro Regional de Educación Normal</p>

            <p>Iguala de la Independencia</p>

        </div>

        <div>

            <h4>Enlaces</h4>

            <p>Moodle</p>

            <p>Plataforma ISO</p>

        </div>

        <div>

            <h4>Contacto</h4>

            <p>📞 488 887 0233</p>

            <p>✉️ laboratorio@cren.edu.mx</p>

        </div>

    </div>

    <div class="footer-bottom">

        © 2026 CREN Iguala | Gestión Integral de Laboratorio

    </div>

</footer>



<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

const ctx = document.getElementById('grafica');

new Chart(ctx, {

    type: 'bar',

    data: {

        labels: ['En Laboratorio', 'En Préstamo', 'Dañados'],

        datasets: [{

            label: 'Estado de Equipos',

            data: [<?= $materiales ?>, <?= $activos ?>, <?= $danados ?>],

            backgroundColor: ['#2E5A27', '#93C572', '#8B0000']

        }]

    }

});

</script>



<script>

window.onload = function () {

    var card = document.getElementById("welcome-card");

    if (card) {

        card.style.display = "block";

        setTimeout(function () { card.style.display = "none"; }, 3000);

    }

};

</script>

</body>

</html>