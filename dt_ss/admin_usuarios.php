<?php
require './../conn.php';
require('../include/headerz.php'); // Carga el menú y verifica sesión

// Verificación extra de rol
if ($_SESSION['rol'] !== 'admin') {
    echo "<div class='alert alert-danger m-5'>Acceso denegado. Se requieren permisos de Administrador.</div>";
    exit;
}
?>

<div class="container-fluid py-4">
    <div class="card-dashboard">
        <div class="table-header-actions">
            <h2><i class="fas fa-user-shield me-2"></i> Usuarios Pendientes de Aprobación</h2>
            <p class="text-muted">Solo los usuarios aprobados podrán iniciar sesión en el sistema.</p>
        </div>

        <div class="table-responsive">
            <table class="table table-hover" id="tablaPendientes">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol Asignado</th> <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $res = $conn->query("SELECT * FROM users WHERE Estado = 'pendiente' ORDER BY Id DESC");
                if ($res->num_rows > 0):
                    while($row = $res->fetch_assoc()): ?>
                    <tr id="fila-<?= $row['Id'] ?>">
                        <td><?= htmlspecialchars($row['DocUsuario']) ?></td>
                        <td><strong><?= htmlspecialchars($row['Name']) ?></strong></td>
                        <td><?= htmlspecialchars($row['Email']) ?></td>
                        <td>
                            <select id="rol-<?= $row['Id'] ?>" class="form-select form-select-sm">
                                <option value="user" selected>Usuario Normal</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-success px-3 me-2" onclick="prepararAprobacion(<?= $row['Id'] ?>)">
                                <i class="fas fa-check me-1"></i> Aprobar
                            </button>
                            <button class="btn btn-sm btn-outline-danger px-3" onclick="gestionarUsuario(<?= $row['Id'] ?>, 'rechazar')">
                                <i class="fas fa-times me-1"></i>
                            </button>
                        </td>
                    </tr>
                <?php endwhile; 
                else: ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No hay solicitudes pendientes.</td></tr>
                <?php endif; ?>
            </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// 1. Función que lee el select de rol ANTES de aprobar
function prepararAprobacion(id) {
    const rolSeleccionado = document.getElementById('rol-' + id).value;
    gestionarUsuario(id, 'aprobar', rolSeleccionado);
}

// 2. Función única y principal para ejecutar el AJAX
function gestionarUsuario(id, accion, rol = 'user') {
    const msj = accion === 'aprobar' ? `¿Aprobar como ${rol.toUpperCase()}?` : '¿Eliminar esta solicitud de registro?';
    if(!confirm(msj)) return;

    $.ajax({
        url: 'aprobar_usuario.php',
        method: 'POST',
        data: { id: id, accion: accion, rol: rol },
        dataType: 'json',
        success: function(response) {
            var res = (typeof response === 'string') ? JSON.parse(response) : response;

            if (res.success) {
                $(`#fila-${id}`).fadeOut(400, function() { 
                    $(this).remove(); 
                    if (accion === 'aprobar') {
                        alert('Usuario aprobado con éxito.');
                    }
                });
            } else {
                alert('Error del servidor: ' + res.message);
            }
        },
        error: function() {
            alert('Error de comunicación con el servidor.');
        }
    });
}
</script>

<style>
    .card-dashboard {
        background: white; border-radius: 24px; padding: 28px;
        box-shadow: var(--shadow-sm); border: 1px solid var(--border-light);
    }
    .table thead th {
        background-color: #f8fafc; color: var(--primary);
        border-bottom: 2px solid var(--border-light); font-weight: 600;
    }
</style>