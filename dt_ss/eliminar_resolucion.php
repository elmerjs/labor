<?php
require './../conn.php';
header('Content-Type: application/json');

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

// Iniciar transacción
mysqli_begin_transaction($conn);
try {
    // Eliminar docentes asociados
    $stmt = mysqli_prepare($conn, "DELETE FROM docentes WHERE Resolucion = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    
    // Eliminar la resolución
    $stmt2 = mysqli_prepare($conn, "DELETE FROM resolucion WHERE Id_resolucion = ?");
    mysqli_stmt_bind_param($stmt2, 'i', $id);
    mysqli_stmt_execute($stmt2);
    
    mysqli_commit($conn);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>