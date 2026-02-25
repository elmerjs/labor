<!doctype html>
<html lang="en">
  <head>
     <title>Gestión CIR.</title>  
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
             $periodo=$_GET["vigencia"];
            ?>
    	   <br>
          <br>
            <br>
            <br>
            <br>
             <div class="container">  
                <div  role='alert'><strong>Bienvenido(a)!</strong> 			
                    <p>seleccione una vigencia<a href='index_backup.php'>o click para ver todas</a></p>
                    
                    <a title='2019' href='index.php?vigencia=2019'><img src='../img/boton2202019.png' alt='2019' />
                        </a>
                    <a title='2020' href='index.php?vigencia=2020'><img src='../img/boton2202020.png' alt='2020' /></a>
                    <a title='2021' href='index.php?vigencia=2021'><img src='../img/boton2202021tempcons.png' alt='2021' /></a>     
                    <a title='2022' href='index.php?vigencia=2022'><img src='../img/boton2202022tempcons.png' alt='2022' /></a>    
                    
				</div>
       </div>
  </body>
</html>


