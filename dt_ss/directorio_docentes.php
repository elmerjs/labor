<?php
// directorio_docentes.php
require './../conn.php';
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
require('../include/headerz.php'); // Este archivo abre <main> y carga estilos globales
?>

<style>
    /* Mantenemos la coherencia con el resto del sistema */
    .card-dashboard {
        background: white;
        border-radius: 24px;
        padding: 28px;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-light);
    }
    .table-header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 16px;
    }
    .table-header-actions h2 {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--primary);
        margin: 0;
    }
    .action-group {
        display: flex;
        gap: 8px;
        justify-content: center;
    }
    .action-btn {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1rem;
        transition: all 0.15s;
        border: none;
    }
    .action-btn.view {
        background: #3B82F6; /* Azul para ver resoluciones */
    }
    .action-btn:hover {
        transform: scale(1.1);
        filter: brightness(1.1);
        box-shadow: 0 6px 12px rgba(0,0,0,0.1);
    }
    .editable {
        cursor: pointer;
        position: relative;
    }
    .editable:hover::after {
        content: "✎";
        position: absolute;
        right: 5px;
        top: 5px;
        color: var(--primary);
        font-size: 14px;
        opacity: 0.7;
    }
    .editing input {
        width: 100%;
        padding: 4px 8px;
        border: 2px solid var(--primary);
        border-radius: 6px;
        outline: none;
    }
</style>

<div class="container-fluid px-4">
    <div class="card-dashboard">
        <div class="table-header-actions">
            <h2><i class="fas fa-chalkboard-teacher me-2" style="color: var(--accent);"></i> Lista de Docentes</h2>
        </div>

        <div class="table-responsive">
            <table id="tablaDocentes" class="table table-hover align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th>Cédula</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Facultad</th>
                        <th>Departamento</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Scripts necesarios -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

<script>
    $(document).ready(function() {
        // Inicializar DataTable
        var table = $('#tablaDocentes').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: 'ServerSide/serversideDocentes.php',
                type: 'POST'
            },
            order: [[1, 'asc']], // Ordenar por nombre
            language: {
                "processing": "Procesando...",
                "lengthMenu": "Mostrar _MENU_ registros",
                "zeroRecords": "No se encontraron resultados",
                "emptyTable": "Ningún dato disponible en esta tabla",
                "info": "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                "infoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros",
                "infoFiltered": "(filtrado de un total de _MAX_ registros)",
                "search": "Buscar:",
                "paginate": {
                    "first": "Primero",
                    "last": "Último",
                    "next": "Siguiente",
                    "previous": "Anterior"
                }
            },
            columnDefs: [
                { targets: 0, data: 'cedula' },
                { targets: 1, data: 'nombre', className: 'editable' },
                { targets: 2, data: 'email', className: 'editable' },
                { targets: 3, data: 'facultad' },
                { targets: 4, data: 'departamento' },
                { targets: 5, orderable: false, data: null,
                  render: function(data, type, row) {
                      return '<div class="action-group">' +
                          '<a href="resoluciones_docente.php?cedula=' + row.cedula + '" class="action-btn view" title="Ver resoluciones" data-bs-toggle="tooltip">' +
                              '<i class="fas fa-file-signature"></i>' +
                          '</a>' +
                          '</div>';
                  }
                }
            ]
        });

        // Activar tooltips de Bootstrap 5
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (el) {
            return new bootstrap.Tooltip(el);
        });

        // --- EDITOR INLINE ---
        $('#tablaDocentes tbody').on('dblclick', 'td.editable', function() {
            var currentText = $(this).text();
            var columnIndex = $(this).index();
            var row = $(this).closest('tr');
            var data = table.row(row).data();
            var cedula = data.cedula;

            // Determinar campo a editar (1=nombre, 2=email)
            var field = columnIndex === 1 ? 'nombre' : 'email';

            // Crear input
            var input = $('<input type="text" class="form-control form-control-sm" value="' + currentText + '">');
            $(this).html(input);
            input.focus();

            // Manejar blur y Enter
            input.on('blur', function() {
                saveEdit(cedula, field, $(this).val(), row, columnIndex);
            }).on('keypress', function(e) {
                if (e.which === 13) {
                    $(this).blur();
                }
            });
        });

        function saveEdit(cedula, field, newValue, row, columnIndex) {
            // Obtener los datos actuales de la fila
            var rowData = table.row(row).data();
            var nombre = field === 'nombre' ? newValue : rowData.nombre;
            var email = field === 'email' ? newValue : rowData.email;

            $.ajax({
                url: 'save_tercero.php',
                method: 'POST',
                data: { cedula: cedula, nombre: nombre, email: email },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        // Actualizar celda en la tabla
                        table.cell(row, columnIndex).data(newValue).draw(false);
                        // Actualizar datos internos de la fila
                        if (field === 'nombre') {
                            rowData.nombre = newValue;
                        } else {
                            rowData.email = newValue;
                        }
                    } else {
                        alert('Error al guardar: ' + response.message);
                        // Restaurar valor original
                        var original = field === 'nombre' ? rowData.nombre : rowData.email;
                        table.cell(row, columnIndex).data(original).draw(false);
                    }
                },
                error: function() {
                    alert('Error de comunicación con el servidor');
                    var original = field === 'nombre' ? rowData.nombre : rowData.email;
                    table.cell(row, columnIndex).data(original).draw(false);
                }
            });
        }
    });
</script>

</main>
</body>
</html>