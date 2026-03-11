<?php
require './../conn.php';
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
require('../include/headerz.php'); 
?>

<style>
    .card-dashboard {
        background: white; border-radius: 24px; padding: 28px;
        box-shadow: var(--shadow-sm); border: 1px solid var(--border-light);
    }
    .table-header-actions {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 24px; flex-wrap: wrap; gap: 16px;
    }
    .table-header-actions h2 {
        font-size: 1.6rem; font-weight: 700; color: var(--primary); margin: 0;
    }
    .btn-accent-custom {
        background-color: var(--accent); border: none; color: white;
        padding: 10px 22px; border-radius: 30px; font-weight: 600; transition: all 0.2s;
    }
    .btn-accent-custom:hover { background-color: var(--accent-dark); transform: translateY(-2px); color: white;}

    /* Botones Acción */
    .action-group { display: flex; gap: 6px; justify-content: center; }
    .action-btn {
        width: 36px; height: 36px; border-radius: 10px; display: inline-flex;
        align-items: center; justify-content: center; color: white;
        transition: all 0.15s; border: none; text-decoration: none;
        cursor: pointer;
    }
    .action-btn.excel { background: #1D7E3C; }
    .action-btn.pdf { background: #DC2626; }
    .action-btn.word { background: #2563EB; }
    .action-btn.edit { background: #F59E0B; }
    .action-btn.audit { background: #7C3AED; }
    .action-btn.delete { background: #B91C1C; } /* Nuevo botón eliminar */
    .action-btn:hover { transform: scale(1.1); color: white; }

    /* Tabla */
    #tablaUsuarios thead th {
        background-color: var(--primary); color: white; border: none; padding: 12px;
        text-transform: uppercase; font-size: 0.85rem; text-align: center;
    }
    #tablaUsuarios thead th:first-child { border-top-left-radius: 10px; }
    #tablaUsuarios thead th:last-child { border-top-right-radius: 10px; }
    
    /* Offcanvas */
    .offcanvas-header-custom { background-color: var(--primary); color: white; padding: 1rem 1.5rem; }
    .form-label { font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569; margin-bottom: 4px; }
    .btn-close-white { filter: brightness(0) invert(1); }

    /* Dropzone */
    .dropzone-custom {
        border: 2px dashed #CBD5E1; border-radius: 20px; padding: 32px 20px;
        text-align: center; background: #F8FAFC; cursor: pointer; transition: all 0.2s;
    }
    .dropzone-custom:hover { border-color: var(--primary); background: #EFF6FF; }
    .dropzone-custom i { font-size: 2.5rem; color: var(--primary); margin-bottom: 12px; }
</style>

<div class="card-dashboard">
    <div class="table-header-actions">
        <h2><i class="fas fa-file-signature me-2" style="color: var(--accent);"></i>Gestión de Resoluciones</h2>
        <button class="btn btn-accent-custom" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNuevaResolucion">
            <i class="fas fa-plus-circle me-2"></i>Nueva Resolución
        </button>
    </div>

    <div class="table-responsive">
        <table id="tablaUsuarios" class="table table-hover align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Resolución</th>
                    <th>ID</th> 
                    <th>Fecha</th>
                    <th>Vinculación</th>
                    <th>Vigencia</th>
                    <th>Periodo</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="offcanvas offcanvas-end shadow" tabindex="-1" id="offcanvasNuevaResolucion" aria-labelledby="offcanvasLabel" style="width: 450px; border-left: none;">
    
    <div class="offcanvas-header offcanvas-header-custom">
        <h5 class="offcanvas-title m-0 fw-bold" id="offcanvasLabel">
            <i class="fas fa-cloud-upload-alt me-2"></i>Nueva Resolución
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body">
        <?php
        // Cálculos iniciales con PHP para los valores por defecto
        $fecha_hoy = date('Y-m-d');
        $anio_actual = date('Y');
        $mes_actual = date('n'); // Mes del 1 al 12
        $periodo_actual = ($mes_actual <= 6) ? 'I' : 'II'; // Si es junio o antes, es I, sino II
        
        // Obtenemos el nombre del usuario desde la sesión (lo configuramos en check-login.php)
        $nombre_usuario = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
        ?>

        <form id="resolucionForm" method="post" action="pre_procesar.php" enctype="multipart/form-data">
            <input type="hidden" name="origen" value="index">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">N° Resolución</label>
                    <input type="text" class="form-control" name="numero_resolucion" autofocus required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Fecha 
                        <span style="color: #e06666; font-size: 0.75rem; font-weight: bold;" title="Verifique que coincida con el PDF">
                        <i class="fas fa-exclamation-triangle"></i> ¡Verificar!
                        </span>
                      </label>
                    <input type="date" class="form-control" name="Fecha_resolucion" value="<?= $fecha_hoy ?>" required>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label">Vicerrector(a)</label>
                    <select class="form-select" name="Vicerrector" required>
                        <option value="">Seleccionar...</option>
                        <?php
                        $queryv = "SELECT * FROM vicerrector";
                        $resultadv = mysqli_query($conn, $queryv);
                        while ($listav = mysqli_fetch_array($resultadv)) {
                            // Si el nombre contiene "Aida" o "AIDA", lo marcamos como seleccionado
                            $selected = (stripos($listav['NOMBRE'], 'Aida') !== false) ? 'selected' : '';
                            echo '<option value="'.$listav['CC'].'" '.$selected.'>'.$listav['NOMBRE'].'</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">¿Encargo?</label>
                    <select class="form-select" name="Encargo" required>
                        <option value="No" selected>No</option>
                        <option value="Si">Sí</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Elaboró</label>
                    <input type="text" class="form-control" name="Elaboro" value="<?= $nombre_usuario ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Revisó</label>
                    <input type="text" class="form-control" name="Reviso" value="Marjhory Castro" required>
                </div>
            </div>

            <hr class="my-3">

            <div class="row g-3 mb-3">
                <div class="col-md-5">
                    <label class="form-label">Vinculación</label>
                    <select class="form-select" name="Vinculacion" required>
                        <option value="Catedra">Cátedra</option>
                        <option value="Ocasional">Ocasional</option>
                        <option value="Planta">Planta</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Vigencia</label>
                    <input type="number" class="form-control" name="Vigencia" value="<?= $anio_actual ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Periodo</label>
                    <select class="form-select" name="Periodo" required>
                        <option value="I" <?= ($periodo_actual == 'I') ? 'selected' : '' ?>>I</option>
                        <option value="II" <?= ($periodo_actual == 'II') ? 'selected' : '' ?>>II</option>
                    </select>
                </div>
            </div>

            <div class="mb-4 mt-3">
                <label class="form-label text-primary"><i class="fas fa-file-excel me-1"></i> Archivo Excel (Cédulas)</label>
                <div id="dropzone" class="dropzone-custom" onclick="document.getElementById('file').click();">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p class="mb-1">Arrastra tu archivo .xlsx aquí</p>
                    <input type="file" id="file" name="file" accept=".xlsx" style="display: none;" required>
                    <div id="fileDisplay" class="file-name" style="color: var(--accent);"></div>
                </div>
            </div>

            <button type="submit" class="btn w-100 py-3 text-white" style="background-color: var(--primary); font-weight: bold;">
                <i class="fas fa-cogs me-2"></i> Procesar Resolución
            </button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        // DATATABLES
        var table = $("#tablaUsuarios").DataTable({
            "processing": true,
            "serverSide": true,
            "sAjaxSource": "ServerSide/serversideUsuarios.php", 
            "order": [[1, "desc"]], 
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/es-ES.json"
            },
            // Localiza esta sección en tu index.php
            "columnDefs": [
                { "targets": 1, "visible": false },
                {
                    "targets": -1,
                    "orderable": false,
                    "data": function (data, type, row, meta) {
                        // 1. Extraemos el rol del usuario desde una variable global o de sesión
                        // En PHP ya tenemos $_SESSION['rol'], pasémosla a JS
                        var userRol = "<?php echo $_SESSION['rol']; ?>";

                        var buttons = '<div class="action-group">' +
                            '<a href="../excel_report.php?id=' + data[1] + '" class="action-btn excel" title="Generar Excel"><i class="fas fa-file-excel"></i></a>' +
                            '<a href="../../labor/resolucion_doc.php?id=' + data[1] + '" class="action-btn word" title="Generar Word"><i class="fas fa-file-word"></i></a>' +
                            '<a href="../../labor/auditoria_puntos.php?id=' + data[1] + '" class="action-btn audit" title="Auditoría Puntos"><i class="fas fa-microscope"></i></a>';

                        // 2. RESTRICCIÓN: Solo añadir el botón de eliminar si es admin
                        if (userRol === 'admin') {
                            buttons += '<button class="action-btn delete" data-id="' + data[1] + '" title="Eliminar"><i class="fas fa-trash-alt"></i></button>';
                        }

                        buttons += '</div>';
                        return buttons;
                    }
                },
                {
                    "targets": 0,
                    "data": function (data, type, row, meta) {
                        return '<a href="../listardocentes.php?numero=' + data[1] + '" style="font-weight: 700; color: var(--accent); text-decoration: none;">' + data[0] + '</a>';
                    }
                }
            ]  
        });

        // Mostrar nombre de archivo en Dropzone
        $('#file').on('change', function() {
            if (this.files.length > 0) {
                $('#fileDisplay').html('<i class="fas fa-check-circle me-1"></i> ' + this.files[0].name);
                $('.dropzone-custom').css({'border-color': 'var(--primary)', 'background-color': '#EFF6FF'});
            }
        });

        // Eliminar resolución
        $('#tablaUsuarios tbody').on('click', '.delete', function() {
            var id = $(this).data('id');
            if (confirm('¿Está seguro de eliminar esta resolución y todos sus docentes asociados? Esta acción no se puede deshacer.')) {
                $.ajax({
                    url: 'eliminar_resolucion.php',
                    method: 'POST',
                    data: { id: id },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Resolución eliminada correctamente.');
                            table.ajax.reload();
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Error de comunicación con el servidor.');
                    }
                });
            }
        });
    });
</script>

</main>
</body>
</html>