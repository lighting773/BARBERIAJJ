<?php
// Configuración de la base de datos
$db_host = 'localhost';
$db_user = 'root'; // Usuario por defecto en Laragon
$db_pass = '';     // Contraseña por defecto en Laragon es vacía
$db_name = 'barberiajj';

// Crear la conexión
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Verificar la conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>