<?php
// Incluimos el archivo de conexión
require 'db_connection.php';

// Iniciamos la sesión para poder guardar mensajes
session_start();

$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['password'];

// --- Validación del lado del servidor (¡MUY IMPORTANTE!) ---

// 1. Validar que no haya campos vacíos
if (empty($name) || empty($email) || empty($password)) {
    // Si quieres podrías redirigir con un mensaje de error
    die("Por favor, completa todos los campos.");
}

// 2. Validar formato de email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Formato de correo electrónico no válido.");
}

// 3. Verificar si el email ya existe en la base de datos
$sql_check = "SELECT id FROM users WHERE email = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("s", $email);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    die("Este correo electrónico ya está registrado. Por favor, inicia sesión.");
}
$stmt_check->close();


// --- Si todo es válido, procedemos a insertar ---

// Encriptar la contraseña para máxima seguridad
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Preparar la consulta SQL para evitar inyecciones SQL
$sql_insert = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
$stmt_insert = $conn->prepare($sql_insert);

// Vincular los parámetros
$stmt_insert->bind_param("sss", $name, $email, $hashed_password);

// Ejecutar la consulta
if ($stmt_insert->execute()) {
    // Registro exitoso. Ahora iniciamos sesión para el usuario automáticamente.
    $_SESSION['user_id'] = $stmt_insert->insert_id; // Obtenemos el ID del usuario recién creado
    $_SESSION['user_name'] = $name;

    // Redirigimos al panel de control o a la página de citas
    header("Location: dashboard.php");
    exit();

} else {
    // Si hubo un error
    echo "Error: " . $stmt_insert->error;
}

// Cerrar la sentencia y la conexión
$stmt_insert->close();
$conn->close();
?>