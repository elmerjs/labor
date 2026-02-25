<?php
/*if ( isset($_GET['id']) ) {
                       $id=$_GET['id'];
                    
                        }
*/
require 'serverside.php';
 

$table_data->get('docente_punto','id',array('id','numero_resolucion','Fecha_resolucion','Vinculacion','Facultad','Depto','Cedula','nombre','totalpuntos'));

?>    