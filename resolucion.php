<?php
require('force_justify.php');
require('fpdf/fpdf.php');
$id_res=$_GET['id'];
//require('force_justify.php');
class PDF extends FPDF
{

    // Cabecera de página

    function Header()
{
    // Arial bold 15
    global $res;
    global $fechres;
            global $fecha_letras;

    $this->SetFont('Arial','I',8);
    // Movernos a la derecha
    $this->Cell(-1);
        $this->Image('img/certificado2020.png',1,8,210);
    // Título
     if ($this->PageNo() != 1)   
    $this->Cell(20,30,utf8_decode('Continuación de Resolución '.$res.' del '.$fecha_letras),0,0,'J');
        
    // Salto de línea
    $this->Ln(20);
}

// Pie de página
function Footer()
{
    // Posición: a 1,5 cm del final
    $this->SetY(-15);
    // Arial italic 8
    $this->SetFont('Arial','I',8);
    // Número de página 
    $this->Cell(0,10,utf8_decode('Página '.$this->PageNo().'/{nb}'),0,0,'C');
    //$this->Cell(0,10,'Page '.$this->PageNo().'/{nb}',0,0,'C');
}
    
        // Verifica si es necesario un salto de página
    function CheckPageBreak($h)
    {
        // Si la altura actual más la altura de la siguiente fila es mayor que el umbral de salto de página
        if ($this->GetY() + $h > $this->PageBreakTrigger)
            $this->AddPage($this->CurOrientation);
    }

    // Calcula la altura de una celda multicell
    function GetMultiCellHeight($w, $h, $txt)
    {
        // Establecer un margen de 1mm alrededor del texto
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0)
            $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n")
            $nb--;
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c == ' ')
                $sep = $i;
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j)
                        $i++;
                } else
                    $i = $sep + 1;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else
                $i++;
        }
        return $nl * $h;
    }
    
    // Añadir un método para verificar la posición y mover a la siguiente página si es necesario
function CheckPositionAndMoveNextPage($positionThreshold)
{
    if ($this->GetY() > $positionThreshold) {
        $this->AddPage();
    }
}

}


    
    

require 'cn.php';


$consultaf = "SELECT distinct Facultad FROM docentes where docentes.Resolucion= '$id_res'  order by Facultad ASC";
//$resultado = $mysqli  -> query($consulta);
$resultadof = $con->query($consultaf);




//$pdf = new PDF('P', 'mm', 'Legal');
$pdf = new PDF('P','mm',array(216,330));
$pdf->AliasNbPages();
$pdf->SetMargins(30, 30 , 30);
$pdf->SetAutoPageBreak(true,40); 
$pdf->AddPage();



$consultares = "SELECT * FROM resolucion, vicerrector where vicerrector.CC = resolucion.Vicerrector and Id_resolucion= '$id_res'";



//$resultado = $mysqli  -> query($consulta);
$resultadores = $con->query($consultares);

      $row = $resultadores -> fetch_assoc();
   $res = $row['numero_resolucion'];
   global $vice;
    $vice = $row['NOMBRE'];
 global $elaboro;
    $elaboro = $row['Elaboro'];
 global $reviso;
    $reviso = $row['Reviso'];
    global $sexo;
    $sexo = $row['SEXO'];
switch ($row['SEXO']) {
    case "F":
        $cargov ="Vicerrectora Académica";
        break;
    case "M":
        $cargov ="Vicerrector Académico";;
        break;
   
}

    
    
   /* $pdf ->Cell(25,5,$row['numero_resolucion'],1,0,'L',0);*/
   
  $fechres = date("d/m/Y", strtotime($row['Fecha_resolucion'])); $row['Fecha_resolucion'];   
$fecha = $row['Fecha_resolucion'];
$fechaComoEntero = strtotime($fecha);
$dia = date("d", $fechaComoEntero);
$mes = date("m", $fechaComoEntero);
$anio = date("Y", $fechaComoEntero);

