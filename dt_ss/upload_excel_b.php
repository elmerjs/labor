<?php
require '../conn.php';
require '../excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// =========================================================================
// FUNCIÓN PARA SEPARAR NOMBRES Y APELLIDOS INTELIGENTEMENTE (sin cambios)
// =========================================================================
function separarNombresApellidos($nombreCompleto) {
    $nombreCompleto = trim(preg_replace('/\s+/', ' ', strtoupper($nombreCompleto)));
    $tokens = explode(' ', $nombreCompleto);
    $conectores = ['DE', 'DEL', 'LA', 'LAS', 'LOS', 'SAN', 'SANTA', 'MAC', 'MC', 'VAN', 'VON', 'Y'];
    $tokensAgrupados = [];
    $tokenActual = '';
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
    if ($cantidad == 1) {
        $n1 = $tokensAgrupados[0];
    } elseif ($cantidad == 2) {
        $n1 = $tokensAgrupados[0];
        $a1 = $tokensAgrupados[1];
    } elseif ($cantidad == 3) {
        $n1 = $tokensAgrupados[0];
        $a1 = $tokensAgrupados[1];
        $a2 = $tokensAgrupados[2];
    } else {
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

    // Procesar Excel
    $spreadsheet = IOFactory::load($file);
    $worksheet = $spreadsheet->getActiveSheet();
    $rows = $worksheet->toArray();
    $headers = array_map('strtolower', array_map('trim', $rows[0]));
    $perfilIndex = array_search('perfil', $headers);
    array_shift($rows); // quitar encabezados

    $docentesData = [];
    $contador_planta = 0;
    
    // Cachés para no consultar repetidamente
    $tercerosVerificados = [];      // cédulas ya procesadas en puntos
    $tercerosCreados = 0;
    
    // Preparar consultas para puntos.tercero
    $stmt_check_tercero = $conn->prepare("SELECT id_tercero, email FROM tercero WHERE documento_tercero = ?");
    $stmt_insert_tercero = $conn->prepare("INSERT INTO tercero (documento_tercero, nombre_completo, nombre1, nombre2, apellido1, apellido2, estado, email) VALUES (?, ?, ?, ?, ?, ?, 'ac', ?)");
    $stmt_update_tercero = $conn->prepare("UPDATE tercero SET email = ? WHERE id_tercero = ?");
    
    // Preparar consulta a la base contratacion_temporales (mismo servidor)
    $stmt_fallback_email = $conn->prepare("SELECT email FROM contratacion_temporales.tercero WHERE documento_tercero = ?");
    if (!$stmt_fallback_email) {
        // Si la consulta falla, puede que la base no exista; manejamos silenciosamente
        error_log("Error preparando fallback email: " . $conn->error);
        $stmt_fallback_email = null;
    }

    foreach ($rows as $rowIndex => $row) {
        // Validar columnas requeridas (igual que antes)
        $requiredColumns = [3, 0, 1, 4, 12, 13, 9, 10, 18];
        $missing = [];
        foreach ($requiredColumns as $idx) {
            if (!isset($row[$idx]) || trim((string)$row[$idx]) === '') {
                $missing[] = $idx;
            }
        }
        if (!empty($missing)) {
            echo "Faltan datos en fila " . ($rowIndex+1) . " columnas: " . implode(', ', $missing) . ".<br>";
            continue;
        }

        $cedula = trim((string)$row[3]);
        $nombre = mb_strtoupper(trim((string)$row[4]), 'UTF-8');
        
        // --- NUEVA LÓGICA: Obtener email desde contratacion_temporales (si existe) ---
        $email_fallback = null;
        if ($stmt_fallback_email) {
            $stmt_fallback_email->bind_param("s", $cedula);
            $stmt_fallback_email->execute();
            $stmt_fallback_email->bind_result($email_temp);
            if ($stmt_fallback_email->fetch()) {
                $email_fallback = trim($email_temp);
            }
            $stmt_fallback_email->free_result();
        }
        // Si no se encontró, $email_fallback queda null (se insertará vacío)
        $email_para_insertar = $email_fallback ?? '';
        // -------------------------------------------------------------------------

        // Verificar si ya procesamos esta cédula en esta ejecución
        if (!in_array($cedula, $tercerosVerificados)) {
            $tercerosVerificados[] = $cedula;
            
            // Consultar en puntos.tercero
            $stmt_check_tercero->bind_param("s", $cedula);
            $stmt_check_tercero->execute();
            $stmt_check_tercero->store_result();
            
            if ($stmt_check_tercero->num_rows == 0) {
                // 1. NO EXISTE en puntos → Insertar nuevo tercero con email de fallback
                $nombresSeparados = separarNombresApellidos($nombre);
                
                $stmt_insert_tercero->bind_param("sssssss", 
                    $cedula,
                    $nombre,
                    $nombresSeparados['nombre1'],
                    $nombresSeparados['nombre2'],
                    $nombresSeparados['apellido1'],
                    $nombresSeparados['apellido2'],
                    $email_para_insertar
                );
                if ($stmt_insert_tercero->execute()) {
                    $tercerosCreados++;
                    if (!empty($email_para_insertar)) {
                        echo "<div style='color: #856404; margin: 5px 0; padding: 5px 10px; background-color: #fff3cd; border-left: 4px solid #ffeeba; font-size: 13px;'>
                              👤 Nuevo tercero registrado con email recuperado: <strong>$nombre</strong> ($cedula) → $email_para_insertar</div>";
                    } else {
                        echo "<div style='color: #856404; margin: 5px 0; padding: 5px 10px; background-color: #fff3cd; border-left: 4px solid #ffeeba; font-size: 13px;'>
                              👤 Nuevo tercero registrado (sin email): <strong>$nombre</strong> ($cedula)</div>";
                    }
                } else {
                    echo "<div style='color: red; margin: 5px 0; padding: 5px 10px; background-color: #ffe6e6; border-left: 4px solid #f44336; font-size: 13px;'>
                          ✗ Error al insertar tercero $nombre: " . $conn->error . "</div>";
                }
            } else {
                // 2. YA EXISTE en puntos → evaluar si debemos actualizar su email
                $stmt_check_tercero->bind_result($id_tercero, $email_bd);
                $stmt_check_tercero->fetch();
                
                $email_bd_actual = trim((string)$email_bd);
                $tiene_correo_institucional = (strpos($email_bd_actual, '@unicauca.edu.co') !== false);
                
                // Condición para actualizar: 
                // - Si el email actual está vacío O no es institucional
                // - Y además tenemos un email de fallback (no vacío)
                if ( (empty($email_bd_actual) || !$tiene_correo_institucional) && !empty($email_fallback) ) {
                    $stmt_update_tercero->bind_param("si", $email_fallback, $id_tercero);
                    if ($stmt_update_tercero->execute()) {
                        echo "<div style='color: #0c5460; margin: 5px 0; padding: 5px 10px; background-color: #d1ecf1; border-left: 4px solid #bee5eb; font-size: 13px;'>
                              📧 Correo actualizado desde contratacion_temporales para <strong>$nombre</strong>: $email_fallback</div>";
                    }
                }
            }
            $stmt_check_tercero->free_result();
        } // fin if (!in_array)

        // ==============================================================
        // El resto del código (extraer datos de la fila y preparar inserción en docentes) sigue igual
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
            if ($perfil_valor !== '') {
                $perfil = $perfil_valor;
            }
        }

        // PARA PLANTA
        if ($Vinculacion === "Planta") {
            $numero_actual = (int)$numero_resolucion_base + $contador_planta;
            $numero_resolucion_individual = str_pad($numero_actual, 3, '0', STR_PAD_LEFT);
            $contador_planta++;
            
            $sql_resolucion = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) 
                              VALUES ('$numero_resolucion_individual', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";
            if ($conn->query($sql_resolucion) === TRUE) {
                $resolucion_id = $conn->insert_id;
                if ($contador_planta == 1) {
                    echo "ID_RESOLUCION_CREADA: " . $resolucion_id . "\n";
                }
                echo "<div style='color: green; margin: 10px 0; padding: 10px; background-color: #f0f8f0; border-left: 4px solid #4CAF50;'>
                      ✓ Resolución <strong>$numero_resolucion_individual</strong> (ID: $resolucion_id) creada para <strong>$nombre</strong> (Cédula: $cedula)</div>";
                
                $perfil_sql = ($perfil !== null) ? "'" . $conn->real_escape_string($perfil) . "'" : "NULL";
                $sql_docentes = "INSERT INTO docentes (Resolucion, cedula, Facultad, Depto, nombre, Puntosestudio, puntosestudiop, titulo, categoria, puntoscategoria, puntosexper, anio, periodo, produccion_academica, puntosprodasig, asignado, perfil) 
                                VALUES ('$resolucion_id', '$cedula', '$facultad', '$depto', '$nombre', '$puntosEstudio', '$puntosestudiop', '$titulo', '$categoria', '$puntosCategoria', '$puntosExperiencia', '$anio', '$periodo', '$produccion', '$puntos_produccion', '$total', $perfil_sql)";
                if ($conn->query($sql_docentes) !== TRUE) {
                    echo "<div style='color: red; margin: 10px 0; padding: 10px; background-color: #ffe6e6; border-left: 4px solid #f44336;'>
                          ✗ Error al insertar docente $nombre: " . $conn->error . "</div>";
                }
            }
        } else {
            // Para Ocasionales y Cátedra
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
    } // fin foreach rows

    // Cerrar statements de terceros
    $stmt_check_tercero->close();
    $stmt_insert_tercero->close();
    $stmt_update_tercero->close();
    if ($stmt_fallback_email) $stmt_fallback_email->close();

    // Procesar Ocasionales y Cátedra (una sola resolución)
    if ($Vinculacion !== "Planta" && !empty($docentesData)) {
        $sql_resolucion = "INSERT INTO resolucion (numero_resolucion, Fecha_resolucion, Vicerrector, Reviso, Elaboro, Vinculacion, Periodo, Vigencia, Encargo) 
                          VALUES ('$numero_resolucion_base', '$Fecha_resolucion', '$Vicerrector', '$Reviso', '$Elaboro', '$Vinculacion', '$Periodo', '$Vigencia', '$Encargo')";
        if ($conn->query($sql_resolucion) === TRUE) {
            $resolucion_id = $conn->insert_id;
            echo "ID_RESOLUCION_CREADA: " . $resolucion_id . "\n";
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
    if ($tercerosCreados > 0) {
        echo "<p style='color: #856404;'><strong>Nuevos registros en Terceros:</strong> $tercerosCreados</p>";
    }
    if ($Vinculacion === "Planta") {
        echo "<p><strong>Tipo:</strong> Planta</p>";
        echo "<p><strong>Total resoluciones creadas:</strong> $contador_planta</p>";
    } else {
        echo "<p><strong>Tipo:</strong> $Vinculacion</p>";
        if (isset($total_docentes)) echo "<p><strong>Total docentes procesados:</strong> $total_docentes</p>";
    }
    echo "</div>";

    $conn->close();
}
?>