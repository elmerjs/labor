<?php
// Opcional: Si quieres que alguien ya logueado no vea el login, puedes activar esto:
/*
session_start();
if (isset($_SESSION['loggedin'])) {
    header("Location: dt_ss/index.php");
    exit;
}
*/
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Iniciar Sesión · CIARP Unicauca</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #00278A;
            --primary-dark: #001C6A;
            --accent: #C8102E;
            --accent-dark: #9A0C22;
            --text-dark: #1E293B;
            --border-light: #E2E8F0;
            --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05);
            --shadow-md: 0 10px 15px -3px rgba(0,0,0,0.1);
        }

        body {
            background-color: #f8fafc;
            background-image: radial-gradient(#e2e8f0 1px, transparent 1px);
            background-size: 20px 20px;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }

        .login-card {
            background: white;
            padding: 40px;
            border-radius: 24px;
            box-shadow: var(--shadow-md);
            width: 100%;
            max-width: 420px;
            border: 1px solid var(--border-light);
        }

        .logo-area { text-align: center; margin-bottom: 30px; }
        .logo-area img { width: 80px; margin-bottom: 15px; }
        .logo-area h2 { color: var(--primary); font-weight: 700; font-size: 1.5rem; margin-bottom: 5px; }
        .logo-area p { color: #64748b; font-size: 0.95rem; }

        .form-label { font-weight: 600; color: var(--text-dark); font-size: 0.85rem; margin-bottom: 8px; }
        
        .form-control {
            border-radius: 12px;
            padding: 12px 16px;
            border: 1px solid var(--border-light);
            background-color: #fdfdfd;
            transition: all 0.2s;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 39, 138, 0.1);
        }

        .btn-login {
            background-color: var(--primary);
            color: white;
            border: none;
            width: 100%;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            margin-top: 20px;
            transition: all 0.2s;
        }

        .btn-login:hover { background-color: var(--primary-dark); transform: translateY(-1px); }

        .alert-custom {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            border-left: 4px solid var(--accent);
            background-color: #fff5f5;
            color: #991b1b;
        }
        
        .alert-success-custom {
            border-left: 4px solid #10b981;
            background-color: #ecfdf5;
            color: #065f46;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="logo-area">
        <img src="images/logounicauca.png" alt="Unicauca">
        <h2>CIARP · Docentes</h2>
        <p>Gestión de Resoluciones</p>
    </div>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert-custom">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= htmlspecialchars($_GET['error']) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert-custom alert-success-custom">
            <i class="fas fa-check-circle me-2"></i>
            <?= htmlspecialchars($_GET['success']) ?>
        </div>
    <?php endif; ?>

    <form action="check-login.php" method="post">
        <div class="mb-3">
            <label class="form-label">Correo Institucional</label>
            <input type="email" class="form-control" name="email" placeholder="usuario@unicauca.edu.co" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Contraseña</label>
            <input type="password" class="form-control" name="password" placeholder="••••••••" required>
        </div>
        
        <button type="submit" class="btn-login">
            <i class="fas fa-sign-in-alt me-2"></i> Entrar al Sistema
        </button>
    </form>

    <hr class="my-4" style="opacity: 0.1;">
    
    <p class="text-center text-muted small mb-0">
        ¿Nuevo usuario? <a href="#" data-bs-toggle="modal" data-bs-target="#modalRegistro" class="text-primary fw-bold text-decoration-none">Crear cuenta</a>
    </p>
</div>

<div class="modal fade" id="modalRegistro" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px; border: none; box-shadow: var(--shadow-md);">
            <div class="modal-header border-0 pb-0" style="padding: 30px 30px 10px;">
                <h5 class="modal-title fw-bold" style="color: var(--primary);"><i class="fas fa-user-plus me-2"></i>Solicitar Acceso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="padding: 20px 30px 30px;">
                <form action="crear_cuenta.php" method="post">
                    <div class="mb-3">
                        <label class="form-label">Documento de Identidad</label>
                        <input type="text" class="form-control" name="new_doc" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre Completo</label>
                        <input type="text" class="form-control" name="new_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Correo @unicauca.edu.co</label>
                        <input type="email" class="form-control" name="new_email" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Defina su Contraseña</label>
                        <input type="password" class="form-control" name="new_password" required>
                    </div>
                    <button type="submit" class="btn-login" style="margin-top: 0;">
                        Registrar y Enviar para Aprobación
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>