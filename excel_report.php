<?php
// Incluir la librería PHPSpreadsheet
require 'conn.php';
require 'excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

// Obtener los valores de los filtros del formulario (si los hay)
$resolucion = $_GET['id'] ?? '2';

// Definir la consulta SQL
/*$sql = "SELECT 
    docentes.Facultad, 
    docentes.Depto, 
    cedula, 
    nombre, 
    SUM(CASE WHEN Tipoestudio = 'Pregrado' THEN PuntosestudioCalc ELSE 0 END) AS puntos_est_pre,
    SUM(CASE WHEN Tipoestudio IN ('Especialización','Especialización en medicina humana y odontología','Maestría','Doctorado') THEN PuntosestudioCalc ELSE 0 END) AS puntos_est_pos,
    puntosexper,
    categoria as categsola,
    SUM(COALESCE(puntosprodasig, 0)) AS puntos_est_prod,
    CONCAT(categoria, '=', puntosexper) as categ,
    CASE WHEN PuntosestudioCalc IS NOT NULL THEN GROUP_CONCAT(Tipoestudio, ' ',titulo,' Otorgado por ',otorgadopor,' ',IFNULL(fecha, '-'),' Ptos: ',PuntosestudioCalc,  '\n' SEPARATOR '') END as titu,
    SUM(PuntosestudioCalc) + puntosexper + SUM(COALESCE(puntosprodasig, 0)) as total
FROM 
    docentes 
WHERE  
    docentes.Resolucion = '$resolucion' 
GROUP BY 
    cedula, 
    puntosexper,
    categoria 
ORDER BY 
    Facultad, 
    Depto";
*/

$sql ="
SELECT 
    docentes.Facultad, 
    docentes.Depto, 
    docentes.cedula, 
    docentes.nombre, 
   /* SUM(CASE WHEN docentes.Tipoestudio = 'Pregrado' THEN docentes.PuntosestudioCalc ELSE 0 END) AS puntos_est_pre,*/
      docentes.Puntosestudio AS puntos_est_pre,

      docentes.puntosestudiop as puntos_est_pos,

    docentes.puntosexper,
    docentes.categoria as categsola,
    SUM(COALESCE(docentes.puntosprodasig, 0)) AS puntos_est_prod,
     docentes.puntoscategoria as categ,
    titulo as titu,
    produccion_academica,
     docentes.asignado AS total,
    docentes.email
FROM 
    puntos.docentes

WHERE  
    puntos.docentes.Resolucion = '$resolucion'
GROUP BY 
    docentes.cedula, 
    docentes.puntosexper,
    docentes.categoria 
ORDER BY 
    docentes.Facultad, 
    docentes.Depto";
// Ejecutar la consulta SQL
$result = $conn->query($sql);

// Verificar si hay resultados
if ($result->num_rows > 0) {
    // Crear un nuevo objeto Spreadsheet
    $spreadsheet = new Spreadsheet();

    // Obtener la hoja activa
    $sheet = $spreadsheet->getActiveSheet();

    // Definir los estilos para los encabezados
    $headerStyle = [
        'font' => [
            'bold' => true,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
            ],
        ],
    ];
// Definir los encabezados de las columnas
$headers = [
    'Facultad', 'Departamento', 'Cédula', 'Nombre', 'Puntos Estudio Pregrado', 'Puntos Estudio Posgrado', 
    'Puntos Experiencia', 'Categoría Sola', 'Puntos Estudio Producción', 'Categoría', 
    'Títulos', 'Producción Académica', 'Total Puntos', 'Email'
];
$columnLetter = 'A';
foreach ($headers as $header) {
    $sheet->setCellValue($columnLetter . '1', $header);
    $columnLetter++;
}

// Aplicar los estilos a los encabezados
$sheet->getStyle('A1:N1')->applyFromArray($headerStyle);

// Recorrer los resultados y escribirlos en el archivo Excel
$row = 2; // Empezamos en la fila 2 para dejar espacio para los encabezados
while ($row_data = $result->fetch_assoc()) {
    $sheet->setCellValue('A' . $row, $row_data['Facultad']);
    $sheet->setCellValue('B' . $row, $row_data['Depto']);
    $sheet->setCellValue('C' . $row, $row_data['cedula']);
    $sheet->setCellValue('D' . $row, $row_data['nombre']);
    $sheet->setCellValue('E' . $row, $row_data['puntos_est_pre']);
    $sheet->setCellValue('F' . $row, $row_data['puntos_est_pos']);
    $sheet->setCellValue('G' . $row, $row_data['puntosexper']);
    $sheet->setCellValue('H' . $row, $row_data['categsola']);
    $sheet->setCellValue('I' . $row, $row_data['puntos_est_prod']);
    $sheet->setCellValue('J' . $row, $row_data['categ']);
    $sheet->setCellValue('K' . $row, $row_data['titu']);
    $sheet->setCellValue('L' . $row, $row_data['produccion_academica']); // Nuevo campo
    $sheet->setCellValue('M' . $row, $row_data['total']);
    $sheet->setCellValue('N' . $row, $row_data['email']);

    $row++;
}

// Ajustar el ancho de la columna K (Títulos) y L (Producción Académica)
$sheet->getColumnDimension('K')->setWidth(50);
$sheet->getColumnDimension('L')->setWidth(50);

// Deshabilitar el ajuste de texto
$sheet->getStyle('A1:N' . ($row - 1))->getAlignment()->setWrapText(false);

    // Guardar el archivo Excel
    $writer = new Xlsx($spreadsheet);
    $writer->save('docentes.xlsx');

    // Descargar el archivo Excel generado
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="docentes.xlsx"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
} else {
    echo "No se encontraron resultados.";
}

// Cerrar la conexión a la base de datos
$conn->close();
?>
