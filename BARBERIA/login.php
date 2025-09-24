<?php
// Incluimos la conexión y iniciamos la sesión
require 'db_connection.php';
session_start();

$email = $_POST['email'];
$password = $_POST['password'];

if (empty($email) || empty($password)) {
    // Si los campos están vacíos, redirigir con error
    header("Location: index.php?error=emptyfields");
    exit();
}

// Preparamos la consulta para buscar al usuario por su email
$sql = "SELECT id, name, password FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    // Si encontramos al usuario, verificamos su contraseña
    $passwordCheck = password_verify($password, $user['password']);
    
    if ($passwordCheck == true) {
        // Contraseña correcta: iniciamos sesión
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        
        // Redirigimos al panel de control
        header("Location: dashboard.php");
        exit();
        
    } else {
        // Contraseña incorrecta
        header("Location: index.php?error=wrongpassword");
        exit();
    }
    
} else {
    // No se encontró un usuario con ese email
    header("Location: index.php?error=nouser");
    exit();
}

$stmt->close();
$conn->close();
?>