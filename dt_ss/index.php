<?php
require './../conn.php';

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>

<!doctype html>
<?php require('../include/headerz.php'); ?>
<html lang="en">
<head>
    <title>Gestión Resoluciones</title>  
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.12/css/dataTables.bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.12/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.12/js/dataTables.bootstrap.min.js"></script>
    <script defer src="https://use.fontawesome.com/releases/v5.15.4/js/all.js"></script>
    <link rel="stylesheet" href="styles.css">
</head>

<style>
     #openModalBtn {
        background-color: indianred; /* Azul Cobalto */
        color: white;
        border: none;
        padding: 10px 20px;
        font-size: 16px;
        border-radius: 5px;
        cursor: pointer;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: background-color 0.3s ease;
    }

    #openModalBtn:hover {
        background-color: #003d9c; /* Un tono más oscuro de azul */
    }
    .modal-content {
        position: relative;
        top: 50px;
    }
    table {
        border-collapse: collapse;
        width: 100%;
        font-size: 15px; /* Cambia el tamaño de la letra aquí */
    }
    th, td {
        border: 1px solid #ddd;
        padding: 8px;
    }
   th {
        background-color: midnightblue; /* Fondo azul oscuro */
        color: white; /* Texto blanco */
        text-align: center; /* Centrar el texto */
        border-radius: 5px; /* Bordes redondeados */
        margin: 0 5px; /* Espacio entre columnas */
        padding: 10px 15px; /* Espacio interno */
      /*  display: inline-block; /* Hacer que el espacio entre ellos funcione */
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); /* Sombra ligera */
    }
    td {
    background-color: #fafafa; /* Fondo gris muy tenue */
    padding: 10px 15px; /* Espacio interno */
    border: 1px solid white; /* Línea blanca entre campos */
}
    #tabla_docentes thead tr:nth-child(2) th {
        box-shadow: none;
        border-bottom: 1px solid #dee2e6;
    }
    .actions-btn {
        display: flex;
        justify-content: center;
    }
    .actions-btn a {
        margin: 0 2px;
        display: flex;
        justify-content: center;
        align-items: center;
    }
</style>

<body>
    <br><br>
    <div class="container">  
        <div><h3>Consulta Resoluciones</h3></div>
        <div class="col-lg-12">
            <table id="tablaUsuarios">
                <thead class="text-center">
                    <tr class="text-center">
                        <th>Resolución</th>
                        <th>id</th>
                        <th>Fecha</th>
                        <th>Vinculación</th>
                        <th>Vigencia</th>
       <th>Periodo</th>

                        <th >Acciones</th>
                    </tr>
                </thead>
                <td></td>
            </table>   
        </div>
        <button id="openModalBtn">Agregar Resolución</button>

        <!-- Modal -->
        <div id="myModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <form id="resolucionForm" method="post" action="upload_excel_b.php" enctype="multipart/form-data">
                                         <div class="form-row">

                <div class="form-group col-md-6">
                        <label for="numero_resolucion" class="control-label">Número de Resolución:</label>
                        <input type="text" id="numero_resolucion" class="form-control" name="numero_resolucion" required>
                    </div>
                <div class="form-group col-md-5">
                        <label for="Fecha_resolucion" class="control-label">Fecha :</label>
                        <input type="date" id="Fecha_resolucion" class="form-control" name="Fecha_resolucion" required>
                    </div>
                    </div>
                    <?php  
                    $queryv = "SELECT * FROM vicerrector";
                    $resultadv = mysqli_query($conn, $queryv);
                    ?>
                                                          <div class="form-row">
    <div class="form-group col-md-8">
        <label for="Vicerrector" class="control-label">Vicerrector(a):</label>
        <select title="Vicerrector" class="form-control" name="Vicerrector" id="Vicerrector">
            <option value="0">Seleccionar</option> 
            <?php 
            while ($listav = mysqli_fetch_array($resultadv)) {
                echo '<option value="'.$listav['CC'].'">'.$listav['NOMBRE'].'</option>'; 
            }
            ?>   
        </select>  
    </div>  
    <div class="form-group col-md-4">
        <label for="Encargo" class="control-label">Encargo:</label>
        <select id="Encargo" name="Encargo" class="form-control" required>
            <option value="No">No</option>
            <option value="Si">Sí</option>
        </select>
    </div>
