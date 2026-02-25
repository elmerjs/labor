<?php
require '../conn.php';
require '../excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $numero_resolucion_base = $_POST['numero_resolucion']; // Este será el número base para Planta
    $Fecha_resolucion = $_POST['Fecha_resolucion'];
    $Vicerrector = $_POST['Vicerrector'];
    $Reviso = $_POST['Reviso'];
    $Elaboro = $_POST['Elaboro'];
    $Vinculacion = $_POST['Vinculacion'];
    $Periodo = $_POST['Periodo'];
    $Vigencia = $_POST['Vigencia'];
    $Encargo = $_POST['Encargo'];
    $file = $_FILES['file']['tmp_name'];

    // Procesar el archivo Excel
    $spreadsheet = IOFactory::load($file);
    $worksheet = $spreadsheet->getActiveSheet();
    $rows = $worksheet->toArray();

    // Obtener encabezados y buscar índice de 'perfil'
    $headers = array_map('strtolower', array_map('trim', $rows[0]));
    $perfilIndex = array_search('perfil', $headers);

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
    $contador_planta = 0;
    
    foreach ($rows as $rowIndex => $row) {
        // Definimos las columnas que son OBLIGATORIAS
        $requiredColumns = [
            3,  // cedula
            0,  // facultad
            1,  // depto
            4,  // nombre
            12, // categoria
            13, // puntosCategoria
            9,  // anio
            10, // periodo
            18, // total
        ];

        $missingRequiredColumns = [];
        foreach ($requiredColumns as $index) {
            if (!isset($row[$index]) || $row[$index] === NULL || trim((string)$row[$index]) === '') {
                $missingRequiredColumns[] = $index;
            }
        }

        if (!empty($missingRequiredColumns)) {
            echo "Faltan datos en la fila " . ($rowIndex + 1) . " del archivo Excel en las columnas: " . implode(', ', $missingRequiredColumns) . ".<br>";
            continue;
        }

        $cedula = $row[3];
        $facultad = $row[0];
        $depto = $row[1];
        $nombre = $row[4];
        $puntosEstudio = isset($row[14]) ? $row[14] : 0;
        $puntosestudiop = isset($row[15]) ? $row[15] : 0;
        $titulo = isset($row[7]) ? $row[7] : '';
        $categoria = preg_replace('/^Categoría\s*/', '', $row[12]);
        $puntosCategoria = $row[13];
        $puntosExperiencia = isset($row[16]) ? $row[16] : 0;
        $anio = $row[9];
        $periodo = $row[10];
        $produccion = isset($row[6]) ? $row[6] : '';
        $puntos_produccion = isset($row[17]) ? $row[17] : 0;
        $total = $row[18];
        
        // Obtener valor de perfil si existe la columna
        $perfil = null;
        if ($perfilIndex !== false && isset($row[$perfilIndex])) {
            $perfil_valor = trim((string)$row[$perfilIndex]);
            if ($perfil_valor !== '' && $perfil_valor !== null) {
                $perfil = $perfil_valor;
            }
        }

        // PARA PLANTA: Crear una resolución por cada profesor
        if ($Vinculacion === "Planta") {
            $numero_actual = (int)$numero_resolucion_base + $contador_planta;
            $numero_resolucion_individual = str_pad($numero_actual, 3, '0', STR_PAD_LEFT);

           $contador_planta++; // Incrementamos para el siguiente profesor            
            // Crear número de resolución único para cada profesor
           $sql_resolucion = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) 
                      VALUES ('$numero_resolucion_individual', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";
            
       
            
            if ($conn->query($sql_resolucion) === TRUE) {
                $resolucion_id = $conn->insert_id;
                echo "<div style='color: green; margin: 10px 0; padding: 10px; background-color: #f0f8f0; border-left: 4px solid #4CAF50;'>
                      ✓ Resolución <strong>$numero_resolucion_individual</strong> (ID: $resolucion_id) creada para el profesor <strong>$nombre</strong> (Cédula: $cedula)</div>";
                
                // Insertar el docente en la tabla docentes
                $nombre_upper = mb_strtoupper($nombre, 'UTF-8');
                
                // Preparar el valor de perfil para SQL
                $perfil_sql = ($perfil !== null) ? "'" . $conn->real_escape_string($perfil) . "'" : "NULL";
                
                $sql_docentes = "INSERT INTO docentes (Resolucion, cedula, Facultad, Depto, nombre, Puntosestudio, puntosestudiop, titulo, categoria, puntoscategoria, puntosexper, anio, periodo, produccion_academica, puntosprodasig, asignado, perfil) 
                                VALUES (
                                    '$resolucion_id', 
                                    '$cedula', 
                                    '$facultad', 
                                    '$depto', 
                                    '$nombre_upper', 
                                    '$puntosEstudio', 
                                    '$puntosestudiop',
                                    '$titulo', 
                                    '$categoria', 
                                    '$puntosCategoria', 
                                    '$puntosExperiencia', 
                                    '$anio', 
                                    '$periodo', 
                                    '$produccion',
                                    '$puntos_produccion',
                                    '$total',
                                    $perfil_sql)";

                if ($conn->query($sql_docentes) !== TRUE) {
                    echo "<div style='color: red; margin: 10px 0; padding: 10px; background-color: #ffe6e6; border-left: 4px solid #f44336;'>
                          ✗ Error al insertar docente $nombre: " . $conn->error . "</div>";
                } else {
                    $perfil_msg = ($perfil !== null) ? " (Perfil: $perfil)" : "";
                    echo "<div style='color: blue; margin: 10px 0; padding: 10px; background-color: #e6f7ff; border-left: 4px solid #2196F3;'>
                          ✓ Docente <strong>$nombre</strong> insertado correctamente en la resolución $resolucion_id.$perfil_msg</div>";
                }
            } else {
                echo "<div style='color: red; margin: 10px 0; padding: 10px; background-color: #ffe6e6; border-left: 4px solid #f44336;'>
                      ✗ Error al crear resolución para $nombre: " . $conn->error . "</div>";
            }
        } else {
            // Para Ocasionales y Catedra: mantener el comportamiento actual
            if (!isset($docentesData[$cedula])) {
                $docentesData[$cedula] = [];
            }

            $docentesData[$cedula][] = [
                'Resolucion' => null, // Se asignará después
                'cedula' => $cedula,
                'Facultad' => $facultad,
                'Depto' => $depto,
                'nombre' => $nombre,
                'Puntosestudio' => $puntosEstudio,
                'titulo' => $titulo,
                'categoria' => $categoria,
                'puntoscategoria' => $puntosCategoria,
                'puntosexper' => $puntosExperiencia,
                'anio' => $anio,
                'periodo' => $periodo,
                'produccion' => $produccion,
                'puntosproduccion' => $puntos_produccion,
                'puntosestudiop' => $puntosestudiop,
                'total' => $total,
                'perfil' => $perfil
            ];
        }
    }

    // Para Ocasionales y Catedra: crear una sola resolución e insertar todos los docentes
    if ($Vinculacion !== "Planta" && !empty($docentesData)) {
        // Insertar datos en la tabla de resolución
        $sql_resolucion = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) 
                          VALUES ('$numero_resolucion_base', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";
        
        if ($conn->query($sql_resolucion) === TRUE) {
            $resolucion_id = $conn->insert_id;
            echo "<div style='color: green; margin: 10px 0; padding: 10px; background-color: #f0f8f0; border-left: 4px solid #4CAF50;'>
                  ✓ Resolución <strong>$numero_resolucion_base</strong> creada exitosamente (ID: $resolucion_id)</div>";

            $total_docentes = 0;
            $total_con_perfil = 0;
            foreach ($docentesData as $cedula => $data) {
                foreach ($data as &$entry) {
                    $entry['nombre'] = mb_strtoupper($entry['nombre'], 'UTF-8');
                    $entry['Resolucion'] = $resolucion_id;

                    // Preparar el valor de perfil para SQL
                    $perfil_sql = ($entry['perfil'] !== null) 
                        ? "'" . $conn->real_escape_string($entry['perfil']) . "'" 
                        : "NULL";
                    
                    if ($entry['perfil'] !== null) {
                        $total_con_perfil++;
                    }

                    $sql_docentes = "INSERT INTO docentes (Resolucion, cedula, Facultad, Depto, nombre, Puntosestudio, puntosestudiop, titulo, categoria, puntoscategoria, puntosexper, anio, periodo, produccion_academica, puntosprodasig, asignado, perfil) 
                                    VALUES (
                                        '{$entry['Resolucion']}', 
                                        '{$entry['cedula']}', 
                                        '{$entry['Facultad']}', 
                                        '{$entry['Depto']}', 
                                        '{$entry['nombre']}', 
                                        '{$entry['Puntosestudio']}', 
                                        '{$entry['puntosestudiop']}',
                                        '{$entry['titulo']}', 
                                        '{$entry['categoria']}', 
                                        '{$entry['puntoscategoria']}', 
                                        '{$entry['puntosexper']}', 
                                        '{$entry['anio']}', 
                                        '{$entry['periodo']}', 
                                        '{$entry['produccion']}',
                                        '{$entry['puntosproduccion']}',
                                        '{$entry['total']}',
                                        $perfil_sql)";

                    if ($conn->query($sql_docentes) !== TRUE) {
                        echo "<div style='color: red; margin: 10px 0; padding: 10px; background-color: #ffe6e6; border-left: 4px solid #f44336;'>
                              ✗ Error al insertar docente {$entry['nombre']}: " . $conn->error . "</div>";
                    } else {
                        $total_docentes++;
                    }
                }
            }
            
            $perfil_info = "";
            if ($total_con_perfil > 0) {
                $perfil_info = " ($total_con_perfil con información de perfil)";
            }
            
            echo "<div style='color: green; margin: 10px 0; padding: 10px; background-color: #f0f8f0; border-left: 4px solid #4CAF50;'>
                  ✓ Datos de <strong>$total_docentes docentes</strong>$perfil_info insertados correctamente en la resolución $resolucion_id.</div>";
            
            // Información sobre la columna de perfil
            if ($perfilIndex === false) {
                echo "<div style='color: orange; margin: 10px 0; padding: 10px; background-color: #fff8e1; border-left: 4px solid #FF9800;'>
                  ℹ️ El archivo no contiene la columna 'perfil'. Todos los registros se insertaron con perfil NULL.</div>";
            } else {
                echo "<div style='color: blue; margin: 10px 0; padding: 10px; background-color: #e6f7ff; border-left: 4px solid #2196F3;'>
                  ℹ️ Se procesó la columna 'perfil'. $total_con_perfil docentes tienen información de perfil.</div>";
            }
        } else {
            echo "<div style='color: red; margin: 10px 0; padding: 10px; background-color: #ffe6e6; border-left: 4px solid #f44336;'>
                  ✗ Error al crear resolución: " . $conn->error . "</div>";
        }
    }

    // Resumen final
    echo "<div style='margin: 20px 0; padding: 15px; background-color: #f5f5f5; border-left: 4px solid #9E9E9E;'>
          <h3 style='margin-top: 0; color: #333;'>📊 Resumen del Proceso</h3>";
    
    if ($Vinculacion === "Planta") {
        echo "<p><strong>Tipo:</strong> Planta (resoluciones individuales por profesor)</p>";
        echo "<p><strong>Total de resoluciones creadas:</strong> $contador_planta</p>";
        if ($contador_planta > 0) {
            echo "<p><strong>Formato de numeración:</strong> $numero_resolucion_base-001, $numero_resolucion_base-002, etc.</p>";
        }
    } else {
        echo "<p><strong>Tipo:</strong> $Vinculacion (una resolución para todos los profesores)</p>";
        echo "<p><strong>Número de resolución:</strong> $numero_resolucion_base</p>";
        if (isset($total_docentes)) {
            echo "<p><strong>Total de docentes procesados:</strong> $total_docentes</p>";
        }
        if (isset($total_con_perfil)) {
            echo "<p><strong>Docentes con perfil:</strong> $total_con_perfil</p>";
        }
    }
    
    echo "<p><strong>Periodo:</strong> $Periodo</p>";
    echo "<p><strong>Vigencia:</strong> $Vigencia</p>";
    echo "<p><strong>Campo 'perfil':</strong> " . ($perfilIndex !== false ? "Encontrado en el archivo" : "No encontrado en el archivo") . "</p>";
    echo "</div>";

    // Cerrar conexión
    $conn->close();
}
?>