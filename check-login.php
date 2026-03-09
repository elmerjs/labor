<?php
session_start();
require 'conn.php'; // Asegura que $dbhost, $dbuser, $dbpass, $dbname estén definidos

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    header('Location: index.html?error=' . urlencode('Correo y contraseña son obligatorios'));
    exit;
}

// Conexión segura con MySQLi
$conn = new mysqli($dbhost, $dbuser, $dbpass, $dbname);
if ($conn->connect_error) {
    error_log("Error de conexión: " . $conn->connect_error);
    header('Location: index.html?error=' . urlencode('Error interno del servidor. Intente más tarde.'));
    exit;
}

// Prepared statement para evitar inyección SQL
$stmt = $conn->prepare("SELECT Email, Password, Name, DocUsuario FROM users WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (password_verify($password, $row['Password'])) {
        // Credenciales correctas: crear sesión
        $_SESSION['loggedin'] = true;
        $_SESSION['name'] = $row['Name'];
        $_SESSION['docusuario'] = $row['DocUsuario'];
        $_SESSION['start'] = time();
        $_SESSION['expire'] = $_SESSION['start'] + 3600; // 1 hora de sesión

        // Redirigir al dashboard principal (lista de resoluciones)
        header('Location: dt_ss/index.php');
        exit;
    }
}

// Si llegamos aquí, las credenciales son incorrectas
header('Location: index.html?error=' . urlencode('Correo o contraseña incorrectos'));
$stmt->close();
$conn->close();
exit;
?>