<?php
// Siempre iniciar la sesión al principio
session_start();

// Si el usuario no ha iniciado sesión, redirigirlo a la página de inicio
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Incluir la conexión a la base de datos
require 'db_connection.php';

// Obtener el nombre del usuario de la sesión para darle la bienvenida
$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];

// --- Consultar los servicios para el menú desplegable ---
$services_result = $conn->query("SELECT * FROM services ORDER BY name");

// --- Consultar las citas existentes del usuario ---
$appointments_sql = "SELECT a.appointment_time, s.name AS service_name, a.status 
                     FROM appointments a 
                     JOIN services s ON a.service_id = s.id 
                     WHERE a.user_id = ? 
                     ORDER BY a.appointment_time DESC";
$stmt_app = $conn->prepare($appointments_sql);
$stmt_app->bind_param("i", $user_id);
$stmt_app->execute();
$appointments_result = $stmt_app->get_result();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel - JJ Barbershop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* (Usaremos estilos similares a la página de inicio para consistencia) */
        :root {
            --color-oro: #D4AF37;
            --color-fondo: #121212;
            --color-texto: #E0E0E0;
            --color-gris-oscuro: #1E1E1E;
            --fuente-titulos: 'Playfair Display', serif;
            --fuente-texto: 'Montserrat', sans-serif;
        }
        body {
            font-family: var(--fuente-texto);
            background-color: var(--color-fondo);
            color: var(--color-texto);
            margin: 0;
            padding: 0;
        }
        .dashboard-header {
            background-color: var(--color-gris-oscuro);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #333;
        }
        .dashboard-header .logo {
            font-family: var(--fuente-titulos);
            font-size: 2rem;
            color: var(--color-oro);
            text-decoration: none;
        }
        .dashboard-header a.logout-btn {
            font-weight: 600;
            color: var(--color-texto);
            border: 1px solid var(--color-texto);
            padding: 8px 15px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .dashboard-header a.logout-btn:hover {
            background: var(--color-oro);
            color: var(--color-fondo);
            border-color: var(--color-oro);
        }
        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }
        h1, h2 {
            font-family: var(--fuente-titulos);
            color: var(--color-oro);
        }
        h1 { font-size: 2.8rem; }
        h2 { font-size: 2.2rem; margin-top: 40px; }
        .booking-form, .appointments-list {
            background-color: var(--color-gris-oscuro);
            padding: 30px;
            margin-top: 20px;
            border: 1px solid #2a2a2a;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            background: #2a2a2a;
            border: 1px solid #444;
            color: var(--color-texto);
            font-size: 1rem;
            font-family: var(--fuente-texto);
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--color-oro);
        }
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: var(--color-oro);
            color: var(--color-fondo);
            border: none;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #333;
        }
        th {
            color: var(--color-oro);
        }
    </style>
</head>
<body>

    <header class="dashboard-header">
        <a href="#" class="logo">JJ</a>
        <div>
            <span style="margin-right: 20px;">Hola, <?php echo htmlspecialchars($user_name); ?></span>
            <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
        </div>
    </header>

    <div class="container">
        <h1>Agendar una Cita</h1>
        
        <?php if(isset($_GET['success'])): ?>
            <p style="color: #28a745;">¡Cita agendada con éxito!</p>
        <?php endif; ?>
        <?php if(isset($_GET['error'])): ?>
            <p style="color: #dc3545;">Error: <?php echo htmlspecialchars($_GET['error']); ?></p>
        <?php endif; ?>

        <div class="booking-form">
            <form action="book_appointment.php" method="POST">
                <div class="form-group">
                    <label for="service">Tipo de Corte o Servicio</label>
                    <select id="service" name="service_id" required>
                        <option value="">-- Selecciona un servicio --</option>
                        <?php while($service = $services_result->fetch_assoc()): ?>
                            <option value="<?php echo $service['id']; ?>">
                                <?php echo htmlspecialchars($service['name']) . " ($" . number_format($service['price'], 0) . ")"; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date">Fecha (Día, Mes, Año)</label>
                    <input type="date" id="date" name="date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="time">Hora</label>
                    <select id="time" name="time" required>
                        <option value="">-- Selecciona una hora --</option>
                        <option value="09:00:00">09:00 AM</option>
                        <option value="10:00:00">10:00 AM</option>
                        <option value="11:00:00">11:00 AM</option>
                        <option value="12:00:00">12:00 PM</option>
                        <option value="14:00:00">02:00 PM</option>
                        <option value="15:00:00">03:00 PM</option>
                        <option value="16:00:00">04:00 PM</option>
                        <option value="17:00:00">05:00 PM</option>
                        <option value="18:00:00">06:00 PM</option>
                    </select>
                </div>
                <button type="submit" class="submit-btn">Confirmar Cita</button>
            </form>
        </div>

        <h2>Mis Citas</h2>
        <div class="appointments-list">
            <?php if ($appointments_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Fecha y Hora</th>
                            <th>Servicio</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($appointment = $appointments_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date("d/m/Y, g:i A", strtotime($appointment['appointment_time'])); ?></td>
                            <td><?php echo htmlspecialchars($appointment['service_name']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($appointment['status'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aún no tienes citas agendadas.</p>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>