</div>
          <div class="form-row">

                <div class="form-group col-md-6">
                        <label for="Elaboro" class="control-label">Elaboró:</label>
                        <input type="text" id="Elaboro" class="form-control" name="Elaboro" required>
                    </div>
                <div class="form-group col-md-6">
                        <label for="Reviso" class="control-label">Revisó:</label>
                        <input type="text" id="Reviso" class="form-control" name="Reviso" required>
                    </div> </div>
                <div class="form-group col-md-12">
                        <label for="Vinculacion" class="control-label">Vinculación Docentes:</label>
                        <select id="Vinculacion" name="Vinculacion" class="form-control" required>
                            <option value="Catedra">Cátedra</option>
                            <option value="Ocasional">Ocasional</option>
                            <option value="Planta">Planta</option>
                        </select>
                    </div>
                      <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="Vigencia" class="control-label">Vigencia:</label><span> (año)</span> 
                    <input type="number" class="form-control" id="Vigencia" name="Vigencia" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="Periodo" class="control-label">Periodo:</label>
                    <select id="Periodo" name="Periodo" class="form-control" required>
                        <option value="I">I</option>
                        <option value="II">II</option>
                    </select>
                </div>
            </div>
                    
                <div class="form-group col-md-12">
                        <input type="file" id="file" name="file" accept=".xlsx" class="form-control">
                    </div>
                    <div class="form-group text-center">

                        <button  type="submit">Guardar</button></div>
                </form>
            </div>
        </div>

        <script src="script.js"></script>

        <script>
            $(document).ready(function(){
                $("#tablaUsuarios").DataTable({
                    "processing": true,
                    "serverSide": true,
                    "sAjaxSource": "ServerSide/serversideUsuarios.php",
                    "columnDefs": [
                        {
                    "targets": 1, // Índice de la columna ID
                    "visible": false // Oculta la columna ID
                },
                        {
                            "targets": -1,
                       "data": function (data, type, row, meta) {
                    return '<div class="actions-btn">' +
                        '<a href="../excel_report.php?id=' + data[1] + '" class="btn btn-success btn-sm d-flex justify-content-center align-items-center" title="Generar Excel">' +
                            '<i class="fas fa-file-excel"></i>' +
                        '</a>' +
                        '<a href="../../labor/resolucion.php?id=' + data[1] + '" class="btn btn-danger btn-sm d-flex justify-content-center align-items-center" title="Generar PDF">' +
                            '<i class="fas fa-file-pdf"></i>' +
                        '</a>' +
                        '<a href="../../labor/resolucion_doc.php?id=' + data[1] + '" class="btn btn-primary btn-sm d-flex justify-content-center align-items-center" title="Generar Word">' +
                            '<i class="fas fa-file-word"></i>' +
                        '</a>' +
                        '<a href="../../bdproyectosu/actualizatercero.php?id_tercero=' + data[2] + '" class="btn btn-warning btn-sm d-flex justify-content-center align-items-center" title="Editar">' +
                            '<i class="fas fa-edit"></i>' +
                        '</a>' +
                       
'<a href="../../labor/auditoria_puntos.php?id=' + data[1] + '" class="btn btn-info btn-sm" title="Auditoría de Puntos" style="background-color: #6f42c1; border-color: #6f42c1;">' +
    '<i class="fas fa-microscope"></i>' +
'</a>'
                    '</div>';
                }
                                        },
                                        {
                            "targets": 0,
                            "data": function (data, type, row, meta) {
                                return '<a href="../listardocentes.php?numero=' + data[1] + '" style="text-decoration:yes;color:#8A0002" class="link">' + data[0] + '</a>';
                            }
                        }
                    ]   
                }); 
            });
        </script>
    </div>
</body>
</html>
