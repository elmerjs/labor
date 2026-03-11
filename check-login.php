<?php
session_start();
require 'conn.php'; // Asegura que $dbhost, $dbuser, $dbpass, $dbname estén definidos

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    header('Location: index.php?error=' . urlencode('Correo y contraseña son obligatorios'));
    exit;
}

$conn = new mysqli($dbhost, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
    header('Location: index.php?error=' . urlencode('Error de conexión a la base de datos'));
    exit;
}

// 1. CORRECCIÓN: Agregamos 'Estado' y 'Rol' a la consulta SQL
$stmt = $conn->prepare("SELECT Email, Password, Name, DocUsuario, Estado, Rol FROM users WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // 2. CORRECCIÓN: Verificamos la contraseña primero
    if (password_verify($password, $row['Password'])) {
        
        // 3. CORRECCIÓN: Usamos $row['Estado'] (antes tenías $user que no existía)
        if ($row['Estado'] !== 'activo') {
            header("Location: index.php?error=" . urlencode("Su cuenta está pendiente de activación por el administrador."));
            exit;
        }

        // Credenciales correctas y cuenta activa: Crear sesión
        $_SESSION['loggedin'] = true;
        $_SESSION['name'] = $row['Name'];
        $_SESSION['email'] = $row['Email'];
        $_SESSION['rol'] = $row['Rol']; // Guardamos el rol para el menú
        $_SESSION['docusuario'] = $row['DocUsuario'];
        $_SESSION['start'] = time();
        $_SESSION['expire'] = $_SESSION['start'] + 3600;

        header('Location: dt_ss/dashboard.php');
        exit;
    } else {
        header('Location: index.php?error=' . urlencode('Contraseña incorrecta'));
        exit;
    }
} else {
    header('Location: index.php?error=' . urlencode('El correo no está registrado'));
    exit;
}

$stmt->close();
$conn->close();