<?php
// Iniciar o reanudar la sesión para poder destruirla
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Eliminar todas las variables de sesión de la memoria RAM
session_unset(); 

// 2. Destruir la sesión físicamente en el servidor
session_destroy();

// 3. Opcional: Borrar la cookie de sesión en el navegador para mayor seguridad
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Redirigir al formulario de login (ajusta la ruta según tu estructura)
header("Location: index.php");
exit;
?>