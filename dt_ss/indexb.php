<?php
require './../conn.php';

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Consulta SQL
$sql = "SELECT 
            CONCAT(`numero_resolucion`, '-', `Fecha_resolucion`) AS `pk_resol`,
            `Id_resolucion`,
            `numero_resolucion`,
            `Fecha_resolucion`,
            `Periodo`,
            `Vigencia`,
            `Vinculacion`,
            `Vicerrector`,
            `Reviso`,
            `Elaboro`,
            `Encargo`
        FROM puntos.resolucion";

// Ejecutar la consulta
$result = $conn->query($sql);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión Resoluciones</title>  
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.25/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="../css/modal3.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.25/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.25/js/dataTables.bootstrap4.min.js"></script>
    <script defer src="https://use.fontawesome.com/releases/v5.15.4/js/all.js"></script>
    <style>
        .modal-content {
            position: relative;
            top: 50px;
        }
       
       
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
      .table-container {
    width: 100%; /* Adaptar al contenedor */
    overflow-x: auto; /* Permite scroll horizontal si es necesario */
}

table {
    border-collapse: collapse;
    width: 100%; /* Asegúrate de que la tabla use el 100% del ancho del contenedor */
}

th, td {
    border: 1px solid #ddd;
    text-align: left;
    padding: 12px; /* Aumentado para mayor espacio */
    font-size: 16px; /* Tamaño de fuente ajustado */
}
        .actions-btn {
            display: flex;
            justify-content: center;
        }
        .actions-btn button {
            margin: 0 2px;
        }
    </style>
</head>
<body>
    <br>
    <br>
    <div class="container">  
        <div><h3>Consulta Resoluciones</h3></div>
        <div class="table-container">
            <table id="tablaUsuarios" class="table table-bordered">
                <thead class="text-center">
                    <tr>
                        <th>Resolución</th>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Vinculación</th>
                        <th>Periodo</th>
                        <th>Vigencia</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['pk_resol']); ?></td>
                            <td><?php echo htmlspecialchars($row['Id_resolucion']); ?></td>
                            <td><?php echo htmlspecialchars($row['Fecha_resolucion']); ?></td>
                            <td><?php echo htmlspecialchars($row['Vinculacion']); ?></td>
                            <td><?php echo htmlspecialchars($row['Periodo']); ?></td>
                            <td><?php echo htmlspecialchars($row['Vigencia']); ?></td>
                            <td class="actions-btn">
                                <a href="../excel_report.php?id=<?php echo urlencode($row['Id_resolucion']); ?>" class="btn btn-success btn-sm" title="Generar Excel"><i class="fas fa-file-excel"></i></a>
                                <a href="../../labor/resolucion.php?id=<?php echo urlencode($row['Id_resolucion']); ?>" class="btn btn-danger btn-sm" title="Ver Resolución"><i class="fas fa-file-pdf"></i></a>
                                <a href="INAHIBLITAR enviar-correo.php?destinatario=<?php echo urlencode($row['Vicerrector']); ?>&email=<?php echo urlencode($row['Vicerrector']); ?>" class="btn btn-primary btn-sm" title="Notificar"><i class="fas fa-paper-plane"></i></a>
                                <a href="../../bdproyectosu/actualizatercero.php?id_tercero=<?php echo urlencode($row['Id_resolucion']); ?>" class="btn btn-warning btn-sm" title="Editar"><i class="fas fa-edit"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <button id="openModalBtn" class="btn btn-primary">Agregar Resolución</button>

        <!-- Modal -->
        <div id="myModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <form id="resolucionForm" method="post" action="upload_excel.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="numero_resolucion" class="control-label">Número de Resolución:</label>
                        <input type="text" id="numero_resolucion" class="form-control" name="numero_resolucion" required>
                    </div>
                    <div class="form-group">
                        <label for="Fecha_resolucion" class="control-label">Fecha de Resolución:</label>
                        <input type="date" id="Fecha_resolucion" class="form-control" name="Fecha_resolucion" required>
                    </div>
                    <?php  
                    $queryv = "SELECT * FROM vicerrector";
                    $resultadv = mysqli_query($conn, $queryv);
                    ?>
                    <div class="form-group">
                        <label for="Vicerrector" class="control-label">Vicerrector(a):</label>
                        <select title="Vicerrector" class="form-control" name="Vicerrector" id="Vicerrector">
                            <option value="0">Seleccionar</option> 
                            <?php 
                            while ($listav = mysqli_fetch_array($resultadv)) {
                                echo '<option value="' . htmlspecialchars($listav['CC']) . '">' . htmlspecialchars($listav['NOMBRE']) . '</option>'; 
                            }
                            ?>   
                        </select>  
                    </div>  
                    <div class="form-group">
                        <label for="Encargo" class="control-label">Encargo:</label>
                        <select id="Encargo" name="Encargo" required>
                            <option value="No">No</option>
                            <option value="Si">Sí</option>
                        </select>
                    </div>  
                    <div class="form-group">
                        <label for="Elaboro" class="control-label">Elaboró:</label>
                        <input type="text" id="Elaboro" class="form-control" name="Elaboro" required>
                    </div>
                    <div class="form-group">
                        <label for="Reviso" class="control-label">Revisó:</label>
                        <input type="text" id="Reviso" class="form-control" name="Reviso" required>
                    </div>
                    <div class="form-group">
                        <label for="Vinculacion" class="control-label">Vinculación Docentes:</label>
                        <select id="Vinculacion" name="Vinculacion" class="form-control" required>
                            <option value="Catedra">Cátedra</option>
                            <option value="Ocasional">Ocasional</option>
                            <option value="Planta">Planta</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="Vigencia" class="control-label">Vigencia:</label><span> (año)</span> 
                        <input type="number" class="form-control" id="Vigencia" name="Vigencia" required>
                    </div>
                    <div class="form-group">
                        <label for="Periodo" class="control-label">Periodo:</label>
                        <select id="Periodo" name="Periodo" class="form-control" required>
                            <option value="I">I</option>
                            <option value="II">II</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="file" class="control-label">Archivo Excel:</label>
                        <input type="file" id="file" name="file" accept=".xlsx" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </form>
            </div>
        </div>

        <script src="script.js"></script>
        <script>
            $(document).ready(function() {
                $("#tablaUsuarios").DataTable({
                    "paging": true,
                    "searching": true,
                    "ordering": true,
                    "info": true
                });
            });
        </script>
    </div>
</body>
</html>
