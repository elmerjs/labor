<?php
require '../conn.php';
require '../excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// =========================================================================
// FUNCIÓN PARA SEPARAR NOMBRES Y APELLIDOS INTELIGENTEMENTE
// =========================================================================
function separarNombresApellidos($nombreCompleto) {
    // Limpiar espacios extra
    $nombreCompleto = trim(preg_replace('/\s+/', ' ', strtoupper($nombreCompleto)));
    $tokens = explode(' ', $nombreCompleto);
    
    // Conectores comunes en apellidos compuestos
    $conectores = ['DE', 'DEL', 'LA', 'LAS', 'LOS', 'SAN', 'SANTA', 'MAC', 'MC', 'VAN', 'VON', 'Y'];
    
    $tokensAgrupados = [];
    $tokenActual = '';
    
    // Agrupar conectores con la palabra que les sigue (ej. "DE LOS" + "SANTOS" = "DE LOS SANTOS")
    foreach ($tokens as $token) {
        if (in_array($token, $conectores)) {
            $tokenActual .= ($tokenActual === '' ? '' : ' ') . $token;
        } else {
            $tokensAgrupados[] = ($tokenActual === '' ? '' : $tokenActual . ' ') . $token;
            $tokenActual = '';
        }
    }
    if ($tokenActual !== '') {
        $tokensAgrupados[] = $tokenActual;
    }
    
    $cantidad = count($tokensAgrupados);
    $n1 = ''; $n2 = null; $a1 = ''; $a2 = null;
    
    // Lógica de asignación según cantidad de bloques
    if ($cantidad == 1) {
        $n1 = $tokensAgrupados[0];
    } elseif ($cantidad == 2) {
        $n1 = $tokensAgrupados[0];
        $a1 = $tokensAgrupados[1];
    } elseif ($cantidad == 3) {
        // Ejemplo: "JUAN PEREZ GOMEZ" -> N1: JUAN, A1: PEREZ, A2: GOMEZ
        $n1 = $tokensAgrupados[0];
        $a1 = $tokensAgrupados[1];
        $a2 = $tokensAgrupados[2];
    } else {
        // 4 o más: Asumimos que los dos últimos son apellidos y el resto son nombres
        $a2 = array_pop($tokensAgrupados);
        $a1 = array_pop($tokensAgrupados);
        $n1 = array_shift($tokensAgrupados);
        $n2 = implode(' ', $tokensAgrupados);
        if ($n2 === '') $n2 = null;
    }
    
    return [
        'nombre1' => $n1,
        'nombre2' => $n2,
        'apellido1' => $a1,
        'apellido2' => $a2
    ];
}
// =========================================================================

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $numero_resolucion_base = $_POST['numero_resolucion'];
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
    
    // Variables para optimizar la inserción de terceros
    $tercerosVerificados = []; // Caché en memoria para no consultar la BD repetidas veces
    $tercerosCreados = 0;
    
    // Preparar consultas para la tabla tercero (mejora el rendimiento)
    // Preparar consultas para la tabla tercero (mejora el rendimiento)
    $stmt_check_tercero = $conn->prepare("SELECT id_tercero, email FROM tercero WHERE documento_tercero = ?");
    $stmt_insert_tercero = $conn->prepare("INSERT INTO tercero (documento_tercero, nombre_completo, nombre1, nombre2, apellido1, apellido2, estado, email) VALUES (?, ?, ?, ?, ?, ?, 'ac', ?)");
    $stmt_update_tercero = $conn->prepare("UPDATE tercero SET email = ? WHERE id_tercero = ?");

    foreach ($rows as $rowIndex => $row) {
        $requiredColumns = [3, 0, 1, 4, 12, 13, 9, 10, 18]; // cedula, facultad, depto, nombre, etc.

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

        $cedula = trim((string)$row[3]);
        $nombre = mb_strtoupper(trim((string)$row[4]), 'UTF-8');
        
        // ¡IMPORTANTE! Reemplaza la 'X' por el número de columna donde está el email en tu Excel
        $email_excel = isset($row['X']) ? trim((string)$row['X']) : ''; 
        
        // ==============================================================
        // NUEVA LÓGICA: VERIFICAR, CREAR O ACTUALIZAR EMAIL EN TERCERO
        // ==============================================================
        if (!in_array($cedula, $tercerosVerificados)) {
            // Añadir al caché
            $tercerosVerificados[] = $cedula;
            
            // Comprobar en BD si existe y traer su correo actual
            $stmt_check_tercero->bind_param("s", $cedula);
            $stmt_check_tercero->execute();
            $stmt_check_tercero->store_result();
            
            if ($stmt_check_tercero->num_rows == 0) {
                // 1. NO EXISTE: Lo creamos completo
                $nombresSeparados = separarNombresApellidos($nombre);
                
                $stmt_insert_tercero->bind_param("sssssss", 
                    $cedula, 
                    $nombre, 
                    $nombresSeparados['nombre1'], 
                    $nombresSeparados['nombre2'], 
                    $nombresSeparados['apellido1'], 
                    $nombresSeparados['apellido2'],
                    $email_excel
                );
                
                if ($stmt_insert_tercero->execute()) {
                    $tercerosCreados++;
                    echo "<div style='color: #856404; margin: 5px 0; padding: 5px 10px; background-color: #fff3cd; border-left: 4px solid #ffeeba; font-size: 13px;'>
                          👤 Nuevo tercero registrado: <strong>$nombre</strong> ($cedula)</div>";
                }
            } else {
                // 2. SÍ EXISTE: Verificamos su correo
                $stmt_check_tercero->bind_result($id_tercero, $email_bd);
                $stmt_check_tercero->fetch();
                
                // Evaluamos si el de la BD NO es de unicauca, pero el del Excel SÍ es de unicauca
                $tiene_correo_institucional_bd = (strpos((string)$email_bd, '@unicauca.edu.co') !== false);
                $trae_correo_institucional_excel = (strpos($email_excel, '@unicauca.edu.co') !== false);
                
                if (!$tiene_correo_institucional_bd && $trae_correo_institucional_excel) {
                    $stmt_update_tercero->bind_param("si", $email_excel, $id_tercero);
                    if ($stmt_update_tercero->execute()) {
                        echo "<div style='color: #0c5460; margin: 5px 0; padding: 5px 10px; background-color: #d1ecf1; border-left: 4px solid #bee5eb; font-size: 13px;'>
                              📧 Correo Unicauca actualizado en Terceros para: <strong>$nombre</strong></div>";
                    }
                }
            }
            $stmt_check_tercero->free_result();
        }
        // ==============================================================
        $facultad = $row[0];
        $depto = $row[1];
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
            $contador_planta++; 
            
            $sql_resolucion = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) 
                      VALUES ('$numero_resolucion_individual', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";
            
            if ($conn->query($sql_resolucion) === TRUE) {
                $resolucion_id = $conn->insert_id;
                if ($contador_planta == 1) {
                        echo "ID_RESOLUCION_CREADA: " . $resolucion_id . "\n"; // <-- AGREGADO
                    }
                echo "<div style='color: green; margin: 10px 0; padding: 10px; background-color: #f0f8f0; border-left: 4px solid #4CAF50;'>
                      ✓ Resolución <strong>$numero_resolucion_individual</strong> (ID: $resolucion_id) creada para el profesor <strong>$nombre</strong> (Cédula: $cedula)</div>";
                
                $perfil_sql = ($perfil !== null) ? "'" . $conn->real_escape_string($perfil) . "'" : "NULL";
                
                $sql_docentes = "INSERT INTO docentes (Resolucion, cedula, Facultad, Depto, nombre, Puntosestudio, puntosestudiop, titulo, categoria, puntoscategoria, puntosexper, anio, periodo, produccion_academica, puntosprodasig, asignado, perfil) 
                                VALUES ('$resolucion_id', '$cedula', '$facultad', '$depto', '$nombre', '$puntosEstudio', '$puntosestudiop', '$titulo', '$categoria', '$puntosCategoria', '$puntosExperiencia', '$anio', '$periodo', '$produccion', '$puntos_produccion', '$total', $perfil_sql)";

                if ($conn->query($sql_docentes) !== TRUE) {
                    echo "<div style='color: red; margin: 10px 0; padding: 10px; background-color: #ffe6e6; border-left: 4px solid #f44336;'>
                          ✗ Error al insertar docente $nombre: " . $conn->error . "</div>";
                }
            }
        } else {
            // Para Ocasionales y Catedra
            if (!isset($docentesData[$cedula])) {
                $docentesData[$cedula] = [];
            }
            $docentesData[$cedula][] = [
                'Resolucion' => null,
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

    // Cerrar statements de tercero
    $stmt_check_tercero->close();
    $stmt_insert_tercero->close();
    $stmt_update_tercero->close();
    // Para Ocasionales y Catedra: crear una sola resolución e insertar todos los docentes
    if ($Vinculacion !== "Planta" && !empty($docentesData)) {
        $sql_resolucion = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) 
                          VALUES ('$numero_resolucion_base', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";
        
        if ($conn->query($sql_resolucion) === TRUE) {
            $resolucion_id = $conn->insert_id;
            echo "ID_RESOLUCION_CREADA: " . $resolucion_id . "\n"; // <-- AGREGADO

            echo "<div style='color: green; margin: 10px 0; padding: 10px; background-color: #f0f8f0; border-left: 4px solid #4CAF50;'>
                  ✓ Resolución <strong>$numero_resolucion_base</strong> creada exitosamente (ID: $resolucion_id)</div>";

            $total_docentes = 0;
            $total_con_perfil = 0;
            foreach ($docentesData as $cedula => $data) {
                foreach ($data as &$entry) {
                    $entry['Resolucion'] = $resolucion_id;

                    $perfil_sql = ($entry['perfil'] !== null) ? "'" . $conn->real_escape_string($entry['perfil']) . "'" : "NULL";
                    if ($entry['perfil'] !== null) $total_con_perfil++;

                    $sql_docentes = "INSERT INTO docentes (Resolucion, cedula, Facultad, Depto, nombre, Puntosestudio, puntosestudiop, titulo, categoria, puntoscategoria, puntosexper, anio, periodo, produccion_academica, puntosprodasig, asignado, perfil) 
                                    VALUES ('{$entry['Resolucion']}', '{$entry['cedula']}', '{$entry['Facultad']}', '{$entry['Depto']}', '{$entry['nombre']}', '{$entry['Puntosestudio']}', '{$entry['puntosestudiop']}', '{$entry['titulo']}', '{$entry['categoria']}', '{$entry['puntoscategoria']}', '{$entry['puntosexper']}', '{$entry['anio']}', '{$entry['periodo']}', '{$entry['produccion']}', '{$entry['puntosproduccion']}', '{$entry['total']}', $perfil_sql)";

                    if ($conn->query($sql_docentes) !== TRUE) {
                        echo "<div style='color: red; margin: 10px 0; padding: 10px; background-color: #ffe6e6; border-left: 4px solid #f44336;'>
                              ✗ Error al insertar docente {$entry['nombre']}: " . $conn->error . "</div>";
                    } else {
                        $total_docentes++;
                    }
                }
            }
        }
    }

    // Resumen final
    echo "<div style='margin: 20px 0; padding: 15px; background-color: #f5f5f5; border-left: 4px solid #9E9E9E;'>
          <h3 style='margin-top: 0; color: #333;'>📊 Resumen del Proceso</h3>";
    
    // Añadimos el contador de la tabla Terceros
    if ($tercerosCreados > 0) {
        echo "<p style='color: #856404;'><strong>Nuevos registros en Terceros:</strong> $tercerosCreados</p>";
    }
    
    if ($Vinculacion === "Planta") {
        echo "<p><strong>Tipo:</strong> Planta (resoluciones individuales por profesor)</p>";
        echo "<p><strong>Total de resoluciones creadas:</strong> $contador_planta</p>";
    } else {
        echo "<p><strong>Tipo:</strong> $Vinculacion (una resolución para todos los profesores)</p>";
        if (isset($total_docentes)) echo "<p><strong>Total de docentes procesados:</strong> $total_docentes</p>";
    }
    echo "</div>";

    $conn->close();
}
?>