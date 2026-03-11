<?php
// listardocentes.php
require('include/headerz.php'); 

$conn = new mysqli("localhost", "root", "", "puntos");
if ($conn->connect_error) { die("Conexión fallida: " . $conn->connect_error); }

$id_res = isset($_GET['numero']) ? intval($_GET['numero']) : 0;

// Consulta de resolución
$sql_res = "SELECT Vinculacion, numero_resolucion, Fecha_resolucion FROM Resolucion WHERE Id_resolucion = ?";
$stmt_res = $conn->prepare($sql_res);
$stmt_res->bind_param("i", $id_res);
$stmt_res->execute();
$row_res = $stmt_res->get_result()->fetch_assoc();

$vinculacion_res = $row_res ? $row_res['Vinculacion'] : 'Desconocido';
$numero_resolucion_res = $row_res ? $row_res['numero_resolucion'] : 'S/N';
$fecha_res = $row_res['Fecha_resolucion'] ? (new DateTime($row_res['Fecha_resolucion']))->format('d/m/Y') : '';

// Consulta de docentes (Trae el email de TERCERO)
$sql = "SELECT d.*, t.email 
        FROM docentes d 
        LEFT JOIN tercero t ON d.cedula = t.documento_tercero 
        WHERE d.Resolucion = ? 
        ORDER BY d.Facultad, d.Depto, d.nombre";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_res);
$stmt->execute();
$docentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
// ==========================================
// LÓGICA DEL BOTÓN VOLVER (UX)
// ==========================================
$url_volver = "dt_ss/index.php"; // Destino por defecto
if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'dashboard.php') !== false) {
    $url_volver = "dt_ss/dashboard.php";
}
?>

<style>
    :root {
        --uc-blue: rgb(0, 42, 158);
        --uc-red: rgb(229, 39, 36);
    }
    .card-dashboard {
        background: white; border-radius: 20px; padding: 25px;
        box-shadow: var(--shadow-sm); border: 1px solid var(--border-light);
        border-top: 5px solid var(--uc-blue);
    }
    .badge-res { background-color: var(--uc-red); color: white; border-radius: 30px; padding: 5px 15px; font-size: 0.9rem; }
    .table-docentes thead th {
        background-color: var(--uc-blue); color: white; text-transform: uppercase;
        font-size: 0.75rem; letter-spacing: 0.5px; padding: 12px; border: none;
    }
    .table-docentes thead th:first-child { border-top-left-radius: 10px; }
    .table-docentes thead th:last-child { border-top-right-radius: 10px; }
    .btn-email {
        background-color: var(--uc-red); color: white; font-weight: 600;
        border-radius: 30px; padding: 10px 25px; border: none; transition: 0.3s;
    }
    .btn-email:hover { background-color: rgb(180, 20, 20); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(229,39,36,0.3); }
    .form-check-input:checked { background-color: var(--uc-red); border-color: var(--uc-red); }

    /* ========================================================
       NUEVOS ESTILOS UX PARA LA EDICIÓN INLINE CON 1 CLIC
       ======================================================== */
    .editable-email {
        cursor: pointer;
        position: relative;
        transition: all 0.2s ease;
        /* Línea punteada sutil que indica que es un campo interactivo */
        border-bottom: 1px dashed #cbd5e1; 
        padding-right: 28px !important; /* Espacio para que el lápiz no pise el texto */
    }
    /* Ícono de lápiz permanente pero en gris claro */
    .editable-email::after {
        content: "\f304"; /* Código del lápiz en FontAwesome */
        font-family: "Font Awesome 5 Free";
        font-weight: 900;
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8; /* Gris tenue */
        font-size: 0.8rem;
        transition: color 0.2s;
    }
    /* Al pasar el ratón, se resalta el fondo, la línea y el lápiz en azul institucional */
    .editable-email:hover {
        background-color: #f8fafc;
        border-bottom-color: var(--uc-blue);
    }
    .editable-email:hover::after {
        color: var(--uc-blue);
    }
    /* Estilo del input cuando está activo */
    .editable-email input {
        width: 100%;
        padding: 4px 8px;
        border: 2px solid var(--uc-blue);
        border-radius: 4px;
        outline: none;
        font-size: 0.85rem;
        box-shadow: 0 0 0 3px rgba(0, 42, 158, 0.1); /* Resplandor azul al hacer foco */
    }
