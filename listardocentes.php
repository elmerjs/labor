<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tabla de Docentes</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>

    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .container { margin-top: 30px; max-width: 1800px; }
        h2 { text-align: center; margin-bottom: 30px; color: #002A9E; }
        .table thead th { background-color: #002A9E; color: white; border-bottom: 2px solid #001A6E; font-weight: 600; }
        .table tbody tr:nth-child(odd) { background-color: #f9f9f9; }
        .table tbody tr:hover { background-color: #e9ecef; }
        .btn-primary { background-color: #002A9E; border-color: #002A9E; }
    </style>

    <script>
        $(document).ready(function() {
            $('#tabla_docentes').DataTable({
                "paging": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "stateSave": true,
                "columnDefs": [
                    { "orderable": false, "targets": [0, 15] } // Ajustado el target de 'Notificado' a 15 por la nueva columna
                ],
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/Spanish.json"
                }
            });

            $("#selectAll").on("click", function() {
                $(".rowCheckbox").prop("checked", this.checked);
            });

            $("#enviarEmails").on("click", function() {
                var idsSeleccionados = [];
                $(".rowCheckbox:checked").each(function() {
                    idsSeleccionados.push($(this).val());
                });

                if (idsSeleccionados.length === 0) {
                    alert("Por favor, selecciona al menos un docente.");
                    return;
                }

                var form = $("<form action='email_masivo.php' method='POST'></form>").appendTo("body");
                $("<input type='hidden' name='ids' value='" + idsSeleccionados.join(",") + "'>").appendTo(form);
                form.submit();
            });
        });
    </script>
</head>

<body>
    <?php 
    require('include/headerz.php');
    $id_res = $_GET['numero'];
    $conn = new mysqli("localhost", "root", "", "puntos");

    if ($conn->connect_error) { die("Conexión fallida: " . $conn->connect_error); }

    // 1. Consulta para el título
    $sql_res = "SELECT Vinculacion, numero_resolucion, Fecha_resolucion FROM Resolucion WHERE Id_resolucion = ?";
    $stmt_res = $conn->prepare($sql_res);
    $stmt_res->bind_param("i", $id_res);
    $stmt_res->execute();
    $result_res = $stmt_res->get_result();

    $vinculacion_res = "Desconocido"; $numero_resolucion_res = "S/N"; $fecha_resolucion_res = "S/F";
    if ($row_res = $result_res->fetch_assoc()) {
        $vinculacion_res = $row_res['Vinculacion'];
        $numero_resolucion_res = $row_res['numero_resolucion'];
        $fecha_objeto = new DateTime($row_res['Fecha_resolucion']);
        $fecha_resolucion_res = $fecha_objeto->format('d/m/Y');
    }
    ?>
<br><br>
    <div class="container">
        <h2>Docentes <?php echo htmlspecialchars($vinculacion_res); ?> Res. No. <?php echo htmlspecialchars($numero_resolucion_res); ?></h2>
        <div class="mb-2">
            <button id="enviarEmails" class="btn btn-primary">Enviar Emails</button>
        </div>
        <div class="table-responsive">
            <table id="tabla_docentes" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"></th>
                        <th class='d-none'>Id</th>
                        <th>Facultad</th>
                        <th>Depto</th>
                        <th>Cédula</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Estudio</th>
                        <th>Pts.Preg</th>
                        <th>Pts.Posg</th>
                        <th>Exper</th>
                        <th>Product.</th> <th>PtsCat</th>
                        <th>Categoría</th>
                        <th>Total</th>
                        <th>Notificado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // 2. Consulta SQL incluyendo puntosprodasig
                    $sql = "SELECT docentes.*, Resolucion.numero_resolucion 
                            FROM docentes 
                            LEFT JOIN Resolucion ON Resolucion.Id_resolucion = docentes.Resolucion 
                            WHERE docentes.Resolucion=$id_res 
                            ORDER BY Facultad, Depto, nombre";
                    
                    $result = $conn->query($sql);

                    function getTruncatedCell($fullText, $maxLength = 15) {
                        $display_text = mb_strlen($fullText, 'UTF-8') > $maxLength ? mb_substr($fullText, 0, $maxLength, 'UTF-8') . "..." : $fullText;
                        return "<td title='".htmlspecialchars($fullText, ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($display_text, ENT_QUOTES, 'UTF-8')."</td>";
                    }

                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td><input type='checkbox' class='rowCheckbox' value='".$row["id"]."'></td>";
                            echo "<td class='d-none'>".$row["id"]."</td>";
                            echo getTruncatedCell(str_replace("Facultad de ", "", $row["Facultad"]));
                            echo getTruncatedCell(mb_convert_case($row["Depto"], MB_CASE_TITLE, "UTF-8"));
                            echo "<td>".$row["cedula"]."</td>";
                            echo getTruncatedCell(mb_convert_case($row["nombre"], MB_CASE_TITLE, "UTF-8"));
                            echo getTruncatedCell($row["email"]);
                            echo getTruncatedCell($row["titulo"], 15);
                            echo "<td>".$row["Puntosestudio"]."</td>";
                            echo "<td>".$row["puntosestudiop"]."</td>";
                            echo "<td>".$row["puntosexper"]."</td>";
                            
                            // 3. Mostrar el campo de Productividad
                            echo "<td>".($row["puntosprodasig"] ?? 0)."</td>"; 
                            
                            echo "<td>".$row["puntoscategoria"]."</td>";
                            echo "<td>".$row["categoria"]."</td>";
                            echo "<td>".$row["asignado"]."</td>";
                            echo "<td><input type='checkbox' ".($row["notificado"] > 0 ? "checked" : "")." disabled></td>";
                            echo "</tr>";
                        }
                    }
                    $conn->close();
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>