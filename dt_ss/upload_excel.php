<?php
require '../conn.php';
require '../excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $numero_resolucion = $_POST['numero_resolucion'];
    $Fecha_resolucion = $_POST['Fecha_resolucion'];
    $Vicerrector = $_POST['Vicerrector'];
    $Reviso = $_POST['Reviso'];
    $Elaboro = $_POST['Elaboro'];
    $Vinculacion = $_POST['Vinculacion'];
    $Periodo = $_POST['Periodo'];
    $Vigencia = $_POST['Vigencia'];
    $Encargo = $_POST['Encargo'];
    $file = $_FILES['file']['tmp_name'];

    // Insertar datos en la tabla de resolución
    $sql_resolucion = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) VALUES ('$numero_resolucion', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";
   // echo "tabla res: ". $sql_resolucion;
    if ($conn->query($sql_resolucion) === TRUE) {
        echo "Resolución creada exitosamente.<br>";

        // Obtener la resolución creada
        $resolucion_id = $conn->insert_id;

        // Procesar el archivo Excel
        $spreadsheet = IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();

        // Saltar la primera fila (encabezados)
        array_shift($rows);

        // Variables para almacenar el máximo tipo de estudio por cédula y resolución
        $puntosEstudioMap = [
            'Doctorado' => 1.5,
            'Maestría' => 1,
            'Especialización en medicina humana y odontología' => 1,
            'Especialización' => 0.5,
            'Pregrado' => 0,
            'Pregrado en medicina humana o composición musical' => 0
        ];

        $docentesData = [];

        foreach ($rows as $row) {
            if (isset($row[5], $row[2], $row[3], $row[6], $row[19], $row[7], $row[8], $row[11], $row[9], $row[17], $row[18], $row[20], $row[0], $row[1])) {
                $cedula = $row[5];
                $facultad = $row[2];
                $depto = $row[3];
                $nombre = $row[6];
                $puntosEstudio = $row[19];
                $tipoEstudio = $row[7];
                $titulo = $row[8];
                $otorgadoPor = $row[11];
                $fecha = $row[9];
                $categoria = preg_replace('/^Categoría\s*/', '', $row[17]);
                $puntosCategoria = $row[18];
                $puntosExperiencia = $row[20];
                $anio = $row[0];
                $periodo = $row[1];

                if (!isset($docentesData[$cedula])) {
                    $docentesData[$cedula] = [];
                }

                $docentesData[$cedula][] = [
                    'Resolucion' => $resolucion_id,
                    'cedula' => $cedula,
                    'Facultad' => $facultad,
                    'Depto' => $depto,
                    'nombre' => $nombre,
                    'Puntosestudio' => $puntosEstudio,
                    'Tipoestudio' => $tipoEstudio,
                    'titulo' => $titulo,
                    'otorgadopor' => $otorgadoPor,
                    'fecha' => $fecha,
                    'categoria' => $categoria,
                    'puntoscategoria' => $puntosCategoria,
                    'puntosexper' => $puntosExperiencia,
                    'anio' => $anio,
                    'periodo' => $periodo,
'PuntosestudioCalc' => isset($puntosEstudioMap[$tipoEstudio]) ? $puntosEstudioMap[$tipoEstudio] : 0





                ];
            } else {
                echo "Faltan datos en una fila del archivo Excel.<br>";
            }
        }

        foreach ($docentesData as $cedula => $data) {
            usort($data, function($a, $b) use ($puntosEstudioMap) {
                return $puntosEstudioMap[$b['Tipoestudio']] <=> $puntosEstudioMap[$a['Tipoestudio']];
            });

            $highestPoint = $data[0]['PuntosestudioCalc'];

            foreach ($data as &$entry) {
                if ($entry['PuntosestudioCalc'] != $highestPoint) {
                    $entry['PuntosestudioCalc'] = 0;
                } else {
                    $highestPoint = 0; // Only one can have the highest point
                }

                $sql_docentes = "INSERT INTO docentes (Resolucion, cedula, Facultad, Depto, nombre, Puntosestudio, Tipoestudio, titulo, otorgadopor, fecha, categoria, puntoscategoria, puntosexper, anio, periodo, produccion_academica, tipo, ambito, medio, fechadiv, numautores, porc_eva, puntosprodasig, resolproduccion, asignado, PuntosestudioCalc) 
                                VALUES (
                                    '{$entry['Resolucion']}', 
                                    '{$entry['cedula']}', 
                                    '{$entry['Facultad']}', 
                                    '{$entry['Depto']}', 
                                    '{$entry['nombre']}', 
                                    '{$entry['Puntosestudio']}', 
                                    '{$entry['Tipoestudio']}', 
                                    '{$entry['titulo']}', 
                                    '{$entry['otorgadopor']}', 
                                    '{$entry['fecha']}', 
                                    '{$entry['categoria']}', 
                                    '{$entry['puntoscategoria']}', 
                                    '{$entry['puntosexper']}', 
                                    '{$entry['anio']}', 
                                    '{$entry['periodo']}', 
                                    NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 
                                    '{$entry['PuntosestudioCalc']}')";

               // echo "tabla docentes: ". $sql_docentes;
                if ($conn->query($sql_docentes) !== TRUE) {
                    echo "Error al insertar docente: " . $conn->error . "<br>";
                }
            }
        }

        echo "Datos de docentes insertados correctamente.";
    } else {
        echo "Error: " . $sql_resolucion . "<br>" . $conn->error;
    }

    // Cerrar conexión
    $conn->close();
}
?>
