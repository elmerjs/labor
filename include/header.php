<?php
session_start();
?>


    <style>
        
       
 /*posicionando el menu horizntalmente */
        ul#menu-horizontal li {
        float: left;
        display: inline;
        position: relative;}
      /* escondienndo*/  
        ul#menu-horizontal ul {
        display: none;
        position: relative;
        top:5;
        left:0;
        margin:0;
        padding:0;
        background:#FFFFFF;
        
        }

        ul#menu-horizontal ul li {
        display:block;
       
        }

        ul#menu-horizontal li:hover ul{
        display: none;
        }

        ul#menu-horizontal li:hover ul{
        display:block;
        }

/*estilziando*/
        #menu-horizontal {
        width:auto;
        margin: auto;
        }

        #menu-horizontal li {
        margin:0 1px;
        width:140px;
        min-height:19px;
        text-align:center;
        background: linear-gradient(#E14C49, #8A0002);
        list-style:none;
        padding:5px 0;
           
        }
        li {
          border-color:darkblue;
          border-width: 0px;
          border-bottom-style: solid;
        border-right-style: solid;
border-radius: 5px 5px 5px 5px;
-moz-border-radius: 5px 5px 5px 5px;
-webkit-border-radius: 5px 5px 5px 5px;
        }
        /* y otro poquito por aquí.. */

        #menu-horizontal li:hover {
        background:#8A0002;
        }

        #menu-horizontal li a {
        font: 11px Arial, Helvetica, sans-serif;
         color:white;
        text-decoration:none;
            
       
        }

        #menu-horizontal li ul li{
        float:none;
        width:140px;
        margin:0px 0;
        }
        header {
         background: linear-gradient(#5CA4D2, #245D96, #222075,#271D74);
          width: 100%;
          height: 100px;
          position: fixed;
          z-index: 100;
            color: white;
            
        }


   </style>
        <link href="css/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/css/bootstrap.min.css" />  
            <link href="css/sb-admin.css" rel="stylesheet">
       <div id="header">
           <?php
    if (isset($_SESSION['loggedin'])) {  
    }
    else {
        echo "<div class='alert alert-danger mt-4' role='alert'>
        <h4>You need to login to access this page.</h4>
        <p><a href='/certificado_ingresos/login.html'>Login Here!</a></p></div>";
        exit;
    }
    // checking the time now when check-login.php page starts
    $now = time();           
    if ($now > $_SESSION['expire']) {
        session_destroy();
        echo "<div class='alert alert-danger mt-4' role='alert'>
        <h4>Your session has expire!</h4>
        <p><a href='/labor/login.html'>Login Here</a></p></div>";
        exit;
        }
    ?>


       
         <script src='https://kit.fontawesome.com/a076d05399.js'></script>  
           
       
       <header>
      
        <nav>
        <ul> <h1>Gestión Resoluciones CIARP </h1> 
            
</ul>
         <ul id="menu-horizontal"> 

            <li><a href="#" >Inicio</a>
                 <ul>
                    <li><a href="../dt_ss/menuinicial.php">Menú inicial</a></li>
                    
                  </ul>
             
            <li><a hr   ef="#" >Periodo</a>
                <ul>
                <li><a href="../dt_ss/index.php?vigencia=2019">2019 </a></li>
                <li><a href="../dt_ss/index.php?vigencia=2020">2020</a></li>
                 <li><a href="../dt_ss/index.php?vigencia=2021">2021</a></li>
                <li><a href="../dt_ss/index.php?vigencia=2022">2022</a></li>
                
                
                </ul>
            </li>   
           
            <li><a href="#" >Reportes</a></li>
            </ul>         
            <ul align ="right"><li style="color: #C0C0C0">
                <?php  echo "<i>".$_SESSION['name'].""; ?> <i class='fas fa-sign-out-alt' style='font-size:12px;color:red'></i><a href="/labor/logout.php" style="color: red">Logout</a></li></ul></i>
             
           
            
        </nav>
      </header> 
    </div>