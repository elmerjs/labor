<?php
session_start();
?>

<!doctype html>
<html lang="en">
	<head>
		<title>Check Login and create session</title>
		<!-- Required meta tags -->
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

		<!-- Bootstrap CSS -->
		<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta.2/css/bootstrap.min.css" integrity="sha384-PsH8R72JQ3SOdhVi3uxftmaW6Vc51MKb0q5P2rRUpPvrszuE4W1povHYgTpBfshb" crossorigin="anonymous">
	</head>
	<body>

		
			<?php
                // Connection info. file
                include 'conn.php';	

                // Connection variables
                $conn = mysqli_connect($dbhost, $dbuser, $dbpass, $dbname);

                // Check connection
                if (!$conn) {
                    die("Connection failed: " . mysqli_connect_error());
                }

                // data sent from form login.html 
                $email = $_POST['email']; 
                $password = $_POST['password'];

                // Query sent to database
                $result = mysqli_query($conn, "SELECT Email, Password, Name,DocUsuario FROM users WHERE Email = '$email'");

                // Variable $row hold the result of the query
                $row = mysqli_fetch_assoc($result);

                // Variable $hash hold the password hash on database
                $hash = $row['Password'];

                /* 
                password_Verify() function verify if the password entered by the user
                match the password hash on the database. If everything is OK the session
                is created for one minute. Change 1 on $_SESSION[start] to 5 for a 5 minutes session.
                */
                if (password_verify($_POST['password'], $hash)) {	

                    $_SESSION['loggedin'] = true;
                    $_SESSION['name'] = $row['Name'];
                    $_SESSION['docusuario'] = $row['DocUsuario'];
                    $_SESSION['start'] = time();
                    $_SESSION['expire'] = $_SESSION['start'] + (1 * 3600) ;						

                    
        ?>
                 <style>
        /* Estilos del menú lateral y el submenú */
        .submenu {
            display: none; /* Ocultar el submenú por defecto */
        }

        .submenu.visible {
            display: block; /* Mostrar el submenú cuando tiene la clase 'visible' */
        }

        /* Estilos del menú lateral */
        #menu-lateral {
            background-color: gray; /* Azul oscuro */
            width: 200px;
            height: 100%;
            position: fixed;
            top: 0;
            left: 0;
            padding-top: 90px; /* Altura del encabezado disminuida */
            color: white;
            font-family: Arial, sans-serif;
            z-index: 98; /* Asegurar que esté detrás del encabezado */
            transition: transform 0.3s ease;
        }

        #menu-lateral ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        #menu-lateral li {
            margin-bottom: 10px;
        }

        #menu-lateral a {
            display: block;
            padding: 10px 20px;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
        }

        #menu-lateral a:hover {
            background-color: #001f33; /* Azul más claro */
        }

        /* Estilos del contenido */
        #contenido {
            margin-left: 220px; /* Aumentar el margen para dejar espacio al menú */
            padding: 20px;
            z-index: 1; /* Asegurar que esté adelante del menú */
            transition: margin-left 0.3s ease;
        }

        /* Estilos del encabezado */
        header {
            background: linear-gradient(#003366, #001f33); /* Azul */
            width: 100%;
            height: 50px; /* Altura del encabezado reducida */
            position: fixed;
            top: 0;
            left: 0;
            z-index: 99; /* Asegurar que esté adelante del menú */
            color: white;
        }

        header h1 {
            margin: 0;
            font-size: 20px; /* Tamaño de fuente reducido */
            line-height: 50px; /* Altura del encabezado */
            padding-left: 20px;
            font-weight: bold; /* Texto más impactante */
        }

        /* Estilos del login */
        #login {
            position: fixed;
            top: 0;
            right: 0;
            padding: 10px;
            color: white; /* Texto blanco */
            font-family: Arial, sans-serif;
        }

        #login a {
            color: white; /* Color del enlace blanco */
        }

        /* Estilos para el botón de mostrar/ocultar menú */
        #toggle-menu {
            background-color: #B22222;
            color: white;
            border: none;
            padding: 5px;
            cursor: pointer;
            width: 80px;
            text-align: left;
            font-size: 16px;
            transition: background-color 0.3s ease;
            position: fixed;
            top: 50px;
            left: 0;
            z-index: 100;
        }

        #toggle-menu:hover {
            background-color: #8B0000;
        }

        @media screen and (max-width: 768px) {
            /* Estilos para pantallas pequeñas */
            #menu-lateral {
                width: 150px; /* Reducir el ancho del menú */
            }

            #contenido {
                margin-left: 170px; /* Aumentar el margen para dejar espacio al menú */
            }

            header {
                height: 70px; /* Altura del encabezado aumentada */
                line-height: 70px; /* Ajustar línea de altura */
            }

            header h1 {
                font-size: 18px; /* Tamaño de fuente reducido */
                line-height: 70px; /* Ajustar línea de altura */
            }

            #toggle-menu {
                width: 150px;
            }
        }

        nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        nav ul li {
            position: relative;
        }

        nav ul li a {
            text-decoration: none;
            display: block;
            padding: 10px;
            color: white;
        }

        nav ul li ul.submenu {
            display: none;
            position: absolute;
            top: 0;
            left: 100%;
            list-style: none;
            padding: 0;
            margin: 0;
            background-color: gray;
            border: 1px solid #ccc;
            z-index: 1000;
        }

        nav ul li ul.submenu li {
            width: 200px; /* Ajustar el ancho según sea necesario */
        }

        nav ul li ul.submenu li a {
            padding: 10px;
            color: white;
        }

        nav ul li.submenu-container:hover ul.submenu {
            display: block;
        }

        nav ul li a:hover,
        nav ul li ul.submenu li a:hover {
            background-color: #001f33; /* Azul más claro */
        }
    </style>
           <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/css/bootstrap.min.css" />  
            <link href="css/sb-admin.css" rel="stylesheet">
         <header>
        <?php
        if (isset($_SESSION['loggedin'])) {
            // checking the time now when check-login.php page starts
            $now = time();           
            if ($now > $_SESSION['expire']) {
                session_destroy();
                echo "<div class='alert alert-danger mt-4' role='alert'>
                <h4>Your session has expired!</h4>
                <p><a href='../index.html'>Login Here</a></p></div>";
                exit;
            }
        } else {
            echo "<div class='alert alert-danger mt-4' role='alert'>
                <h4 style='color: white;'>¡Necesita iniciar sesión para acceder a esta página! <a href='../index.html' style='color: white;'>¡Inicie sesión aquí!</a></h4>
            </div>";
            exit;
        }
        ?>
        <h1>Resoluciones CIARP</h1>
        <div id="login">
            <?php
                if (isset($_SESSION['loggedin'])) {
                    echo "<i>" . $_SESSION['name'] . "</i> <a href='../../logout.php'>Logout</a>";
                } else {
                    echo "<div class='alert alert-danger mt-4' role='alert'>
                        <h4>You need to login to access this page.</h4>
                        <p><a href='../index.html'>Login Here!</a></p>
                    </div>";
                }
            ?>
        </div>
    </header>
              <style>
        
        #video_background {
 position: absolute;
 bottom: 0px;
 right: 0px;
 min-width: 100%;
 min-height: 100%;
 width: auto;
 height: auto;
 z-index: -1000;
 overflow: hidden;
 }
                  
                  .botonimagen{
  background-image:url(/img/boton2202019.png);
  background-repeat:no-repeat;
  height:100px;
  width:100px;
  background-position:center;
}
 #video_pattern {
 background:#fff;
 position: fixed;
 opacity: 0.8;
 left: 0px;
 top: 0px;
 width: 100%;
 height: 100%;
 z-index: 1;
 }
                  .claseopacidad {
   filter:alpha(opacity=25);
   width: 120px;
}
        </style>
                                                                                                                     
                                                                                                                      <br><br><br><br><br><br>                       
                                                                   
        <?php            
                    
                    
                    
                    
                    
                    echo "<div  role='alert'><strong>Bienvenido(a)!</strong> $row[Name]			
                    <p><a href='dt_ss/index.php'>a continuación puede ingresar a Gestión de Resoluciones CIARP</a></p>
                    
				<p><a href='logout.php'>Logout</a></p></div>";	
                   
                    
               
               
		
			} else {
				echo "<div class='alert alert-danger mt-4' role='alert'>Email or Password are incorrects!
				<p><a href='login.html'><strong>Please try again!</strong></a></p></div>";			
			}	
			?>
		</div>
		<!-- Optional JavaScript -->
		<!-- jQuery first, then Popper.js, then Bootstrap JS -->
		<script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
		<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.3/umd/popper.min.js" integrity="sha384-vFJXuSJphROIrBnz7yo7oB41mKfc8JzQZiCq4NCceLEaO4IHwicKwpJf9c9IpFgh" crossorigin="anonymous"></script>
		<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0-beta.2/js/bootstrap.min.js" integrity="sha384-alpBpkh1PFOepccYVYDB4do5UnbKysX5WZXm3XxPqe5iKTfUKjNkCk9SaVuEZflJ" crossorigin="anonymous"></script>

	</body>
</html>