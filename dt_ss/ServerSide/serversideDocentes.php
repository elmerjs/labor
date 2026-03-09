<?php
// ServerSide/serversideDocentes.php
require '../../conn.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$draw = $_POST['draw'];
$start = (int)$_POST['start'];
$length = (int)$_POST['length'];
$searchValue = $_POST['search']['value'];

try {
    // Total de docentes únicos sin filtro
    $totalResult = mysqli_query($conn, "SELECT COUNT(DISTINCT cedula) as total FROM docentes");
    $totalRecords = mysqli_fetch_assoc($totalResult)['total'];

    // Consulta base: nombre y email vienen de tercero (INNER JOIN)
    $sqlBase = "SELECT d.cedula, t.nombre_completo AS nombre, t.email, d.Facultad, d.Depto
                FROM docentes d
                INNER JOIN tercero t ON d.cedula = t.documento_tercero";

    // Filtro de búsqueda
    $where = "";
    if (!empty($searchValue)) {
        $searchValue = mysqli_real_escape_string($conn, $searchValue);
        $where = " WHERE t.nombre_completo LIKE '%$searchValue%' 
                   OR d.cedula LIKE '%$searchValue%' 
                   OR t.email LIKE '%$searchValue%' 
                   OR d.Facultad LIKE '%$searchValue%' 
                   OR d.Depto LIKE '%$searchValue%'";
    }

    // Total filtrado
    $sqlCountFiltered = "SELECT COUNT(DISTINCT d.cedula) as total
                         FROM docentes d
                         INNER JOIN tercero t ON d.cedula = t.documento_tercero" . $where;
    $countResult = mysqli_query($conn, $sqlCountFiltered);
    $filteredRecords = mysqli_fetch_assoc($countResult)['total'];

    // Ordenamiento
    $orderColumnIndex = (int)$_POST['order'][0]['column'];
    $orderDir = $_POST['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';
    $columnsMap = ['d.cedula', 't.nombre_completo', 't.email', 'd.Facultad', 'd.Depto'];
    $orderBy = " ORDER BY " . $columnsMap[$orderColumnIndex] . " " . $orderDir;

    // Agrupación y paginación
    $groupBy = " GROUP BY d.cedula";
    $limit = " LIMIT $start, $length";

    $sql = $sqlBase . $where . $groupBy . $orderBy . $limit;
    $result = mysqli_query($conn, $sql);

    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = [
            'cedula'     => $row['cedula'],
            'nombre'     => $row['nombre'],
            'email'      => $row['email'] ?? '',
            'facultad'   => $row['Facultad'],
            'departamento' => $row['Depto']
        ];
    }

    $response = [
        "draw"            => intval($draw),
        "recordsTotal"    => intval($totalRecords),
        "recordsFiltered" => intval($filteredRecords),
        "data"            => $data
    ];

    header('Content-Type: application/json');
    echo json_encode($response);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(["error" => "Error en el servidor: " . $e->getMessage()]);
}
?>