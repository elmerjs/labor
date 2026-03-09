<?php
// save_tercero.php
require '../conn.php';

header('Content-Type: application/json');

// Activar visualización de errores para depurar (quitar en producción)
error_reporting(E_ALL);
ini_set('display_errors', 1);

$cedula = $_POST['cedula'] ?? '';
$nombre = trim($_POST['nombre'] ?? '');
$email  = trim($_POST['email'] ?? '');
// Depuración: verificar existencia de la cédula en tercero
$check = $conn->query("SELECT documento_tercero FROM tercero WHERE documento_tercero = '$cedula'");
if ($check->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => "La cédula $cedula no existe en la tabla tercero"]);
    exit;
}
if (empty($cedula) || empty($nombre)) {
    echo json_encode(['success' => false, 'message' => 'Cédula y nombre son obligatorios']);
    exit;
}

// Actualizar la tabla tercero con los nombres de columna correctos
$stmt = $conn->prepare("UPDATE tercero SET nombre_completo = ?, email = ? WHERE documento_tercero = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Error en prepare: ' . $conn->error]);
    exit;
}

$stmt->bind_param("sss", $nombre, $email, $cedula);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'affected' => $stmt->affected_rows]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No se actualizó ninguna fila. La cédula existe pero no hubo cambios?']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Error al ejecutar: ' . $stmt->error]);
}
$stmt->close();
?>