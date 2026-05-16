<?php
#$host = "sql111.infinityfree.com";#
$host = "localhost";#

#$user = "if0_41764360";
$user = "root";
#$pass = "IFLFCPower15";
$pass = "";
#$db   = "if0_41764360_cren_laboratorio2"; 
$db   = "cren_laboratorio2";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>