</style>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-0" style="color: var(--uc-blue);">
                <i class="fas fa-file-signature me-2"></i>Resolución <?= htmlspecialchars($numero_resolucion_res) ?> | <?= $fecha_res ?> <span style="font-weight: 500; opacity: 0.85;">(Profesores <?= htmlspecialchars($vinculacion_res) ?>)</span>
            </h2>
        </div>
        
        <div class="d-flex gap-2 flex-wrap">
            <button id="enviarEmails" class="btn shadow-sm" style="background-color: #0F172A; color: white; border-radius: 30px; padding: 8px 20px; font-weight: 600;" title="Enviar correos a los seleccionados">
                <i class="fas fa-paper-plane me-2 text-info"></i>Notificar
            </button>

            <div class="vr mx-1" style="opacity: 0.15;"></div>
            
            <a href="resolucion_doc.php?id=<?= $id_res ?>" class="btn shadow-sm" style="background-color: #2563EB; color: white; border-radius: 30px; padding: 8px 20px; font-weight: 500;" title="Descargar documento Word" target="_blank">
                <i class="fas fa-file-word me-2"></i>Word
            </a>
            
            <a href="excel_report.php?id=<?= $id_res ?>" class="btn shadow-sm" style="background-color: #1D7E3C; color: white; border-radius: 30px; padding: 8px 20px; font-weight: 500;" title="Descargar reporte Excel" target="_blank">
                <i class="fas fa-file-excel me-2"></i>Excel
            </a>

            <div class="vr mx-1" style="opacity: 0.15;"></div>

            <a href="<?= $url_volver ?>" class="btn btn-outline-secondary shadow-sm" style="border-radius: 30px; padding: 8px 20px; font-weight: 500; border-width: 2px;">
                <i class="fas fa-arrow-left me-2"></i>Volver
            </a>
        </div>
    </div>

    <div id="alert-container"></div>

    <div class="card-dashboard">
     

        <div class="table-responsive">
            <table id="tabla_docentes" class="table table-hover align-middle w-100 table-docentes">
                <thead>
                    <tr>
                        <th class="text-center"><input type="checkbox" class="form-check-input" id="selectAll"></th>
                        <th>Facultad</th>
                        <th>Cédula</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Preg</th>
                        <th>Posg</th>
                        <th>Exp</th>
                        <th>Prod</th>
                        <th>Cat</th>
                        <th>Total</th>
                        <th class="text-center">Aviso</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docentes as $row): ?>
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input rowCheckbox" value="<?= $row['id'] ?>">
                        </td>
                        <td class="small text-muted"><?= htmlspecialchars(str_replace('Facultad de ', '', $row['Facultad'])) ?></td>
                        <td class="fw-bold"><?= $row['cedula'] ?></td>
                        <td><?= htmlspecialchars(mb_convert_case($row['nombre'], MB_CASE_TITLE, "UTF-8")) ?></td>
                        <td class="small editable-email" data-cedula="<?= $row['cedula'] ?>" data-nombre="<?= htmlspecialchars($row['nombre']) ?>">
                            <?= htmlspecialchars(strtolower($row['email'] ?? '')) ?>
                        </td>
                        <td><?= $row['Puntosestudio'] ?></td>
                        <td><?= $row['puntosestudiop'] ?></td>
                        <td><?= $row['puntosexper'] ?></td>
                        <td><?= $row['puntosprodasig'] ?? 0 ?></td>
                        <td><?= $row['puntoscategoria'] ?></td>
                        <td class="fw-bold text-primary"><?= $row['asignado'] ?></td>
                        <td class="text-center">
                            <i class="fas <?= $row['notificado'] > 0 ? 'fa-check-circle text-success' : 'fa-clock text-warning' ?>"></i>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        // Inicializar DataTable
        var table = $('#tabla_docentes').DataTable({
            "pageLength": 10,
            "language": { "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json" },
            "columnDefs": [ { "orderable": false, "targets": [0, 11] } ]
        });

        // FUNCIONALIDAD SELECT ALL
        $("#selectAll").on("click", function() {
            var rows = table.rows({ 'search': 'applied' }).nodes();
            $('input[type="checkbox"]', rows).prop('checked', this.checked);
        });

        $('#tabla_docentes tbody').on('change', 'input[type="checkbox"]', function() {
            if (!this.checked) {
                var el = $('#selectAll').get(0);
                if (el && el.checked && ('indeterminate' in el)) {
                    el.indeterminate = true;
                }
            }
        });

        // Envío masivo
        $("#enviarEmails").on("click", function() {
            var idsSeleccionados = [];
            table.$(".rowCheckbox:checked").each(function() {
                idsSeleccionados.push($(this).val());
            });

            if (idsSeleccionados.length === 0) {
                alert("Por favor, selecciona al menos un docente.");
                return;
            }

            if(confirm("¿Desea enviar la notificación a los " + idsSeleccionados.length + " docentes seleccionados?")) {
                $(this).html('<i class="fas fa-spinner fa-spin me-2"></i>Enviando...').prop('disabled', true);
                var form = $("<form action='email_masivo.php' method='POST'></form>").appendTo("body");
                $("<input type='hidden' name='ids' value='" + idsSeleccionados.join(",") + "'>").appendTo(form);
                form.submit();
            }
        });

        // ==========================================
        // EDICIÓN INLINE DE EMAIL (UX MEJORADA)
        // ==========================================
        // Cambiamos de 'dblclick' a 'click'
        $('#tabla_docentes tbody').on('click', 'td.editable-email', function(e) {
            var cell = table.cell(this);
            var currentText = cell.data().trim();
            var $td = $(this);
            
            // Si ya hay un input adentro (porque el usuario hizo clic en el texto mientras edita), no hacer nada
            if ($td.find('input').length > 0) return;

            var cedula = $td.data('cedula');
            var nombre = $td.data('nombre');

            // Insertar el input
            var input = $('<input type="email" value="' + currentText + '" placeholder="Ej: correo@unicauca.edu.co">');
            $td.html(input);
            input.focus();

            // Seleccionar todo el texto para borrarlo más rápido si lo desean
            input.select();

            // Detectar cuando el usuario termina de escribir
            input.on('blur', function() {
                var newEmail = $(this).val().trim().toLowerCase();
                saveEmailEdit(cedula, nombre, newEmail, cell, currentText, $td);
            }).on('keypress', function(e) {
                // Al presionar la tecla ENTER (código 13)
                if (e.which === 13) {
                    $(this).blur();
                }
            });
        });

        // Función que envía los datos a PHP
        function saveEmailEdit(cedula, nombre, newEmail, cell, oldEmail, $td) {
            // Si no hubo cambios, solo restauramos el valor visual
            if (newEmail === oldEmail) {
                cell.data(oldEmail).draw(false);
                return;
            }

            // Llamada AJAX al archivo save_tercero.php
            $.ajax({
                url: 'dt_ss/save_tercero.php', 
                method: 'POST',
                data: { cedula: cedula, nombre: nombre, email: newEmail },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Actualizar la tabla DataTables de manera oficial
                        cell.data(newEmail).draw(false);
                        
                        // Mostrar un mensaje "Toast" de confirmación exitosa
                        var alertHtml = '<div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" style="border-left: 5px solid rgb(36, 147, 55);">' +
                            '<i class="fas fa-check-circle me-2"></i> Correo actualizado en la base de datos para <strong>' + nombre + '</strong>.' +
                            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
                        $('#alert-container').html(alertHtml);
                        
                        // Ocultar el mensaje después de 3.5 segundos
                        setTimeout(function(){ $('.alert').alert('close'); }, 3500);
                    } else {
                        alert('Error al guardar el correo: ' + response.message);
                        cell.data(oldEmail).draw(false);
                    }
                },
                error: function() {
                    alert('Error de red. No se pudo guardar el correo.');
                    cell.data(oldEmail).draw(false);
                }
            });
        }
    });
</script>
</main>
</body>
</html>