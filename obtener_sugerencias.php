<?php
require "conexion.php"; // Usa tu archivo de conexión real

$query = $_GET['query'] ?? '';
$sugerencias = [];

if (!empty($query)) {
    // Buscamos nombres que empiecen o contengan lo que el usuario escribió
    $sql = "SELECT nombre FROM material WHERE nombre LIKE '%$query%' LIMIT 5";
    $result = $conn->query($sql);
    
    while ($row = $result->fetch_assoc()) {
        $sugerencias[] = $row;
    }
}

// Devolvemos los datos en formato JSON para que JavaScript los entienda
header('Content-Type: application/json');
echo json_encode($sugerencias);
?>