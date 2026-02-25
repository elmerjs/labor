<?php
// Conexión a la base de datos (ajusta los valores según tu configuración)
$servername = "localhost";
$username = "root"; // Cambiar por tu nombre de usuario de MySQL
$password = ""; // Cambiar por tu contraseña de MySQL
$dbname = "puntos"; // Cambiar por el nombre de tu base de datos

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
  die("Conexión fallida: " . $conn->connect_error);
}

// Obtener datos del formulario
$numero_resolucion = $_POST['numero_resolucion'];
$Fecha_resolucion = $_POST['Fecha_resolucion'];
$Vicerrector = $_POST['Vicerrector'];
$Reviso = $_POST['Reviso'];
$Elaboro = $_POST['Elaboro'];
$Vinculacion = $_POST['Vinculacion'];
$Periodo = $_POST['Periodo'];
$Vigencia = $_POST['Vigencia'];
$Encargo = $_POST['Encargo'];

// Insertar datos en la base de datos
$sql = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) 
        VALUES ('$numero_resolucion', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";

if ($conn->query($sql) === TRUE) {
  echo "Resolución creada exitosamente";
} else {
  echo "Error: " . $sql . "<br>" . $conn->error;
}

// Cerrar conexión
$conn->close();
?>