<?php 
require 'vendor/autoload.php';
require 'cn.php'; // Archivo para la conexión a la base de datos

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Style\Language;
use PhpOffice\PhpWord\SimpleType\Jc;

// Definir estilos de texto para las celdas de la tabla
$paragraphStyle = array('spaceAfter' => 0, 'spaceBefore' => 0, 'spacing' => 0);
$anioactual = date('Y');

$cellTextStyle = array('size' => 9, 'name' => 'Arial');
$cellTextStyleb = array('size' => 8, 'name' => 'Arial');
$cellTextStylef = array('size' => 6, 'name' => 'Arial');
$boldCellTextStyle = array_merge($cellTextStyle, ['bold' => true]);

// Estilos para la celda del encabezado de la tabla
$headerCellStyle = array('bgColor' => '#f2f2f2');

// Crear una nueva instancia de PHPWord
$phpWord = new PhpWord();

// Configurar el idioma del documento a español
$phpWord->getSettings()->setThemeFontLang(new Language(Language::ES_ES));

// Configurar la sección con tamaño oficio y márgenes personalizados
$sectionStyle = [
    'paperSize' => 'Folio',
    'marginTop' => 3000, // 5 cm
    'marginLeft' => 1701,//1162, // 2,5 cm
    'marginRight' => 1701,//1132, // 2,5 cm
    'marginBottom' => 1417, // 2,5 cm
];
$section = $phpWord->addSection($sectionStyle);

// Añadir un encabezado
$header = $section->addHeader();
$table = $header->addTable();
$table->addRow();
// Primera celda para la imagen alineada a la izquierda
$cellLeft = $table->addCell(8000);
$cellLeft->addImage(
    'img/encabezadob.png',
    ['width' => 170, 'alignment' => Jc::LEFT]
);

// Segunda celda para el número de página alineado a la derecha
$cellRight = $table->addCell(4000);
$cellRight->addPreserveText(
    '{PAGE}', 
    array('size' => 9, 'italic' => true, 'name' => 'Arial'),
    array('alignment' => Jc::RIGHT, 'spaceAfter' => 0)
);
$id_res = $con->real_escape_string($_GET['id'] ?? '44');

$consultaresb = "
    SELECT resolucion.numero_resolucion, resolucion.Fecha_resolucion
    FROM resolucion 
    JOIN vicerrector ON vicerrector.CC = resolucion.Vicerrector 
    WHERE resolucion.Id_resolucion = '$id_res'
";

$resultadoresb = $con->query($consultaresb);

if ($resultadoresb->num_rows > 0) {
    $rowb = $resultadoresb->fetch_assoc();
    $resb = $rowb['numero_resolucion']; // Número de la resolución
    $yresb = $rowb['Fecha_resolucion']; // Número de la resolución
    $anioresb = date('Y', strtotime($yresb)); // Extraer solo el año

} else {
    echo "No se encontró la resolución con el ID especificado.";
}

// Añadir otra fila para la resolución en el encabezado
$table->addRow();
$cell = $table->addCell(12000); // Celda abarcando todo el ancho
$cell->addText(
    'Continuación Resolución CIARP '. $resb. ' de ' . $anioresb,
    array('size' => 9, 'italic' => true, 'name' => 'Arial'),
    array('alignment' => Jc::LEFT, 'spaceAfter' => 0)
);

// Añadir un pie de página
$footer = $section->addFooter();
$table = $footer->addTable();
$table->addRow();
$cell = $table->addCell(10000);
$cell->addImage(
    'img/PIEb.png',
    ['width' => 430, 'alignment' => Jc::LEFT]
);

// Consultar datos de la resolución y vicerrector
$consultares = "
    SELECT * FROM resolucion 
    JOIN vicerrector ON vicerrector.CC = resolucion.Vicerrector 
    WHERE Id_resolucion = '$id_res'
";
$resultadores = $con->query($consultares);

