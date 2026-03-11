<?php
// Archivo: dt_ss/get_dashboard_data.php
require './../conn.php';

if (isset($_POST['id_res'])) {
    $id_res = intval($_POST['id_res']);

    // 1. Docentes de ESA resolución
    $sql_doc = "SELECT COUNT(id) as total FROM docentes WHERE Resolucion = $id_res";
    $total_doc = $conn->query($sql_doc)->fetch_assoc()['total'] ?? 0;

    // 2. Avisos pendientes de ESA resolución
    $sql_pend = "SELECT COUNT(id) as total FROM docentes WHERE Resolucion = $id_res AND (notificado = 0 OR notificado IS NULL)";
    $total_pend = $conn->query($sql_pend)->fetch_assoc()['total'] ?? 0;

    // 3. Gráfico Facultades
    // 3. Gráfico Facultades
    $facultades = ['labels' => [], 'data' => []];
    $sql_fac = "SELECT Facultad, COUNT(id) as cantidad FROM docentes WHERE Resolucion = $id_res GROUP BY Facultad ORDER BY cantidad DESC";
    $res_fac = $conn->query($sql_fac);
    if($res_fac) {
        while($row = $res_fac->fetch_assoc()){
            $fac = $row['Facultad'];
            // Traductor de nombres largos a etiquetas cortas
            if (stripos($fac, 'Agrarias') !== false) $nombre_limpio = 'Agrarias';
            elseif (stripos($fac, 'Salud') !== false) $nombre_limpio = 'Salud';
            elseif (stripos($fac, 'Contables') !== false) $nombre_limpio = 'fccea';
            elseif (stripos($fac, 'Humanas') !== false) $nombre_limpio = 'C. Humanas';
            elseif (stripos($fac, 'Naturales') !== false || stripos($fac, 'Exactas') !== false) $nombre_limpio = 'Facned';
            elseif (stripos($fac, 'Derecho') !== false) $nombre_limpio = 'Derecho';
            elseif (stripos($fac, 'Civil') !== false) $nombre_limpio = 'Ing. Civil';
            elseif (stripos($fac, 'Electrón') !== false || stripos($fac, 'Electron') !== false) $nombre_limpio = 'Fiet';
            elseif (stripos($fac, 'Artes') !== false) $nombre_limpio = 'Artes';
            else $nombre_limpio = trim(str_replace('Facultad de ', '', $fac));

            $facultades['labels'][] = $nombre_limpio;
            $facultades['data'][] = $row['cantidad'];
        }
    }

    // 4. Gráfico Departamentos (Top 8 para no saturar el gráfico)
    $departamentos = ['labels' => [], 'data' => []];
    $sql_dep = "SELECT Depto, COUNT(id) as cantidad FROM docentes WHERE Resolucion = $id_res GROUP BY Depto ORDER BY cantidad DESC LIMIT 8";
    $res_dep = $conn->query($sql_dep);
    if($res_dep) {
        while($row = $res_dep->fetch_assoc()){
            $departamentos['labels'][] = $row['Depto']; // Acortar nombres largos
            $departamentos['data'][] = $row['cantidad'];
        }
    }
    // ==========================================
    // NUEVO: OBTENER LISTA DETALLADA DE DOCENTES
    // ==========================================
    $lista_docentes = [];
    $sql_lista = "SELECT d.cedula, d.nombre, d.Facultad, d.Depto, d.categoria, d.Puntosestudio, d.puntosestudiop, d.puntosexper, d.puntosprodasig, d.puntoscategoria, d.asignado, d.notificado, t.email 
                  FROM docentes d
                  LEFT JOIN tercero t ON d.cedula = t.documento_tercero
                  WHERE d.Resolucion = $id_res 
                  ORDER BY d.nombre ASC";
    $res_lista = $conn->query($sql_lista);
    
    if($res_lista) {
        while($row_doc = $res_lista->fetch_assoc()){
            $lista_docentes[] = $row_doc;
        }
    }
    echo json_encode([
        'success' => true,
        'docentes' => $total_doc,
        'pendientes' => $total_pend,
        'facultades' => $facultades,
        'departamentos' => $departamentos,
        'lista_docentes' => $lista_docentes
    ]);
}
?>