<?php
session_start();
// if(!isset($_SESSION['usuario'])){ header("Location: index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal de Alumnos - CREN Lab</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --azul-cren: #002D54; 
            --azul-hover: #004080;
            --gris-fondo: #f4f7f6;
        }

        body { margin: 0; font-family: 'Montserrat', sans-serif; background-color: var(--gris-fondo); }

        header {
            background: white;
            padding: 10px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 5px solid var(--azul-cren);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .hero-slider {
            width: 100%; height: 350px; background: #2c3e50;
            background-image: linear-gradient(rgba(0,45,84,0.6), rgba(0,45,84,0.6)), url('tu_imagen_cren.jpg');
            background-size: cover; background-position: center;
            display: flex; align-items: center; justify-content: center;
        }

        .hero-text {
            border: 2px solid white; color: white; padding: 20px 40px; text-align: center;
        }

        .main-container {
            max-width: 1100px; margin: -50px auto 50px;
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; padding: 0 20px;
            position: relative; z-index: 10;
        }

        .menu-card {
            background: white; padding: 40px 20px; text-align: center; border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); transition: 0.3s;
            text-decoration: none; color: #333; border-bottom: 4px solid transparent;
        }

        .menu-card:hover { transform: translateY(-10px); border-bottom: 4px solid var(--azul-cren); }
        .menu-card i { font-size: 50px; color: var(--azul-cren); margin-bottom: 20px; }

        .news-section { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
        .img-placeholder-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .img-big, .img-small { background: #ddd; border-radius: 10px; min-height: 200px; display: flex; align-items: center; justify-content: center; color: #888; }

        footer { background: var(--azul-cren); color: white; padding: 30px; text-align: center; margin-top: 50px; }
    </style>
</head>
<body>

<header>
    <div class="logos">
        <strong style="color: var(--azul-cren); font-size: 20px;">CREN LAB - IGUALA</strong>
    </div>
    <div class="user-info">
        <a href="logout.php" style="color: #e74c3c; text-decoration:none; font-weight:bold;"><i class="fas fa-sign-out-alt"></i> Salir</a>
    </div>
</header>

<div class="hero-slider">
    <div class="hero-text">
        <h1>PORTAL ESTUDIANTIL</h1>
        <p>Gestión de Recursos de Laboratorio</p>
    </div>
</div>

<div class="main-container">
    <a href="inventario_alumnos.php" class="menu-card">
        <i class="fas fa-microscope"></i>
        <h3>Inventario</h3>
        <p>Detalles técnicos y stock.</p>
    </a>

    <a href="prestamos_alumnos.php" class="menu-card">
        <i class="fas fa-shopping-basket"></i>
        <h3>Préstamos</h3>
        <p>Solicitar material (Carrito).</p>
    </a>

    <a href="prestamo_instalaciones.php" class="menu-card">
        <i class="fas fa-door-open"></i>
        <h3>Instalaciones</h3>
        <p>Reserva de áreas.</p>
    </a>
</div>

<div class="news-section">
    <h2 style="color: var(--azul-cren); border-left: 5px solid var(--azul-cren); padding-left: 15px;">Galería de Actividades</h2>
    <div class="img-placeholder-grid">
        <div class="img-big">[Imagen de Laboratorio 1]</div>
        <div class="img-small">[Imagen de Laboratorio 2]</div>
    </div>
</div>

<footer>
    <p>&copy; 2026 CREN Iguala - Proyecto CREN Lab</p>
</footer>

</body>
</html>