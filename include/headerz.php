<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentYear = date("Y");

// Verificación de sesión y expiración 
if (!isset($_SESSION['loggedin'])) {
    echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Restringido</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .mensaje { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center; border-top: 5px solid rgb(229, 39, 36); }
        .mensaje h2 { color: rgb(0, 42, 158); }
        .mensaje a { background: rgb(229, 39, 36); color: white; padding: 10px 20px; text-decoration: none; border-radius: 30px; font-weight: bold; display: inline-block; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="mensaje">
        <h2><i class="fas fa-lock"></i> Acceso Restringido</h2>
        <p>Necesita iniciar sesión para acceder a esta página.</p>
        <a href="../index.php">Iniciar Sesión</a>
    </div>
</body>
</html>';
    exit;
}

$now = time();
if ($now > $_SESSION['expire']) {
    session_destroy();
    echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesión Expirada</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .mensaje { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center; border-top: 5px solid rgb(229, 39, 36); }
        .mensaje h2 { color: rgb(0, 42, 158); }
        .mensaje a { background: rgb(229, 39, 36); color: white; padding: 10px 20px; text-decoration: none; border-radius: 30px; font-weight: bold; display: inline-block; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="mensaje">
        <h2><i class="fas fa-hourglass-end"></i> Sesión Expirada</h2>
        <p>Su sesión ha expirado. Por favor, inicie sesión nuevamente.</p>
        <a href="../index.php">Iniciar Sesión</a>
    </div>
</body>
</html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión Resoluciones CIARP · Unicauca</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

    <style>
        :root {
            /* Colores Institucionales Exactos de la Imagen */
            --primary: rgb(0, 42, 158);      /* C:100 M:86 Y:7 K:1 */
            --primary-dark: rgb(0, 25, 100); 
            --accent: rgb(229, 39, 36);      /* C:0 M:93 Y:88 K:0 */
            --accent-dark: rgb(180, 25, 20); 
            --sidebar-bg: #0F172A;
            --sidebar-hover: #1E293B;
            --header-bg: #FFFFFF;
            --text-light: #F8FAFC;
            --text-dark: #1E293B;
            --border-light: #E2E8F0;
            --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F1F5F9;
            color: var(--text-dark);
            overflow-x: hidden;
            margin: 0;
            padding-top: 70px;
        }

        /* Encabezado superior */
        .app-header {
            background-color: var(--header-bg);
            height: 70px;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1030;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            padding: 0 24px;
            border-bottom: 1px solid var(--border-light);
        }

        .logo-area { display: flex; align-items: center; gap: 16px; }

        .toggle-sidebar {
            background: transparent; border: none; color: var(--primary);
            font-size: 1.4rem; line-height: 1; padding: 0 8px;
            transition: color 0.2s; cursor: pointer;
        }
        .toggle-sidebar:hover { color: var(--accent); }

        .brand {
            font-weight: 700; font-size: 1.25rem;
            color: var(--primary); letter-spacing: -0.02em;
        }
        .brand i { color: var(--accent); margin-right: 8px; }

        .user-menu { margin-left: auto; display: flex; align-items: center; gap: 20px; }
        .user-info {
            display: flex; align-items: center; gap: 10px; background: #F8FAFC;
            padding: 6px 12px 6px 8px; border-radius: 40px; border: 1px solid var(--border-light);
        }
        .user-info i { font-size: 1.2rem; color: var(--primary); }
        .user-info span { font-weight: 500; font-size: 0.9rem; }
        
        .logout-btn {
            background: transparent; border: 1px solid var(--border-light);
            color: var(--text-dark); border-radius: 30px; padding: 6px 16px;
            font-size: 0.9rem; font-weight: 500; transition: all 0.2s; text-decoration: none;
        }
        .logout-btn:hover { background: var(--accent); border-color: var(--accent); color: white; }

        /* Menú lateral */
        .sidebar {
            background-color: var(--sidebar-bg); width: 260px;
            position: fixed; top: 70px; left: 0; bottom: 0;
            z-index: 1020; transition: transform 0.3s ease;
            box-shadow: 2px 0 8px rgba(0,0,0,0.06); overflow-y: auto;
        }
        .sidebar-menu { list-style: none; padding: 24px 0; margin: 0; }
        .sidebar-item { margin: 4px 12px; }
        .sidebar-link {
            display: flex; align-items: center; gap: 14px; padding: 12px 18px;
            color: #CBD5E1; text-decoration: none; border-radius: 10px;
            font-weight: 500; transition: all 0.2s; border-left: 3px solid transparent;
        }
        .sidebar-link i { width: 22px; font-size: 1.2rem; color: #94A3B8; }
        .sidebar-link:hover { background-color: var(--sidebar-hover); color: white; }
        .sidebar-link:hover i { color: var(--accent); }
        
        /* Contenido principal */
        .main-content {
            margin-left: 260px; padding: 28px 32px;
            transition: margin-left 0.3s ease; min-height: calc(100vh - 70px);
        }

        /* Clase para ocultar menú */
        .sidebar-collapsed .sidebar { transform: translateX(-260px); }
        .sidebar-collapsed .main-content { margin-left: 0; }

    </style>
</head>
<body>

<header class="app-header">
    <div class="logo-area">
        <button class="toggle-sidebar" id="toggleMenuBtn" onclick="toggleSidebarFunc()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="brand">
            <i class="fas fa-university"></i> CIARP · Unicauca
        </div>
    </div>

    <div class="user-menu">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <span><?= htmlspecialchars($_SESSION['name']) ?></span>
        </div>
        <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt me-1"></i> Salir</a>
    </div>
</header>

<aside class="sidebar" id="sidebar">
    <ul class="sidebar-menu">
        <li class="sidebar-item">
            <a href="/labor/dt_ss/dashboard.php" class="sidebar-link"><i class="fas fa-home"></i> Dashboard</a>
        </li>
        <li class="sidebar-item">
            <a href="/labor/dt_ss/index.php" class="sidebar-link"><i class="fas fa-file-signature"></i> Resoluciones</a>
        </li>
        <li class="sidebar-item">
            <a href="/labor/dt_ss/directorio_docentes.php" class="sidebar-link"><i class="fas fa-users"></i> Docentes</a>
        </li>
        <li class="sidebar-item">
            <a href="#" class="sidebar-link"><i class="fas fa-chart-bar"></i> Reportes</a>
        </li>
        <?php if ($_SESSION['rol'] === 'admin'): ?>
<li class="sidebar-item">
    <a href="/labor/dt_ss/admin_usuarios.php" class="sidebar-link"><i class="fas fa-user-check"></i> Aprobar Usuarios</a>
</li>
<?php endif; ?>
    </ul>
</aside>

<script>
    // Lógica global del menú lateral que no depende de jQuery
    function toggleSidebarFunc() {
        document.body.classList.toggle('sidebar-collapsed');
    }
</script>

<main class="main-content" id="mainContent">