<?php
require './../conn.php';
session_start();

// Seguridad: Solo un admin activo puede aprobar
if (!isset($_SESSION['loggedin']) || $_SESSION['rol'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if (isset($_POST['id']) && isset($_POST['accion'])) {
    $id = intval($_POST['id']);
    $accion = $_POST['accion']; // 'aprobar' o 'rechazar'
    
    if ($accion === 'aprobar') {
        $rol = $_POST['rol'] ?? 'user';
        if (!in_array($rol, ['user', 'admin'])) $rol = 'user';

        $stmt = $conn->prepare("UPDATE users SET Estado = 'activo', Rol = ? WHERE Id = ?");
        $stmt->bind_param("si", $rol, $id);
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE Id = ? AND Estado = 'pendiente'");
        $stmt->bind_param("i", $id);
    }
    
    // NOTA: Se eliminó la línea repetida de bind_param que causaba el error
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
    $stmt->close();
}
$conn->close();