<?php
require 'conn.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['new_name']);
    $email = trim($_POST['new_email']);
    $password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    $doc = $_POST['new_doc'] ?? null;

    // Verificar si el correo ya existe
    $stmt_check = $conn->prepare("SELECT Id FROM users WHERE Email = ?");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        header("Location: index.php?error=El correo ya está registrado");
        exit;
    }

    // Insertar como 'pendiente' por defecto
    $stmt_insert = $conn->prepare("INSERT INTO users (DocUsuario, Name, Email, Password, Estado, Rol) VALUES (?, ?, ?, ?, 'pendiente', 'user')");
    $stmt_insert->bind_param("ssss", $doc, $nombre, $email, $password);

    if ($stmt_insert->execute()) {
        header("Location: index.php?success=Cuenta creada. Espere la aprobación del administrador.");
    } else {
        header("Location: index.php?error=Error al crear cuenta.");
    }
}
?>