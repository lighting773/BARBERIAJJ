<?php
session_start();
require 'db_connection.php';

// Seguridad: verificar que el usuario haya iniciado sesión
if (!isset($_SESSION['user_id'])) {
    die("Acceso denegado.");
}

// Recoger datos del formulario
$user_id = $_SESSION['user_id'];
$service_id = $_POST['service_id'];
$date = $_POST['date'];
$time = $_POST['time'];

// Combinar fecha y hora en un solo formato DATETIME para MySQL
$appointment_time = $date . ' ' . $time;

// --- Verificación de Horario (Evitar citas duplicadas en la misma hora) ---
$check_sql = "SELECT id FROM appointments WHERE appointment_time = ?";
$stmt_check = $conn->prepare($check_sql);
$stmt_check->bind_param("s", $appointment_time);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    // Si ya existe una cita a esa hora, redirigir con un mensaje de error
    header("Location: dashboard.php?error=timeslot_taken");
    exit();
}
$stmt_check->close();


// --- Si el horario está libre, insertar la nueva cita ---
$insert_sql = "INSERT INTO appointments (user_id, service_id, appointment_time) VALUES (?, ?, ?)";
$stmt_insert = $conn->prepare($insert_sql);
$stmt_insert->bind_param("iis", $user_id, $service_id, $appointment_time);

if ($stmt_insert->execute()) {
    // Éxito: redirigir al dashboard con un mensaje de éxito
    header("Location: dashboard.php?success=booked");
    exit();
} else {
    // Error: redirigir con un mensaje de error genérico
    header("Location: dashboard.php?error=db_error");
    exit();
}

$stmt_insert->close();
$conn->close();
?>