if ($resultadores->num_rows > 0) {
    $row = $resultadores->fetch_assoc();
    $res = $row['numero_resolucion'];
    $vincula = $row['Vinculacion'];

    $vice = $row['NOMBRE'];
    $elaboro = $row['Elaboro'];
    $reviso = $row['Reviso'];
    $sexo = $row['SEXO'];
    $vigencia = $row['Vigencia'];

    $cargov = $sexo === "F" ? "Vicerrectora Académica" : "Vicerrector Académico";
    $fecha = $row['Fecha_resolucion'];
    $fechaComoEntero = strtotime($fecha);
    $dia = date("d", $fechaComoEntero);
    $mes = date("m", $fechaComoEntero);
    $anio = date("Y", $fechaComoEntero);

    $meses = [
        '01' => 'enero', '02' => 'febrero', '03' => 'marzo', '04' => 'abril',
        '05' => 'mayo', '06' => 'junio', '07' => 'julio', '08' => 'agosto',
        '09' => 'septiembre', '10' => 'octubre', '11' => 'noviembre', '12' => 'diciembre'
    ];
    $fecha_letras = $dia . ' de ' . $meses[$mes] . ' de ' . $anio;
    $dia_mes = $dia . ' de ' . $meses[$mes];
    
    switch ($row['Vinculacion']) {
        case "Catedra":
            $vincul ="Catedráticos";
            break;
        case "Ocasional":
            $vincul ="Ocasionales";
            break;
        case "Planta":
            $vincul ="Planta";
            break;
    }

    // Añadir el contenido inicial según el tipo de vinculación
if ($vincul === "Planta") {
        
        // --- NUEVA CONSULTA: Obtener datos del docente para el encabezado ---
        $consulta_doc = "SELECT perfil, Depto, nombre FROM docentes WHERE Resolucion = '$id_res' LIMIT 1";
        $resultado_doc = $con->query($consulta_doc);
        $datos_doc = $resultado_doc->fetch_assoc();

        // Preparar variables con formato limpio
        $perfil = $datos_doc['perfil'] ?? 'Pxxx';
        $deptoRaw = ucwords(mb_strtolower($datos_doc['Depto'], 'UTF-8'));
        
        // Limpiar conectores del departamento (ej: de, del, y)
        $conectores = ['De', 'Del', 'Y', 'En', 'La', 'Los'];
        $reemplazos = ['de', 'del', 'y', 'en', 'la', 'los'];
        $deptoFinal = str_replace($conectores, $reemplazos, $deptoRaw);

        $section->addText('4-4.5', ['bold' => true, 'size' => 11]);
        $section->addText(
            'RESOLUCIÓN CIARP Nº ' . $res . ' de ' . $anio, 
            ['bold' => true, 'size' => 11], 
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
        );

        $section->addText(
            '(' . $dia_mes . ')', 
            ['bold' => true, 'size' => 11], 
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
        );
        
        $section->addText("", [], ['spaceAfter' => 300]);
        
        // Estilo de párrafo con salto mínimo (spaceAfter 0 si quieres que estén pegados)
        $paragraphStyle = ['alignment' => Jc::BOTH, 'spaceAfter' => 100];
        
        // --- PÁRRAFO 1 DINÁMICO ---
        $textRun1 = $section->addTextRun($paragraphStyle);
        $textRun1->addText(
            'Por la cual se reconocen puntos salariales por títulos, experiencia, productividad académica y asimilación a una categoría en el escalafón docente, al profesor elegible en primera opción del perfil ' . $perfil . ' del ' . $deptoFinal . ' del concurso público de méritos convocado con resolución rectoral 1313 de 2024 de la Universidad del Cauca.',
            ['size' => 11]
        );

        // --- PÁRRAFO 2 ---
        $textRun2 = $section->addTextRun($paragraphStyle);
        $textRun2->addText(
            'EL COMITÉ INTERNO DE ASIGNACIÓN Y RECONOCIMIENTO DE PUNTAJE DE LA UNIVERSIDAD DEL CAUCA en ejercicio de la competencia conferida por el Acuerdo Superior 052 del 2014,',
            ['size' => 11]
        );
    }
    else {
        // Mantener el texto original para Ocasionales y Catedráticos
        $section->addText('4-4.5', ['bold' => true, 'size' => 11]);
        $section->addText(
            'RESOLUCIÓN CIARP Nº ' . $res . ' de ' . $anio, 
            ['bold' => true, 'size' => 11], 
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
        );

        $section->addText(
            '(' . $dia_mes . ')',
            ['bold' => true, 'size' => 11], 
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
        );
        
        $section->addText("", [], ['spaceAfter' => 300]);
        
        $paragraphStyle = ['alignment' => Jc::BOTH, 'spaceAfter' => 150];
        $textRun1 = $section->addTextRun($paragraphStyle);
        $textRun1->addText(
            'Por la cual se reconocen puntos por TÍTULOS, CATEGORÍA, EXPERIENCIA Y PRODUCTIVIDAD ACADÉMICA, a profesores temporales de la Universidad del Cauca.',
            ['size' => 11]
        );

        $textRun2 = $section->addTextRun($paragraphStyle);
        $textRun2->addText(
            'EL COMITÉ INTERNO DE ASIGNACIÓN Y RECONOCIMIENTO DE PUNTAJE DE LA UNIVERSIDAD DEL CAUCA en ejercicio de la competencia conferida por el Acuerdo Superior 052 del 2014, artículo 1, parágrafo 1 y',
            ['size' => 11]
        );
    }

    $section->addText(
        "", 
        [], 
        ['spaceAfter' => 300]
    );

    // Texto "CONSIDERANDO"
    $section->addText(
        'C O N S I D E R A N D O   Q U E:', 
        ['bold' => true, 'size' => 11], 
        ['alignment' => Jc::CENTER, 'spaceAfter' => 540]
    );

    // Estilo para párrafos justificados
    $paragraphStyleJustify = ['alignment' => Jc::BOTH, 'spaceAfter' => 150];
    // Estilo para párrafos alineados a la izquierda
    $paragraphStyleLeft = ['alignment' => Jc::LEFT, 'spaceAfter' => 150];

    // Modificar los considerandos según el tipo de vinculación
    if ($vincul === "Planta") {
        // Primer párrafo (común)
        $textRun1 = $section->addTextRun($paragraphStyleJustify);
        $textRun1->addText(
            'El Estatuto del Profesor Universitario – Acuerdo 024 de 1993, reglamenta las funciones del Comité Interno de Asignación y Reconocimiento de Puntaje – CIARP, conforme a las disposiciones del Decreto 1279 de 2002, cuya competencia para las decisiones de reconocimiento y asignación de puntaje fue delegada por el Rector de la Universidad del Cauca a la Vicerrectora Académica mediante Resolución 698 de 2022, modificada por la Resolución 0243 de 2023.',
            ['size' => 11]
        );

        $section->addText("", [], $paragraphStyleLeft);

        // Segundo párrafo (común)
        $textRun2 = $section->addTextRun($paragraphStyleJustify);
        $textRun2->addText(
            'El Estatuto del Profesor prevé que la función del Comité Interno de Asignación y Reconocimiento de Puntaje - CIARP de la Universidad del Cauca, es asignar y reconocer las bonificaciones, puntos salariales por títulos, categorías, experiencia calificada y producción académica por los pares externos, con base en los criterios del Decreto 1279 de 2002 y las normas universitarias que para estos efectos se promulguen.',
            ['size' => 11]
        );

        $section->addText("", [], $paragraphStyleLeft);

        // Tercer párrafo (específico para Planta)
        $textRun3 = $section->addTextRun($paragraphStyleJustify);
        $textRun3->addText(
            'La Resolución Rectoral 1313 de 2024, por la cual se apertura el proceso del concurso público de méritos para la provisión de cargos vacantes en la planta de profesores de la Universidad del Cauca, dispone en su artículo 13 que el Comité Interno de Asignación y Reconocimiento de Puntaje con base en el listado definitivo de elegibles, asignará el puntaje salarial que corresponda al elegible en primera opción.',
            ['size' => 11]
        );

        $section->addText("", [], $paragraphStyleLeft);

        // Cuarto párrafo (específico para Planta)
        $textRun4 = $section->addTextRun($paragraphStyleJustify);
        $textRun4->addText(
            'Con Resolución Rectoral 1571 de 2025, se conforma la lista de elegibles de veintisiete (27) cargos de la planta de profesores en los departamentos de Anestesiología; Fisioterapia; Ginecología y Obstetricia; Lenguas; Medicina Social y Salud Familiar; Morfología; Pediatría; Ciencias del Turismo; Enfermería; Fonoaudiología; Medicina Interna; Antropología; Educación Física, Recreación y Deporte; Educación y Pedagogía; Comunicación Social; Derecho Privado; Ingeniería Ambiental; Vías y Transporte; Telecomunicaciones; Biología; y Química, convocados mediante Resolución VRA 707 de 2024.',
            ['size' => 11]
        );

       $section->addText("", [], $paragraphStyleLeft);

      $consulta_profesor = "
            SELECT d.*, t.sexo 
            FROM docentes d
            LEFT JOIN comisiones_academicas.tercero t ON d.cedula = t.documento_tercero
            WHERE d.Resolucion = '$id_res' 
            LIMIT 1";
            
        $resultado_profesor = $con->query($consulta_profesor);
        
        if ($resultado_profesor->num_rows > 0) {
            $profesor = $resultado_profesor->fetch_assoc();
            
            // Determinar género (M o F)
            $es_mujer = (isset($profesor['sexo']) && strtoupper($profesor['sexo']) === 'F');

            // 2. Determinar tratamiento y artículo según el sexo
            $titulo_db = mb_strtolower($profesor['titulo'], 'UTF-8');
            $articulo = $es_mujer ? 'a la ' : 'al ';
            $identificado = $es_mujer ? "identificada" : "identificado";

            // Lógica de títulos con género
            if (strpos($titulo_db, 'doc') !== false) {
                $tratamiento = $es_mujer ? "Doctora" : "Doctor";
                
            } elseif (strpos($titulo_db, 'mag') !== false || strpos($titulo_db, 'maes') !== false) {
                $tratamiento = "Magíster"; // Magíster suele ser neutro, pero podrías usar 'Magistra' si lo prefieres
            } elseif (strpos($titulo_db, 'esp') !== false) {
                $tratamiento = $es_mujer ? "Especialista" : "Especialista"; // Neutro
            } else {
                $tratamiento = $es_mujer ? "profesora" : "profesor";
            }
            
            // 3. Formatear Nombre, Departamento y Facultad
            $nombre_completo = mb_convert_case($profesor['nombre'], MB_CASE_TITLE, "UTF-8");
            $perfil_doc = $profesor['perfil'] ?? 'Pxx';
            
            $conectores = ['De', 'Del', 'Y', 'En', 'La', 'Los'];
            $reemplazos = ['de', 'del', 'y', 'en', 'la', 'los'];

            $deptoFinal = str_replace($conectores, $reemplazos, ucwords(mb_strtolower($profesor['Depto'], 'UTF-8')));
            $facultadRaw = isset($profesor['Facultad']) ? mb_convert_case($profesor['Facultad'], MB_CASE_TITLE, "UTF-8") : "la Facultad correspondiente";
            $facultadFinal = str_replace($conectores, $reemplazos, $facultadRaw);

            // 4. Crear el TextRun y aplicar el texto con género
            $textRun5 = $section->addTextRun($paragraphStyleJustify);
            $textRun5->addText(
                'En la lista de elegibles se establece como primera opción del perfil ' . $perfil_doc . ' del ' . $deptoFinal . ', y ' . $facultadFinal . ', ' . $articulo . $tratamiento . ' ' . $nombre_completo . ', '. $identificado . ' con cédula de ciudadanía N° ' . $profesor['cedula'] . ', quien presentó la documentación correspondiente en los términos establecidos con fines de la asignación y reconocimiento de puntos salariales.',
                ['size' => 11]
            );
        }
        $section->addText("", [], $paragraphStyleLeft);

        // Sexto párrafo (específico para Planta)
        $textRun6 = $section->addTextRun($paragraphStyleJustify);
        $textRun6->addText(
            'El CIARP en sesión del ' . $fecha_letras . ', revisó y reconoció los puntos salariales por concepto de títulos, experiencia, productividad académica y asimilación a una categoría, con la documentación remitida en físico por el elegible en primera opción en las fechas establecidas en la Resolución Rectoral No. 1571 del 26 de noviembre de 2025.',
            ['size' => 11]
        );
    } else {
        // Mantener los considerandos originales para Ocasionales y Catedráticos
        $textRun1 = $section->addTextRun($paragraphStyleJustify);
        $textRun1->addText(
            'El Estatuto del Profesor Universitario  Acuerdo 024 de 1993, reglamenta las funciones del Comité Interno de Asignación y Reconocimiento de Puntaje  CIARP, conforme a las disposiciones del Decreto 1279 de 2002, cuya competencia para las decisiones de reconocimiento y asignación de puntaje fue delegada por el Rector de la Universidad del Cauca a la Vicerrectora Académica mediante Resolución 698 de 2022, modificada por la Resolución 0243 de 2023.',
            ['size' => 11]
        );

        $section->addText("", [], $paragraphStyleLeft);

        $textRun2 = $section->addTextRun($paragraphStyleJustify);
        $textRun2->addText(
            'El Estatuto del Profesor prevé que la función del Comité Interno de Asignación y Reconocimiento de Puntaje - CIARP de la Universidad del Cauca, es asignar y reconocer las bonificaciones, puntos salariales por títulos, categorías, experiencia calificada y producción académica por los pares externos, con base en los criterios del Decreto 1279  de 2002 y las normas universitarias que para estos efectos se promulguen, según lo dispone el Acuerdo Superior Nº 51 de 2002.',
            ['size' => 11]
        );

        $section->addText("", [], $paragraphStyleLeft);

        $textRun3 = $section->addTextRun($paragraphStyleJustify);
        
        if ($vincul === "Ocasionales") {
            $textRun3->addText(
                'El Acuerdo Superior N°052 del 26 de septiembre de 2014, modificó parcialmente el Acuerdo Superior N° 017 de 2009, que define el sistema de vinculación y remuneración de los profesores '.$vincul.' en la Universidad del Cauca',
                ['size' => 11]
            );
        } elseif ($vincul === "Catedráticos") {
            $textRun3->addText(
                'El Acuerdo Superior N°043 de 2014, establece el sistema de remuneración y vinculación de profesores Catedráticos para los programas de pregrado de la Universidad del Cauca',
                ['size' => 11]
            );
        }
        
        $section->addText("", [], $paragraphStyleLeft);

        $textRun4 = $section->addTextRun($paragraphStyleJustify);
        $textRun4->addText(
            'La Universidad del Cauca, acorde con las necesidades institucionales vinculará a unos profesores ' . $vincul . ' para el cumplimiento de sus fines y misión.',
            ['size' => 11]
        );

        $section->addTextBreak(); 

        $textRun5 = $section->addTextRun($paragraphStyleJustify);
        $textRun5->addText(
            'Los profesores ' . $vincul . ' a vincular para el ' . $row['Periodo'] . ' periodo académico del ' . $vigencia . ', les fue estudiado el puntaje salarial por los miembros del CIARP, en sesión del ' . $fecha_letras . ', con la información remitida por las facultades.',
            ['size' => 11]
        );
    }

    // Línea vacía antes de la sección de resolución
    $section->addText("", [], ['alignment' => Jc::LEFT, 'spaceAfter' => 150]);

    // Título "RESUELVE"
    $section->addText(
        'RESUELVE:',
        ['bold' => true, 'size' => 11],
        ['alignment' => Jc::CENTER, 'spaceAfter' => 300]
    );

    // Modificar el texto después de los considerandos para Planta
    if ($vincul === "Planta") {
        $textRunFinal = $section->addTextRun($paragraphStyleJustify);
        $textRunFinal->addText(
            'En mérito de lo expuesto anteriormente,',
            ['size' => 11]
        );
        $section->addText("", [], ['alignment' => Jc::LEFT, 'spaceAfter' => 150]);
    }

    // Artículo primero
    $textRun2 = $section->addTextRun($paragraphStyleJustify);
    
    if ($vincul === "Planta") {
        $conforme = "conforme a lo previsto en el decreto 1279 de 2002";
    } elseif ($vincul === "Ocasionales") {
        $conforme = "conforme a lo previsto en el Acuerdo Superior N° 017 de 2009 y el Acuerdo Superior N° 052 del 2014, artículo 2";
    } elseif ($vincul === "Catedráticos") {
        $conforme = "conforme a lo previsto en los artículos 5 y 6 del Acuerdo 043 del 7 de julio de 2014";
    }
    
    $textRun2->addText(
        'ARTÍCULO PRIMERO: ',
        ['size' => 11, 'bold' => true]
    );

    if ($vincul === "Planta") {
        $textRun2->addText(
            'Reconocer los puntos para la base salarial del profesor en año de prueba relacionado a continuación; asignando los siguientes puntos avalados por el CIARP, los cuales producirán efectos salariales a partir de su vinculación, ' . $conforme . '.',
            ['size' => 11]
        );
    } else {
        $textRun2->addText(
            'Reconocer los puntos para la base salarial de los profesores ' . $vincul . ' que se vincularán para el ' . $row['Periodo'] . ' periodo académico de ' . $vigencia . ', relacionada a continuación; asignando los siguientes puntos avalados por el CIARP, los cuales producirán efectos a partir de su vinculación, ' . $conforme . '.',
            ['size' => 11]
        );
    }
    
    require 'cn.php';

    // Consultar el profesor específico (para Planta solo habrá uno)
    // Para Ocasionales y Catedra, consultar todos los profesores agrupados por facultad
    if ($vincul === "Planta") {
        // Para Planta: obtener directamente el único profesor
        $consulta_profesor = "SELECT * FROM docentes WHERE Resolucion = '$id_res' LIMIT 1";
        $resultado_profesor = $con->query($consulta_profesor);
        
        if ($resultado_profesor->num_rows > 0) {
            $profesor = $resultado_profesor->fetch_assoc();
            
            // Mostrar directamente la facultad y departamento sin loops
            $fac = mb_strtoupper($profesor['Facultad'], 'UTF-8');
            $depto = $profesor['Depto'];
            
            $fontStylec = array('name' => 'Arial', 'bold' => true, 'size' => 10);
            $paragraphStyleb = array('spaceBefore' => 50, 'spaceAfter' => 10, 'lineHeight' => 1);
            $paragraphStylez = array('spaceBefore' => 50, 'spaceAfter' => 0, 'lineHeight' => 1);
            $fontStyleb = array('name' => 'Arial', 'size' => 10);
            $section->addText($fac, $fontStylec, $paragraphStyleb);
            $section->addText('DEPARTAMENTO DE ' . $depto, $fontStylec, $paragraphStylez);
            
            // Consulta específica para este profesor
            $consulta = "
            SELECT 
                cedula, 
                nombre, 
                docentes.Puntosestudio AS puntos_est_pre, 
                docentes.puntosestudiop AS puntos_est_pos, 
                puntoscategoria, 
                puntosexper, 
                categoria AS categsola, 
                SUM(COALESCE(puntosprodasig, 0)) AS puntos_est_prod, 
                CONCAT(categoria, '=', puntosexper) AS categ, 
                docentes.titulo AS titu, 
                docentes.produccion_academica AS producc,         
                docentes.asignado AS total,
                CASE 
                    WHEN fecha IS NULL OR fecha = '' THEN '-' 
                    ELSE fecha 
                END AS fech
            FROM 
                docentes
            WHERE Resolucion = '$id_res'
            GROUP BY 
                cedula, puntosexper, categoria;
            ";
            
            $resultadot = $con->query($consulta);
            
            if (!$resultadot) {
                die('Error en la consulta: ' . $con->error);
            }
            
            // Estilo de la tabla
            $styleTable = array(
                'borderSize' => 6,
                'borderColor' => '999999',
                'cellMargin' => 60,
            );

            $phpWord->addTableStyle('ColspanRowspan', $styleTable);
            
            // Procesar el único profesor (Planta usa el mismo formato que Ocasionales)
            foreach ($resultadot as $row) {
    $section->addText('', $fontStyleb, array('spaceBefore' => 0, 'spaceAfter' => 0, 'spacing' => 0, 'lineHeight' => 1));

    $table = $section->addTable('ColspanRowspan');
    $table->setWidth('100%');
    
    // Encabezados de la tabla
    $table->addRow(300, ['exactHeight' => true]);
    $table->addCell(1100)->addText('CEDULA', $boldCellTextStyle, $paragraphStyle);
    $table->addCell(3850)->addText('NOMBRE', $boldCellTextStyle, $paragraphStyle);
    $table->addCell(500)->addText('PREG', $boldCellTextStyle, $paragraphStyle);
    $table->addCell(500)->addText('POSG', $boldCellTextStyle, $paragraphStyle);
    $table->addCell(600)->addText('CATG', $boldCellTextStyle, $paragraphStyle);
    $table->addCell(700)->addText('PROD', $boldCellTextStyle, $paragraphStyle);
    $table->addCell(700)->addText('EXPR', $boldCellTextStyle, $paragraphStyle);
    $table->addCell(700)->addText('TTAL', $boldCellTextStyle, $paragraphStyle);
    
    $cedula = $row['cedula'];
    $nombre = mb_strtoupper($row['nombre'], 'UTF-8');
    $puntos_est_pre = !empty($row['puntos_est_pre']) ? $row['puntos_est_pre'] : 0;
    $puntos_est_pos = !empty($row['puntos_est_pos']) ? $row['puntos_est_pos'] : 0;
    $puntoscategoria = !empty($row['puntoscategoria']) ? $row['puntoscategoria'] : 0;
    $puntosexper = !empty($row['puntosexper']) ? $row['puntosexper'] : 0;
    $categosimple = substr($row['categsola'], strrpos($row['categsola'], ' ')+1);

    // Agregar valores a la tabla
    $table->addRow(300, ['exactHeight' => true]);
    $table->addCell(1100)->addText($cedula, $cellTextStyle, ['align' => 'left']);
    $table->addCell(3850)->addText($nombre, $cellTextStyle, ['align' => 'left']);
    $table->addCell(500)->addText($puntos_est_pre, $cellTextStyle, ['align' => 'center']);
    $table->addCell(500)->addText($puntos_est_pos, $cellTextStyle, ['align' => 'center']);
    $table->addCell(600)->addText($puntoscategoria, $cellTextStyle, ['align' => 'center']);
    $table->addCell(700)->addText($row['puntos_est_prod'], $cellTextStyle, ['align' => 'center']);
    $table->addCell(700)->addText($row['puntosexper'], $cellTextStyle, ['align' => 'center']);
    $table->addCell(700)->addText($row['total'], $cellTextStyle, ['align' => 'center']);

    $titu = $row['titu'];

    // Limpiar el texto de títulos (igual que en Catedráticos)
    $titu = preg_replace('/^-{10,}$/m', " \n", $titu);
    $titu = preg_replace('/^Fecha de Graduación: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
    $titu = preg_replace('/^País de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
    $titu = preg_replace('/^Institución de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
    $titu = preg_replace('/^Resolución de Convalidación:\s*(?=Título Convalidado:|$)(?:\r?\n|\r)?/m', '', $titu);
    $titu = preg_replace('/^Título Convalidado:\s*(?=\r?\n|$)/m', '', $titu);
    $titu = preg_replace('/^Resolución CIARP:.*(?:\r?\n|\r)?/m', '', $titu);
    $titu = preg_replace('/^Puntos:.*(?:\r?\n|\r)?/m', '', $titu);
    $titu = preg_replace('/^Reconocido:.*(?:\r?\n|\r)?/m', '', $titu);
    $titu = preg_replace('/(\d{2}\/\d{2}\/\d{4}) COLOMBIA/', '$1', $titu);
    $titu = rtrim($titu, "\n\r");

    // Definir estilo compacto para los títulos
    $compactParagraphStyle = ['spaceAfter' => 0, 'spaceBefore' => 0, 'lineHeight' => 1.0];
    
    // Crear celda que abarque todas las columnas (8 columnas en Planta)
    $textRunCell = $table->addRow()->addCell(9050, ['gridSpan' => 8]);
    $textRun = $textRunCell->addTextRun($compactParagraphStyle);

    // Procesar títulos como en Catedráticos
    $lines = explode("\n", $titu);
    $processedDegrees = [];
    $currentDegreeLines = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if (str_starts_with($line, 'Curso')) {
            continue;
        }

        if (preg_match('/^(Pregrado|Especialización|Maestría|Doctorado)\b/i', $line) && !empty($currentDegreeLines)) {
            $processedDegrees[] = implode(' ', $currentDegreeLines);
            $currentDegreeLines = [];
        }
        if (!empty($line)) {
            $currentDegreeLines[] = $line;
        }
    }
    
    if (!empty($currentDegreeLines)) {
        $processedDegrees[] = implode(' ', $currentDegreeLines);
    }

    $total_degrees = count($processedDegrees);
    
    foreach ($processedDegrees as $index => $degreeText) {
        $bullet = '• ';
        $textRun->addText($bullet . $degreeText, $cellTextStyle, ['align' => 'center']);
        
        if ($index < $total_degrees - 1) { 
            $textRun->addTextBreak();
        }
    }
    
    $produc = $row['producc'];
    if (!empty($produc)) {
        $textRun = $table->addRow()->addCell(9050, ['gridSpan' => 8])->addTextRun($cellTextStyleb);

        // Limpieza general
        $produc = trim($produc);
        $produc = preg_replace('/^-{10,}$/m', '', $produc);
        $produc = preg_replace("/\n{3,}/", "\n\n", $produc);
        $produc = preg_replace("/\n +/", "\n", $produc);

        // Separar en bloques por salto de línea doble (cada bloque = 1 producto)
        $bloques = array_filter(array_map('trim', explode("\n\n", $produc)));
        $total_bloques = count($bloques);

        foreach ($bloques as $i => $bloque) {
            $lineas = explode("\n", $bloque);

            foreach ($lineas as $j => $linea) {
                $linea = trim($linea);
                if ($j === 0) {
                    $textRun->addText("* " . $linea, $cellTextStyleb, ['align' => 'left']);
                } else {
                    $textRun->addTextBreak();
                    $textRun->addText($linea, $cellTextStyleb, ['align' => 'left']);
                }
            }

            if ($i < $total_bloques - 1) { 
                $textRun->addTextBreak(1);
            }
        }
    }
}
          $facultad_docente = isset($profesor['Facultad']) ? mb_convert_case($profesor['Facultad'], MB_CASE_TITLE, "UTF-8") : "la Facultad correspondiente";
            // Aplicar limpieza de conectores a la facultad
            $conectores = ['De', 'Del', 'Y', 'En', 'La', 'Los'];
            $reemplazos = ['de', 'del', 'y', 'en', 'la', 'los'];
            $facultad_docente = str_replace($conectores, $reemplazos, $facultad_docente);

            // El tratamiento y nombre ya deben venir del bloque anterior
            // Si no, asegúrate de que $tratamiento y $nombre_completo estén definidos

            $section->addText("", [], ['alignment' => Jc::LEFT, 'spaceAfter' => 100]);

            // 2. Crear el TextRun para el Parágrafo
            $textRunParagrafo = $section->addTextRun($paragraphStyleJustify);

            // "PARÁGRAFO:" en negrita
           // 1. Definir el artículo específico para el parágrafo (el / la)
$articulo_paragrafo = $es_mujer ? 'de la ' : 'del ';

$textRunParagrafo = $section->addTextRun($paragraphStyleJustify);

// "PARÁGRAFO:" en negrita
$textRunParagrafo->addText('PARÁGRAFO: ', ['size' => 11, 'bold' => true]);

// Texto con género dinámico
$textRunParagrafo->addText(
    'El reconocimiento de los puntos salariales de los libros mencionados en la parte considerativa, quedará supeditado al límite de puntos por productividad de acuerdo con la categoría del escalafón docente a la cual se asimila el docente, en el caso ' . $articulo_paragrafo . mb_strtolower($tratamiento, 'UTF-8') . ' ',
    ['size' => 11]
);

// Nombre del profesor
$textRunParagrafo->addText($nombre_completo, ['size' => 11]);

// Continuación final
$textRunParagrafo->addText(
    ' es asimilado a la categoría ASISTENTE y procederá una vez se adelante el trámite de evaluación por pares académicos remitidos por el Comité de Personal Docente de la ' . $facultadFinal . ' al CIARP y surtirá efecto a partir de la expedición del respectivo acto administrativo.',
    ['size' => 11]
);
        }
    } else {
        // Para Ocasionales y Catedra: mantener el código original con loops
        $consultaf = "SELECT distinct Facultad FROM docentes where docentes.Resolucion= '$id_res'  order by Facultad ASC";
        $resultadof = $con->query($consultaf);
        $fontStyleb = array('name' => 'Arial', 'size' => 10);
        $fontStylec = array('name' => 'Arial', 'bold' => true,'size' => 10);

        $paragraphStyleb = array('spaceBefore' => 50, 'spaceAfter' => 10, 'lineHeight' => 1);
        $separadorMinimo = array('spaceBefore' => 0, 'spaceAfter' => 0, 'spacing' => 0, 'lineHeight' => 1);

        while ($row = $resultadof -> fetch_assoc()){
            $fac = $row['Facultad'];  
            $fac = mb_strtoupper($fac, 'UTF-8');

            $section->addText( $fac, $fontStylec, $paragraphStyleb);

            $consultad = "SELECT distinct Depto FROM docentes where Facultad = '$fac' and docentes.Resolucion= '$id_res'  order by Depto ASC";
            $resultadod = $con->query($consultad);

            if (!$resultadod) {
                die('Error en la consulta: ' . $con->error);
            }
            
            while ($rowtipo = $resultadod->fetch_assoc()) {
                $tipo_d = $rowtipo['Depto'];

                $consulta = "
                SELECT 
                    cedula, 
                    nombre, 
                    docentes.Puntosestudio AS puntos_est_pre, 
                    docentes.puntosestudiop AS puntos_est_pos, 
                    puntoscategoria, 
                    puntosexper, 
                    categoria AS categsola, 
                    SUM(COALESCE(puntosprodasig, 0)) AS puntos_est_prod, 
                    CONCAT(categoria, '=', puntosexper) AS categ, 
                    docentes.titulo AS titu, 
                    docentes.produccion_academica AS producc,         
                    docentes.asignado AS total,
                    CASE 
                        WHEN fecha IS NULL OR fecha = '' THEN '-' 
                        ELSE fecha 
                    END AS fech
                FROM 
                    docentes
                WHERE Facultad = '$fac' and
                    Depto = '$tipo_d' AND docentes.Resolucion = '$id_res'
                GROUP BY 
                    cedula, puntosexper, categoria;
                ";

                $resultadot = $con->query($consulta);

                if (!$resultadot) {
                    die('Error en la consulta: ' . $con->error);
                }
                
                $paragraphStylez = array('spaceBefore' => 50, 'spaceAfter' => 0, 'lineHeight' => 1);
                $section->addText('DEPARTAMENTO DE ' . $tipo_d, $fontStylec, $paragraphStylez);

                $styleTable = array(
                    'borderSize' => 6,
                    'borderColor' => '999999',
                    'cellMargin' => 60,
                );

                $phpWord->addTableStyle('ColspanRowspan', $styleTable);

                switch ($vincul) {
                    case "Catedráticos":
                        {
                            $compactParagraphStyle = ['spaceAfter' => 0, 'spaceBefore' => 0, 'lineHeight' => 1.0];

                            foreach ($resultadot as $row) {
                                $section->addText('', $fontStyleb, $separadorMinimo);
                                
                                $table = $section->addTable('ColspanRowspan');
                                $table->setWidth('100%');

                                $table->addRow(300, ['exactHeight' => true]);
                                $table->addCell(1500)->addText('CÉDULA', ['bold' => true], $cellTextStyleb);
                                $table->addCell(4200)->addText('NOMBRE', ['bold' => true], $cellTextStyleb);
                                $table->addCell(1050)->addText('ESTUDIO', ['bold' => true], $cellTextStyleb);
                                $table->addCell(1200)->addText('CATEGORÍA', ['bold' => true], $cellTextStyleb);
                                $table->addCell(1050)->addText('TOTAL', ['bold' => true], $cellTextStyleb);

                                $cedula = $row['cedula'];
                                $nombre = mb_strtoupper($row['nombre'], 'UTF-8');
                                $puntos_est_pre = !empty($row['puntos_est_pre']) ? $row['puntos_est_pre'] : 0;
                                $puntos_est_pos = !empty($row['puntos_est_pos']) ? $row['puntos_est_pos'] : 0;
                                $puntoscategoria = !empty($row['puntoscategoria']) ? $row['puntoscategoria'] : 0;
                                $puntosexper = !empty($row['puntosexper']) ? $row['puntosexper'] : 0;

                                $total_suma = $puntos_est_pre + $puntos_est_pos + $puntoscategoria + $puntosexper;

                                $table->addRow(300, ['exactHeight' => true]);
                                $table->addCell(1500)->addText($cedula, $cellTextStyle, ['align' => 'left']);
                                $table->addCell(4200)->addText($nombre, $cellTextStyle, ['align' => 'left']);
                                $table->addCell(1050)->addText($puntos_est_pos, $cellTextStyle, ['align' => 'center']);
                                $table->addCell(1200)->addText($row['categ'], $cellTextStyle, ['align' => 'center']);
                                $table->addCell(1050)->addText(number_format($total_suma, 1), $cellTextStyle, ['align' => 'center']);

                                $titu = $row['titu'];

                                $titu = preg_replace('/^-{10,}$/m', " \n", $titu);
                                $titu = preg_replace('/^Fecha de Graduación: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
                                $titu = preg_replace('/^País de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
                                $titu = preg_replace('/^Institución de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
                                $titu = preg_replace('/^Resolución de Convalidación:\s*(?=Título Convalidado:|$)(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/^Título Convalidado:\s*(?=\r?\n|$)/m', '', $titu);
                                $titu = preg_replace('/^Resolución CIARP:.*(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/^Puntos:.*(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/^Reconocido:.*(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/(\d{2}\/\d{2}\/\d{4}) COLOMBIA/', '$1', $titu);
                                
                                $titu = rtrim($titu, "\n\r");

                                $textRunCell = $table->addRow()->addCell(9000, ['gridSpan' => 5]);
                                $textRun = $textRunCell->addTextRun($compactParagraphStyle);

                                $lines = explode("\n", $titu);
                                $processedDegrees = [];
                                $currentDegreeLines = [];

                                foreach ($lines as $line) {
                                    $line = trim($line);
                                    if (str_starts_with($line, 'Curso')) {
                                        continue;
                                    }

                                    if (preg_match('/^(Pregrado|Especialización|Maestría|Doctorado)\b/i', $line) && !empty($currentDegreeLines)) {
                                        $processedDegrees[] = implode(' ', $currentDegreeLines);
                                        $currentDegreeLines = [];
                                    }
                                    if (!empty($line)) {
                                        $currentDegreeLines[] = $line;
                                    }
                                }
                                
                                if (!empty($currentDegreeLines)) {
                                    $processedDegrees[] = implode(' ', $currentDegreeLines);
                                }

                                $total_degrees = count($processedDegrees);
                                
                                foreach ($processedDegrees as $index => $degreeText) {
                                    $bullet = '• ';
                                    $textRun->addText($bullet . $degreeText, $cellTextStyle, ['align' => 'center']);
                                    
                                    if ($index < $total_degrees - 1) { 
                                        $textRun->addTextBreak();
                                    }
                                }
                            }
                            break;
                        }
                    case "Ocasionales":
                        {
                            // Definir estilo compacto para los títulos
                            $compactParagraphStyle = ['spaceAfter' => 0, 'spaceBefore' => 0, 'lineHeight' => 1.0];
                            
                            foreach ($resultadot as $row) {
                                $section->addText('', $fontStyleb, $separadorMinimo);

                                $table = $section->addTable('ColspanRowspan');
                                $table->setWidth('100%');
                                
                                $table->addRow(300, ['exactHeight' => true]);
                                $table->addCell(1100)->addText('CEDULA', $boldCellTextStyle, $paragraphStyle);
                                $table->addCell(3850)->addText('NOMBRE', $boldCellTextStyle, $paragraphStyle);
                                $table->addCell(500)->addText('PREG', $boldCellTextStyle, $paragraphStyle);
                                $table->addCell(500)->addText('POSG', $boldCellTextStyle, $paragraphStyle);
                                $table->addCell(600)->addText('CATG', $boldCellTextStyle, $paragraphStyle);
                                $table->addCell(700)->addText('PROD', $boldCellTextStyle, $paragraphStyle);
                                $table->addCell(700)->addText('EXPR', $boldCellTextStyle, $paragraphStyle);
                                $table->addCell(700)->addText('TTAL', $boldCellTextStyle, $paragraphStyle);
                                
                                $cedula = $row['cedula'];
                                $nombre = mb_strtoupper($row['nombre'], 'UTF-8');
                                $puntos_est_pre = !empty($row['puntos_est_pre']) ? $row['puntos_est_pre'] : 0;
                                $puntos_est_pos = !empty($row['puntos_est_pos']) ? $row['puntos_est_pos'] : 0;
                                $puntoscategoria = !empty($row['puntoscategoria']) ? $row['puntoscategoria'] : 0;
                                $puntosexper = !empty($row['puntosexper']) ? $row['puntosexper'] : 0;
                                $categosimple = substr($row['categsola'], strrpos($row['categsola'], ' ')+1);

                                $table->addRow(300, ['exactHeight' => true]);
                                $table->addCell(1100)->addText($cedula, $cellTextStyle, ['align' => 'left']);
                                $table->addCell(3850)->addText($nombre, $cellTextStyle, ['align' => 'left']);
                                $table->addCell(500)->addText($puntos_est_pre, $cellTextStyle, ['align' => 'center']);
                                $table->addCell(500)->addText($puntos_est_pos, $cellTextStyle, ['align' => 'center']);
                                $table->addCell(600)->addText($puntoscategoria, $cellTextStyle, ['align' => 'center']);
                                $table->addCell(700)->addText($row['puntos_est_prod'], $cellTextStyle, ['align' => 'center']);
                                $table->addCell(700)->addText($row['puntosexper'], $cellTextStyle, ['align' => 'center']);
                                $table->addCell(700)->addText($row['total'], $cellTextStyle, ['align' => 'center']);

                                $titu = $row['titu'];

                                // Limpieza de $titu (igual que en Catedráticos)
                                $titu = preg_replace('/^-{10,}$/m', " \n", $titu);
                                $titu = preg_replace('/^Fecha de Graduación: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
                                $titu = preg_replace('/^País de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
                                $titu = preg_replace('/^Institución de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);
                                $titu = preg_replace('/^Resolución de Convalidación:\s*(?=Título Convalidado:|$)(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/^Título Convalidado:\s*(?=\r?\n|$)/m', '', $titu);
                                $titu = preg_replace('/^Resolución CIARP:.*(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/^Puntos:.*(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/^Reconocido:.*(?:\r?\n|\r)?/m', '', $titu);
                                $titu = preg_replace('/(\d{2}\/\d{2}\/\d{4}) COLOMBIA/', '$1', $titu);
                                $titu = rtrim($titu, "\n\r");

                                // Crear celda que abarque todas las columnas (8 columnas en Ocasionales)
                                $textRunCell = $table->addRow()->addCell(9050, ['gridSpan' => 8]);
                                $textRun = $textRunCell->addTextRun($compactParagraphStyle);

                                // Procesar títulos como en Catedráticos
                                $lines = explode("\n", $titu);
                                $processedDegrees = [];
                                $currentDegreeLines = [];

                                foreach ($lines as $line) {
                                    $line = trim($line);
                                    if (str_starts_with($line, 'Curso')) {
                                        continue;
                                    }

                                    if (preg_match('/^(Pregrado|Especialización|Maestría|Doctorado)\b/i', $line) && !empty($currentDegreeLines)) {
                                        $processedDegrees[] = implode(' ', $currentDegreeLines);
                                        $currentDegreeLines = [];
                                    }
                                    if (!empty($line)) {
                                        $currentDegreeLines[] = $line;
                                    }
                                }
                                
                                if (!empty($currentDegreeLines)) {
                                    $processedDegrees[] = implode(' ', $currentDegreeLines);
                                }

                                $total_degrees = count($processedDegrees);
                                
                                foreach ($processedDegrees as $index => $degreeText) {
                                    $bullet = '• ';
                                    $textRun->addText($bullet . $degreeText, $cellTextStyle, ['align' => 'center']);
                                    
                                    if ($index < $total_degrees - 1) { 
                                        $textRun->addTextBreak();
                                    }
                                }
                                
                                $produc = $row['producc'];
                                if (!empty($produc)) {
                                    $textRun = $table->addRow()->addCell(9050, ['gridSpan' => 8])->addTextRun($cellTextStyleb);

                                    $produc = trim($produc);
                                    $produc = preg_replace('/^-{10,}$/m', '', $produc);
                                    $produc = preg_replace("/\n{3,}/", "\n\n", $produc);
                                    $produc = preg_replace("/\n +/", "\n", $produc);

                                    $bloques = array_filter(array_map('trim', explode("\n\n", $produc)));
                                    $total_bloques = count($bloques);

                                    foreach ($bloques as $i => $bloque) {
                                        $lineas = explode("\n", $bloque);

                                        foreach ($lineas as $j => $linea) {
                                            $linea = trim($linea);
                                            if ($j === 0) {
                                                $textRun->addText("* " . $linea, $cellTextStyleb, ['align' => 'left']);
                                            } else {
                                                $textRun->addTextBreak();
                                                $textRun->addText($linea, $cellTextStyleb, ['align' => 'left']);
                                            }
                                        }

                                        if ($i < $total_bloques - 1) { 
                                            $textRun->addTextBreak(1);
                                        }
                                    }
                                }
                            }
                            break;
                        }
                }
            }
        }
    }
    
    // Artículo segundo
    $textRun3 = $section->addTextRun($paragraphStyleJustify);
    $textRun3->addText(
        'ARTÍCULO SEGUNDO: ',
        ['size' => 11, 'bold' => true]
    );

    if ($vincul === "Planta") {
        $textRun3->addText(
            'Notificar esta providencia al profesor mencionado advirtiéndole, que contra ésta procede el Recurso de Reposición ante la Vicerrectoría Académica (Comité CIARP) y en subsidio el de Apelación ante el Consejo Académico de la Universidad del Cauca, dentro de los diez (10) días siguientes a la fecha de la notificación.',
            ['size' => 11]
        );
    } else {
        $textRun3->addText(
            'Notificar esta providencia a los profesores mencionados advirtiéndoles, que contra ésta procede el Recurso de Reposición ante la Vicerrectoría Académica (Comité CIARP) y en subsidio el de Apelación ante el Consejo Académico de la Universidad del Cauca, dentro de los diez (10) días siguientes a la fecha de la notificación.',
            ['size' => 11]
        );
    }

    // Artículo tercero
    $textRun4 = $section->addTextRun($paragraphStyleJustify);
    $textRun4->addText(
        'ARTÍCULO TERCERO: ',
        ['size' => 11, 'bold' => true]
    );

    $textRun4->addText(
        'Comunicar el presente acto administrativo a la División de Gestión del Talento Humano, para efectos del reconocimiento y efecto en la liquidación de la nómina.',
        ['size' => 11]
    );

    // Fecha de expedición
    $textRun5 = $section->addTextRun($paragraphStyleJustify);
    $textRun5->addText(
        'Se expide en Popayán, el ' . $fecha_letras . '.',
        ['size' => 11]
    );

    // Línea vacía antes de la sección de cierre
    $section->addText("", [], ['alignment' => Jc::LEFT, 'spaceAfter' => 150]);

    // Título "COMUNÍQUESE, NOTIFÍQUESE Y CÚMPLASE"
    $section->addText(
        'COMUNÍQUESE, NOTIFÍQUESE Y CÚMPLASE:',
        ['bold' => true, 'size' => 11],
        ['alignment' => Jc::CENTER, 'spaceAfter' => 300]
    );

    // Línea vacía antes del nombre
    $section->addText("", [], ['alignment' => Jc::LEFT, 'spaceAfter' => 0]);
    $section->addText("", [], ['alignment' => Jc::LEFT, 'spaceAfter' => 0]);

    // Definir el estilo de párrafo sin espaciado y alineación centrada
    $paragraphStyleNoSpacing = array('spaceAfter' => 0, 'spaceBefore' => 0, 'spacing' => 0, 'align' => 'center');

    // Añadir el nombre del Vice y Cargo centrado
    $section->addText($vice, ['size' => 11], $paragraphStyleNoSpacing);
    $section->addText($cargov, ['size' => 11], $paragraphStyleNoSpacing);

    // Añadir la firma "Presidenta CIARP" centrada
    $section->addText('Presidenta CIARP', ['size' => 11], $paragraphStyleNoSpacing);

    // Línea vacía
    $section->addText("", [], ['alignment' => Jc::LEFT, 'spaceAfter' => 150]);

    // Elaboró y Revisó
    $section->addText('Proyectó: ' . $elaboro, ['size' => 8], $paragraphStyleLeft);
    $section->addText('Revisó: ' . $reviso, ['size' => 8], $paragraphStyleLeft);
    
}// termina el if (si hay informacion para procesar)

$fecha_archivo = date("d-m-Y", strtotime($fecha));

if ($vincul === "Planta") {
    // Si es planta, intentamos obtener el nombre del profesor si ya se consultó
    // Usamos una variable de respaldo por si acaso
    $nombre_profe_file = isset($profesor['nombre']) ? $profesor['nombre'] : 'Docente';
    $filename = "Resolucion " . $res . " - " . $fecha_archivo . " - " . $nombre_profe_file . ".docx";
} else {
    // Para Ocasionales y Cátedra
    $filename = "Resolucion " . $res . " - " . $fecha_archivo . ".docx";
}

// Limpiar posibles espacios dobles o caracteres extraños en el nombre del archivo
$filename = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $filename);

header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Guardar el archivo en formato DOCX y enviarlo al navegador
$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save('php://output');

exit;
?>