<?php
/*-----------------------
Autor: Obed Alvarado
http://www.obedalvarado.pw
Fecha: 27-02-2016
Version de PHP: 5.6.3
----------------------------*/
	# conectare la base de datos
    $con=@mysqli_connect('localhost', 'root', '', 'puntos');
    if(!$con){
        die("imposible conectarse: ".mysqli_error($con));
    }
    if (@mysqli_connect_errno()) {
        die("Connect failed: ".mysqli_connect_errno()." : ". mysqli_connect_error());
    }
	/*Inicia validacion del lado del servidor*/
	 if (empty($_POST['numero_resolucion'])){
			$errors[] = "numero vacío";
		} else if (empty($_POST['Fecha_resolucion'])){
			$errors[] = "fecha vacía";
		} else if (empty($_POST['Vicerrector'])){
			$errors[] = "Vicerrector vacío";
		} else if (empty($_POST['Encargo'])){
			$errors[] = "Encargo vacío";
		} else if (empty($_POST['Reviso'])){
			$errors[] = "Reviso vacío";
		} else if (empty($_POST['Reviso'])){
			$errors[] = "Reviso vacío";
		} 

else if (empty($_POST['Elaboro'])){
			$errors[] = "Elaboro vacío";
		} 

else if (empty($_POST['vigencia'])){
			$errors[] = "vigencia vacío";
		} 

else if (empty($_POST['periodo'])){
			$errors[] = "periodo vacío";
		} 
else if (empty($_POST['vinculacion'])){
			$errors[] = "vinculacion vacío";
		} 


else if (
			!empty($_POST['numero_resolucion']) && 
			!empty($_POST['Fecha_resolucion']) &&
			!empty($_POST['Vicerrector']) &&
			!empty($_POST['Encargo']) &&
    

    !empty($_POST['Elaboro']) &&
    !empty($_POST['vigencia']) &&
    !empty($_POST['periodo']) &&
    !empty($_POST['vinculacion']) &&
    
			!empty($_POST['Reviso'])
			
		){
 
		// escaping, additionally removing everything that could be (html/javascript-) code
		$numero_resolucion=mysqli_real_escape_string($con,(strip_tags($_POST["numero_resolucion"],ENT_QUOTES)));
		$fecha_resolucion=mysqli_real_escape_string($con,(strip_tags($_POST["Fecha_resolucion"],ENT_QUOTES)));
		$vicerrector=mysqli_real_escape_string($con,(strip_tags($_POST["Vicerrector"],ENT_QUOTES)));
		$encargo=mysqli_real_escape_string($con,(strip_tags($_POST["Encargo"],ENT_QUOTES)));
		$reviso=mysqli_real_escape_string($con,(strip_tags($_POST["Reviso"],ENT_QUOTES)));
		
    	$elaboro=mysqli_real_escape_string($con,(strip_tags($_POST["Elaboro"],ENT_QUOTES)));
    	$vigencia=mysqli_real_escape_string($con,(strip_tags($_POST["vigencia"],ENT_QUOTES)));
    	$periodo=mysqli_real_escape_string($con,(strip_tags($_POST["periodo"],ENT_QUOTES)));
    	$vinculacion=mysqli_real_escape_string($con,(strip_tags($_POST["vinculacion"],ENT_QUOTES)));
    	
    
    
		$sql="INSERT INTO resolucion (`Id_resolucion`, `numero_resolucion`, `Fecha_resolucion`, `Vicerrector`, `Reviso`, `Elaboro`, `Vinculacion`, `Periodo`, `Vigencia`, `Encargo`) VALUES ('', '".$numero_resolucion."','".$fecha_resolucion."','".$vicerrector."', '".$encargo."','".$reviso."'
        ,'".$elaboro."'
        ,'".$vigencia."'
        ,'".$periodo."'
        ,'".$vinculacion."'
        
        )";
		$query_update = mysqli_query($con,$sql);
			if ($query_update){
				$messages[] = "Los datos han sido guardados satisfactoriamente.";
			} else{
				$errors []= "Lo siento algo ha salido mal intenta nuevamente.".mysqli_error($con);
			}
		} else {
			$errors []= "Error desconocido.";
		}
		
		if (isset($errors)){
			
			?>
			<div class="alert alert-danger" role="alert">
				<button type="button" class="close" data-dismiss="alert">&times;</button>
					<strong>Error!</strong> 
					<?php
						foreach ($errors as $error) {
								echo $error;
							}
						?>
			</div>
			<?php
			}
			if (isset($messages)){
				
				?>
				<div class="alert alert-success" role="alert">
						<button type="button" class="close" data-dismiss="alert">&times;</button>
						<strong>¡Bien hecho!</strong>
						<?php
							foreach ($messages as $message) {
									echo $message;
								}
							?>
				</div>
				<?php
			}
 
?>