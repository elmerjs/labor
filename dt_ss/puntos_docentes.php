<!doctype html>
<html lang="en">
  <head>
     <title>Gestión Resoluciones.</title>  
            <link rel="stylesheet" media="screen" href="../css/cssprueban2.css" >
           <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>  
           <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/css/bootstrap.min.css" />  
           <script src="https://cdn.datatables.net/1.10.12/js/jquery.dataTables.min.js"></script>  
           <script src="https://cdn.datatables.net/1.10.12/js/dataTables.bootstrap.min.js"></script>   
            <script defer src="https://use.fontawesome.com/releases/v5.5.0/js/all.js" integrity="sha384-GqVMZRt5Gn7tB9D9q7ONtcp4gtHIUEW/yG7h98J7IpE3kpi+srfFyyB/04OV6pG0" crossorigin="anonymous"></script>
           <link rel="stylesheet" href="https://cdn.datatables.net/1.10.12/css/dataTables.bootstrap.min.css" />  
         <link rel="stylesheet" type="text/css" href="../css/bootstrap2.min.css"> 
           </head>  
   <body>  <?php require('../include/header.php'); 
           
             
           
            
            
             
                if ( isset($_GET['numero']) ) {
                       $id=$_GET['numero'];
                    
                        }
            ?>
    	   <br>
          <br>
            <br>
            <br>
            <br>
             <div class="container">  
                 <div id="listh"> <h3><?php  echo "Consulta Docentes "; ?> </h3>
                 
                 </div>
    <div class="container">
       <div class="row">
           <div class="col-lg-12">
               
           
            <table id="tablaUsuarios" class="table table-striped table-bordered table-condensed" style="width:100%">
                
                <thead class="text-center">
                <tr>
                    <th>id</th>
                    <th>Resolución</th>
                    <th>Fecha</th>
                    <th>Vinculación</th>                                
                     <th>Facultad</th> 
                    <th>Departamento</th>
                    <th>Cedula</th>
                    <th>Nombre</th>
                    <th>Puntos</th>
                    <th >Resolución</th>
                    <th>Notificar</th>
                    
                    <th>Edit</th>
                  </tr>
                </thead>
                <td></td>
            </table>   
           </div>
       </div> 
    </div>
   
    

    <!-- Optional JavaScript -->
    <!-- jQuery first, then Popper.js, then Bootstrap JS -->
   
    <script>
        $(document).ready(function(){
           $("#tablaUsuarios").DataTable({
              "processing": true,
              "serverSide": true,
              "sAjaxSource": "ServerSide/serversideUsuariosd.php",
               
               /*
               "fnServerData": function ( sSource, aoData, fnCallback ) {
                /* Add some data to send to the source, and send as 'POST' */
                /*aoData.push( {"name": "id", "value":"<?php echo $id; ?>"} );
                $.ajax( {
                "dataType": 'json',
                "type": "GET",
                "url": sSource,
                "cache": false,
                "data": aoData,
                "success": fnCallback
                } );
                },*/

               
               
              "columnDefs":[
                  
                  {
                  "targets": -1,
                   "data": function (data, type, row, meta) {
                                    //data.myKey = $id;
                                             return '<a href="../../bdproyectosu/actualizatercero.php?id_tercero=' +data[2] + '"<button> <i class="far fa-edit"></i></button>' + '</a>';
                                     },
                  
                 
              },
                  {
                  "targets": -3,
                   "data": function (data, type, row, meta) {
                                             return '<a href="../../labor/resolucion.php?id=' +data[0]  + '"<button> <i class="far fa-file-pdf"></i></button>' + '</a>';
                                     },
                  
                 
              },
                  {
                  "targets": -2,
                   "data": function (data, type, row, meta) {
                                             return '<a href="INAHIBLITAR enviar-correo.php?destinatario=' +data[2] + '&email=' +data[8] + '" <button> <i class="far fa-paper-plane"></i></button>' + '</a>';
                                     },
                  
                 
              },
                            
                           
                            
             {
                  "targets":0,
                   "data": function (data, type, row, meta) {
                                             return '<a href="../actualizatercero.php?numero=' +data[0] + '&periodo=' +data[1] +  '" style="text-decoration:yes;color:#8A0002" class="link">' + data[0] + '</a>';
                                     },
                 
              }              
                           
                           
                           
                           
                           
                           ]   
               
           }); 
            
   
        });
    </script>  
                 
               
       </div>
  </body>
</html>