$pdf->SetFont('Arial','',10);

$pdf ->Multicell(160 ,5,'4-4.5',0,'L');
 $pdf->Ln();
$pdf->SetFont('Arial','B',12);
$resol = $row['numero_resolucion'];

$pdf ->Multicell(160 ,5,utf8_decode('RESOLUCIÓN CIARP Nº '.$resol.' de '.$anio),0,'C');


$meses = [
                  '01' => 'enero'
                 ,'02' => 'febrero'
                 ,'03' => 'marzo'
                 ,'04' => 'abril'
                 ,'05' => 'mayo'
                 ,'06' => 'junio'
                 ,'07' => 'julio'
                 ,'08' => 'agosto'
                 ,'09' => 'septiembre'
                 ,'10' => 'octubre'
                 ,'11' => 'noviembre'
                 ,'12' => 'diciembre'
                ];

$fecha_letras = $dia.' de '.$meses[date($mes)].' de '.$anio;
$pdf ->Multicell(160 ,5,'('.utf8_decode($dia).' de '.utf8_decode($meses[date($mes)]).')',0,'C');
 $pdf->Ln();
$pdf->SetFont('Arial','',11);
$pdf ->Multicell(160 ,5,utf8_decode('Por la cual se reconocen puntos por TÍTULOS y EXPERIENCIA, a unos docentes temporales de la Universidad del Cauca

EL COMITÉ INTERNO DE ASIGNACIÓN Y RECONOCIMIENTO DE PUNTAJE DE LA UNIVERSIDAD DEL CAUCA en ejercicio de la competencia conferida por el Acuerdo Superior 052 del 2014, artículo 1, parágrafo 1 y'),0,'J');
 $pdf->Ln();

$pdf->SetFont('Arial','B',12);
$pdf ->Multicell(160 ,5,utf8_decode('C O N S I D E R A N D O   Q U E:'),0,'C');
$pdf->SetFont('Arial','',11);
 $pdf->Ln();
$vincula = $row['Vinculacion'];

switch ($row['Vinculacion']) {
    case "Catedra":
        $vincul ="Catedráticos";
        break;
    case "Ocasional":
        $vincul ="Ocasionales";;
        break;
    case "Planta":
       $vincul ="Planta";;
        break;
}

$pdf ->Multicell(160 ,5,utf8_decode('El Estatuto del Profesor Universitario  Acuerdo 024 de 1993, reglamenta las funciones del Comité Interno de Asignación y Reconocimiento de Puntaje  CIARP, conforme a las disposiciones del Decreto 1279 de 2002, cuya competencia para las decisiones de reconocimiento y asignación de puntaje fue delegada por el Rector de la Universidad del Cauca a la Vicerrectora Académica mediante Resolución 698 de 2022, modificada por la Resolución 0243 de 2023.  

El Estatuto del Profesor prevé que la función del Comité Interno de Asignación y Reconocimiento de Puntaje - CIARP de la Universidad del Cauca, es asignar y reconocer las bonificaciones, puntos salariales por títulos, categorías, experiencia calificada y producción académica por los pares externos, con base en los criterios del Decreto 1279  de 2002 y las normas universitarias que para estos efectos se promulguen, según lo dispone el Acuerdo Superior Nº 51 de 2002.
 
El Acuerdo Superior N°043 de 2014, establece el sistema de remuneración y vinculación de profesores '.$vincul.' para los programas de pregrado de la Universidad del Cauca.'),0,'J');
 $pdf->Ln();
$pdf ->Multicell(160 ,5,utf8_decode('La Universidad del Cauca, acorde con las necesidades institucionales vinculará a unos profesores '.$vincul.' para el cumplimiento de sus fines y misión.

Los profesores '.$vincul.' a vincular para el '.$row['Periodo'].' periodo académico del '.$anio.', cuyos puntos salariales  les fueron estudiados  y reconocidos por los miembros del CIARP, en sesión del '.$fecha_letras.', con la información remitida por las facultades. 

En mérito de lo expuesto anteriormente,
'),0,'J');
 $pdf->Ln();
$pdf->SetFont('Arial','B',12);

$pdf ->Multicell(160 ,5,utf8_decode('RESUELVE:'),0,'C');

$pdf->SetFont('Arial','',11);
 $pdf->Ln();

$pdf ->Multicell(160 ,5,utf8_decode('ARTÍCULO PRIMERO: Reconocer los puntos para la base salarial de los profesores '.$vincul.' que se vincularán en para el '.$row['Periodo'].' periodo académico de '.$anio.' relacionada a continuación; asignando los siguientes puntos avalados por el CIARP, los cuales producirán efectos a partir de su vinculación, conforme a lo previsto en conforme a lo previsto en los artículos 5 y 6 del Acuerdo 043 del 7 de julio de 2014.
'),0,'J');





//$header = array('Cedula', 'Nombre', 'Puntos EStudio', 'Categoria', 'PUntos_exp');
 // Cabecera
    
   $limiteSuperior = 250; // Puedes ajustar este valor según tu diseño y contenido
   
 //   $pdf->Ln();
//$pdf->SetFont('Arial','',8);
$pdf->Ln();
while ($row = $resultadof -> fetch_assoc()){
    // Verificar si se necesita agregar una nueva página
    if ($pdf->GetY() + 10 > $limiteSuperior) {
        $pdf->AddPage();  // Agregar nueva página si es necesario
    }
    $pdf->SetFont('Arial','B',11);
    $pdf ->Cell(30,5,utf8_decode(strtoupper($row['Facultad'])),0,1,'L',0);
    $fac = $row['Facultad'];
    
        $consultad = "SELECT distinct Depto FROM docentes where Facultad = '$fac' and docentes.Resolucion= '$id_res'  order by Depto ASC";
        //$resultado = $mysqli  -> query($consulta);
        $resultadod = $con->query($consultad);
       
    while ($row = $resultadod -> fetch_assoc()){
      // Verificar si se necesita agregar una nueva página
    if ($pdf->GetY() + 10 > $limiteSuperior) {
        $pdf->AddPage();  // Agregar nueva página si es necesario
    }
         $pdf->SetFont('Arial','B',11);
        $pdf ->Cell(30,5,utf8_decode('DEPARTAMENTO DE '.$row['Depto']),0,1,'L',0);
        $dep = $row['Depto'];
// aqui inicia ciclo de docentes por depto    
$consulta = "
  SELECT 
    cedula, 
    nombre, 
    docentes.Puntosestudio AS puntos_est_pos, 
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
  WHERE 
    Depto = '$dep' AND docentes.Resolucion = '$id_res'
  GROUP BY 
    cedula, puntosexper, categoria;
";



        
        
        
        
        
        
    //$resultado = $mysqli  -> query($consulta);
    $resultado = $con->query($consulta);
      
    while ($row = $resultado -> fetch_assoc())
                        {
        
                         global $vincula;
                                switch ($vincula) 
                                        {
                                        
                                        case "Catedra":
                                        {
                                            $pdf->SetFont('Arial','B',9);
                                            
                                             $h1 = 2; // Altura de las celdas
                                        $multiCellHeight = $pdf->GetMultiCellHeight(160, 1, utf8_decode($row['titu']));

                                        // Calcular la altura total necesaria para esta fila
                                        $totalHeight = $h1 + $multiCellHeight + 2; // +2 para un margen de separación

                                        // Verificar si se necesita un salto de página
                                        $pdf->CheckPageBreak($totalHeight);

                                            
                                            $pdf ->Cell(20,5,'CEDULA',1,0,'C',0);
                                            $pdf ->Cell(64,5,'NOMBRE',1,0,'C',0);
                                            $pdf ->Cell(20,5,'PREGRADO',1,0,'C',0);
                                            $pdf ->Cell(20,5,'POSGRADO',1,0,'C',0);
                                            //$pdf ->Cell(15,5,'PRODUCTIV',1,0,'C',0);
                                            $pdf ->Cell(21,5, 'CATEGORIA',1,0,'C',0);
                                            //$pdf ->Cell(15,5,'Ptos.exp',1,0,'C',0);   
                                            $pdf ->Cell(15,5,'TOTAL',1,1,'C',0);  
                                            $pdf->SetFont('Arial','',9);
                                            $pdf ->Cell(20,5,$row['cedula'],1,0,'L',0);
                                           // $pdf ->Cell(64,5,utf8_decode(strtoupper($row['nombre'])),1,0,'L',0);
                                            $pdf->Cell(64, 5, strtoupper(utf8_decode(mb_substr($row['nombre'], 0, 32))), 1, 0, 'L', 0);
                                            
                                        $puntos_est_pre = !empty($row['puntos_est_pre']) ? $row['puntos_est_pre'] : 0;

                                        // Genera la celda en el PDF
                                        $pdf->Cell(20, 5, $puntos_est_pre, 1, 0, 'C', 0);                                            $pdf ->Cell(20,5,$row['puntos_est_pos'],1,0,'C',0);
                                           // $pdf ->Cell(15,5,$row['puntos_est_prod'],1,0,'C',0);
                                             $pdf ->Cell(21,5,$row['categ'],1,0,'C',0);
                                           // $pdf ->Cell(15,5,$row['puntosexper'],1,0,'C',0);
// Asegúrate de que todos los campos tengan valores por defecto si están vacíos
$puntos_est_pos = !empty($row['puntos_est_pos']) ? $row['puntos_est_pos'] : 0;
$puntoscategoria = !empty($row['puntoscategoria']) ? $row['puntoscategoria'] : 0;
$puntosexper = !empty($row['puntosexper']) ? $row['puntosexper'] : 0;
$puntos_est_pre = !empty($row['puntos_est_pre']) ? $row['puntos_est_pre'] : 0;

// Calcula la suma total
$total_suma = $puntos_est_pos + $puntoscategoria + $puntosexper + $puntos_est_pre;

// Genera la celda en el PDF mostrando la suma formateada con un decimal
$pdf->Cell(15, 5, number_format($total_suma, 1), 1, 1, 'C', 0);                                            
$titu = $row['titu'];

// Reemplazar líneas de guiones por un salto de línea
$titu = preg_replace('/^-{10,}$/m', " \n", $titu); // Usa un espacio seguido de un salto de línea para minimizar el impacto

// Eliminar "Fecha de Graduación:" y conservar solo el texto a su lado
$titu = preg_replace('/^Fecha de Graduación: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);

// Eliminar "País de Estudio:" y conservar solo el texto a su lado
$titu = preg_replace('/^País de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);

// Eliminar "Institución de Estudio:" y conservar solo el texto a su lado
$titu = preg_replace('/^Institución de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);

// Eliminar línea "Resolución de Convalidación: Sin registro" pero mantener otras
$titu = preg_replace('/^Resolución de Convalidación: Sin registro(?:\r?\n|\r)?/m', '', $titu);

// Eliminar línea "Título Convalidado: Sin registro" pero mantener otras
$titu = preg_replace('/^Título Convalidado: Sin registro(?:\r?\n|\r)?/m', '', $titu);

// Eliminar líneas que comienzan con "Resolución CIARP:", "Puntos:", o "Reconocido:"
$titu = preg_replace('/^Resolución CIARP:.*(?:\r?\n|\r)?/m', '', $titu);
$titu = preg_replace('/^Puntos:.*(?:\r?\n|\r)?/m', '', $titu);
$titu = preg_replace('/^Reconocido:.*(?:\r?\n|\r)?/m', '', $titu);

// Reemplazar saltos de línea por espacios, excepto donde hay una línea de guiones
$titu = preg_replace('/(?<!\n)\r?\n(?!-)/', ' ', $titu);

// Eliminar "COLOMBIA" si aparece después de las fechas
$titu = preg_replace('/(\d{2}\/\d{2}\/\d{4}) COLOMBIA/', '$1', $titu);

// Mostrar en PDF
$pdf->Multicell(160, 5, utf8_decode($titu), 1, 'JF');



                                            $pdf->Ln(); 
                                        break;
                                        }
                                        case "Ocasional":
                                        {
                                               $pdf->SetFont('Arial','B',9);
                                                 $h1 = 2; // Altura de las celdas
                                        $multiCellHeight = $pdf->GetMultiCellHeight(160, 1, utf8_decode($row['titu']));

                                        // Calcular la altura total necesaria para esta fila
                                        $totalHeight = $h1 + $multiCellHeight + 2; // +2 para un margen de separación

                                        // Verificar si se necesita un salto de página
                                        $pdf->CheckPageBreak($totalHeight);
                                            
                                            $pdf ->Cell(20,5,'CEDULA',1,0,'C',0);
                                            $pdf ->Cell(68,5,'NOMBRE',1,0,'C',0);
                                            $pdf ->Cell(20,5, 'CATEGOR',1,0,'C',0);
                                            //$pdf ->Cell(15,5,'PREGRAD',1,0,'C',0);
                                            $pdf ->Cell(13,5,'ESTUD',1,0,'C',0);
                                            $pdf ->Cell(13,5,'PROD',1,0,'C',0);
                                           
                                            $pdf ->Cell(13,5,'EXPER',1,0,'C',0);   
                                            $pdf ->Cell(13,5,'TOTAL',1,1,'C',0);  
                                            $pdf->SetFont('Arial','',9);
                                            $pdf ->Cell(20,5,$row['cedula'],1,0,'L',0);
                                            //$pdf ->Cell(50,5,utf8_decode(strtoupper($row['nombre'])),1,0,'L',0);
//$pdf->Cell(50, 5, strtoupper(utf8_decode(mb_substr($row['nombre'], 0, 32))), 1, 0, 'L', 0);


// Tu código TCPDF
$pdf->Cell(68, 5, utf8_decode($row['nombre']), 1, 0, 'L', 0);                                          
        
                                            
                                            // $categosimple = preg_replace('Profesor ','', $row['categsola']);
                                            $categosimple =substr($row['categsola'], strrpos($row['categsola'], ' ')+1);
                                            $pdf ->Cell(20,5,$categosimple,1,0,'C',0);
                                            //$pdf ->Cell(15,5,$row['puntos_est_pre'],1,0,'C',0);
                                            $pdf ->Cell(13,5,$row['puntos_est_pos'],1,0,'C',0);
                                            $pdf ->Cell(13,5,$row['puntos_est_prod'],1,0,'C',0);
                                             
                                            $pdf ->Cell(13,5,$row['puntosexper'],1,0,'C',0);
                                             $pdf ->Cell(13,5,$row['total'],1,1,'C',0);
                                                  
$titu = $row['titu'];

// Reemplazar líneas de guiones por un salto de línea
$titu = preg_replace('/^-{10,}$/m', " \n", $titu); // Usa un espacio seguido de un salto de línea para minimizar el impacto

// Eliminar "Fecha de Graduación:" y conservar solo el texto a su lado
$titu = preg_replace('/^Fecha de Graduación: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);

// Eliminar "País de Estudio:" y conservar solo el texto a su lado
$titu = preg_replace('/^País de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);

// Eliminar "Institución de Estudio:" y conservar solo el texto a su lado
$titu = preg_replace('/^Institución de Estudio: (.*?)(?:\r?\n|\r)?/m', '$1', $titu);

// Eliminar línea "Resolución de Convalidación: Sin registro" pero mantener otras
$titu = preg_replace('/^Resolución de Convalidación: Sin registro(?:\r?\n|\r)?/m', '', $titu);

// Eliminar línea "Título Convalidado: Sin registro" pero mantener otras
$titu = preg_replace('/^Título Convalidado: Sin registro(?:\r?\n|\r)?/m', '', $titu);

// Eliminar líneas que comienzan con "Resolución CIARP:", "Puntos:", o "Reconocido:"
$titu = preg_replace('/^Resolución CIARP:.*(?:\r?\n|\r)?/m', '', $titu);
$titu = preg_replace('/^Puntos:.*(?:\r?\n|\r)?/m', '', $titu);
$titu = preg_replace('/^Reconocido:.*(?:\r?\n|\r)?/m', '', $titu);

// Reemplazar saltos de línea por espacios, excepto donde hay una línea de guiones
$titu = preg_replace('/(?<!\n)\r?\n(?!-)/', ' ', $titu);

// Eliminar "COLOMBIA" si aparece después de las fechas
$titu = preg_replace('/(\d{2}\/\d{2}\/\d{4}) COLOMBIA/', '$1', $titu);

// Mostrar en PDF
$pdf->Multicell(160, 5, utf8_decode($titu), 1, 'JF');


                                            $pdf ->Multicell(160 ,5,utf8_decode($row['producc']),1,'JF');
                                                         
                                                $pdf->Ln(); 
                                        break;
                                        }
                                        }
                        }
}
}//fin ciclo  facultad

$pdf->SetFont('Arial','',11);
//$pdf->CheckPositionAndMoveNextPage(250); // Ajusta el valor 250 según tu diseño y contenido EN 50 PARA LAGUNOS CASOS

$pdf ->Multicell(160 ,5,utf8_decode('ARTÍCULO SEGUNDO: Notificar esta providencia a los profesores mencionados advirtiéndoles, que contra ésta procede el Recurso de Reposición ante la Vicerrectoría Académica (Comité CIARP) y en subsidio el de Apelación ante el Consejo Académico de la Universidad del Cauca, dentro de los diez (10) días siguientes a la fecha de la notificación.'),0,'J');
$pdf->Ln();

$pdf ->Multicell(160 ,5,utf8_decode('ARTÍCULO TERCERO: Comunicar el presente acto administrativo a la División de Gestión del Talento Humano, para efectos del reconocimiento y efecto en la liquidación de la nómina.'),0,'J');

$pdf->Ln();
$pdf ->Multicell(160 ,5,utf8_decode('Se expide en Popayán, el '.$fecha_letras.'.'),0,'J');
$pdf->SetFont('Arial','B',12);
 $pdf->Ln();
 $pdf->Ln();
 $pdf->Ln();

// Llamar al método para verificar la posición antes de imprimir el "ARTÍCULO SEGUNDO"

$pdf ->Multicell(160 ,5,utf8_decode('COMUNÍQUESE, NOTIFÍQUESE Y CÚMPLASE:'),0,'C');
 $pdf->Ln();
 $pdf->Ln();
 $pdf->Ln();
 $pdf->Ln(); $pdf->Ln();
$pdf ->Multicell(160 ,5,utf8_decode($vice),0,'C');
$pdf ->Multicell(160 ,5,utf8_decode($cargov),0,'C');
$pdf ->Multicell(160 ,5,utf8_decode('Presidenta CIARP'),0,'C');

 $pdf->Ln(); 
 $pdf->Ln(); 
 $pdf->Ln(); 
$pdf->SetFont('Arial','',8);
 $pdf ->Cell(30,5,utf8_decode('Elaboró: '.$elaboro),0,1,'L',0);
 $pdf ->Cell(30,5,utf8_decode('Revisó: '.$reviso),0,1,'L',0);

$pdf->Output();
?>