               
  <?php
// Conexión a la base de datos
$conexion = mysqli_connect("localhost", "root", "", "puntos");

// Verificar conexión
if (mysqli_connect_errno()) {
    echo "Error al conectar con la base de datos: " . mysqli_connect_error();
    exit();
}

// Consulta para recuperar los datos
$sql = "SELECT CC, NOMBRE FROM vicerrector";
$resultadov = mysqli_query($conexion, $sql);

// Verificar si hay resultados
if (mysqli_num_rows($resultadov) > 0) {
    // Crear opciones del select
    while ($fila = mysqli_fetch_assoc($resultadov)) {
        echo "<option value='" . $fila['CC'] . "'>" . $fila['NOMBRE'] . "</option>";
    }
} else {
    echo "No se encontraron opciones en la base de datos.";
}

// Cerrar conexión
mysqli_close($conexion);
?>   
                 