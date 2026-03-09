<?php
// Evitar problemas de buffer para ver el progreso en tiempo real
if (ob_get_level()) ob_end_clean();
ob_implicit_flush(true);

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Enviando Correos</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { font-family: sans-serif; padding: 20px; background-color: #f8f9fa; }
        .container { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <div class='container'>
        <h2 class='text-center'>Procesando Envío de Correos</h2>
        <div id='log'><p>Iniciando proceso...</p>";
flush();

require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
$config = require 'config_email.php';

// Configuración de fecha y conexión
$fecha_actual = date('Y-m-d H:i:s');
setlocale(LC_TIME, 'es_ES.UTF-8');
$formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
$formatter->setPattern('d \'de\' MMMM \'de\' yyyy');

if (isset($_POST['ids']) && !empty($_POST['ids'])) {
    $docentes_ids = explode(",", $_POST['ids']);
    echo "<p>Se seleccionaron " . count($docentes_ids) . " docentes.</p>"; flush();

    foreach ($docentes_ids as $index => $id) {
        if (empty($id)) continue;

        echo "<p>Procesando ID: <strong>$id</strong> (" . ($index + 1) . "/" . count($docentes_ids) . ")...</p>"; flush();

        $conn = new mysqli("localhost", "root", "", "puntos");
        if ($conn->connect_error) { echo "<p class='error'>Error BD: " . $conn->connect_error . "</p>"; flush(); continue; }

        // Consulta completa incluyendo productividad
        $sql = "SELECT Resolucion.Vinculacion, Resolucion.numero_resolucion, Resolucion.Fecha_resolucion, Resolucion.Elaboro, 
               v.NOMBRE AS nombre_vicerrector,
               tercero.email AS email_tercero,
               docentes.*
        FROM docentes
        LEFT JOIN Resolucion ON Resolucion.Id_resolucion = docentes.Resolucion
        LEFT JOIN vicerrector v ON Resolucion.Vicerrector = v.CC
        LEFT JOIN tercero ON docentes.cedula = tercero.documento_tercero
        WHERE docentes.id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            // --- CAMBIO 1: Definir cuál email usar ---
            // Si el email de la tabla tercero no está vacío, usamos ese. 
            // Si está vacío (por si acaso), usamos el que ya tenía la tabla docentes.
            $email_final = !empty($row['email_tercero']) ? $row['email_tercero'] : $row['email'];

            // Datos básicos
            $nombre = $row['nombre'];
            $vinculacion = $row['Vinculacion'];
            $numero_resolucion = $row['numero_resolucion'];
            $elaboro = $row['Elaboro'];
            $vicerrector = $row['nombre_vicerrector'];
            // Fechas
            $fecha_res_fmt = $formatter->format(new DateTime($row['Fecha_resolucion']));
            
            // Títulos y limpieza
            $titulo_limpio = nl2br(htmlspecialchars(trim(preg_replace(["/^Puntos:.*$/m", "/\n{2,}/"], ["", "\n"], $row['titulo']))));
            
            // Periodo
            list($semestre, $anio) = explode('-', $row['periodo']); 
            // Lógica para mostrar "I periodo del 2026"
            $periodo_texto = ($semestre == 'I' || $semestre == '1') ? "I periodo del $anio" : "II periodo del $anio";

            // Enviar Correo
            $mail = new PHPMailer(true);
            try {
                // Config SMTP
                $mail->isSMTP();
                $mail->SMTPDebug = 0;
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = $config['smtp_username'];
                $mail->Password = $config['smtp_password'];
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
                $mail->CharSet = 'UTF-8';

                $mail->setFrom($config['smtp_username'], 'Notificaciones CIARP');
                $mail->addAddress($email_final, $nombre);
                $mail->isHTML(true);
                $mail->Subject = 'Notificación Resolución VRA N°'.$numero_resolucion.' - '.$nombre;

                // ---------------------------------------------------------
                // CUERPO DEL CORREO (TEXTO ACTUALIZADO)
                // ---------------------------------------------------------
                $fecha_hoy_fmt = $formatter->format(new DateTime());
                $body = "
                <p>Popayán, $fecha_hoy_fmt</p>
                <p>Profesor (a)<br><strong>$nombre</strong></p>

                <p align='justify'><strong>NOTIFICACIÓN ACTO ADMINISTRATIVO.</strong> El art. 69 de la Ley 1437 del 2011, reglamentaria del Código de Procedimiento Administrativo y de lo Contencioso Administrativo, prevé la posibilidad de la notificación personal de los actos administrativos por medio electrónico; ante lo cual la Vicerrectoría Académica remitió mediante oficio N°4-52.5/1680 del 27 de septiembre de 2023 la Autorización para Notificación Electrónica para efectos de la vinculación de profesores temporales para el periodo académico {$row['periodo']}.</p>

                <p align='justify'>Por lo tanto, revisados y verificados los soportes de autorización de notificación electrónica enviados por los profesores, la Vicerrectoría Académica, conforme a lo expuesto en el mencionado oficio, procede a notificar las decisiones relacionadas en la Resolución CIARP $numero_resolucion del $fecha_res_fmt, con la asignación de puntaje de la base salarial.</p>

                <h4 style='text-align: center;'>CONSIDERANDO QUE:</h4>
                <p align='justify'>El Estatuto del Profesor Universitario Acuerdo 024 de 1993, reglamenta las funciones del Comité Interno de Asignación y Reconocimiento de Puntaje CIARP, conforme a las disposiciones del Decreto 1279 de 2002, cuya competencia para las decisiones de reconocimiento y asignación de puntaje fue delegada por el Rector de la Universidad del Cauca a la Vicerrectora Académica mediante Resolución 698 de 2022, modificada por la Resolución 0243 de 2023.</p>
                <p align='justify'>El Estatuto del Profesor prevé que la función del Comité Interno de Asignación y Reconocimiento de Puntaje - CIARP de la Universidad del Cauca, es asignar y reconocer las bonificaciones, puntos salariales por títulos, categorías, experiencia calificada y producción académica por los pares externos, con base en los criterios del Decreto 1279 de 2002 y las normas universitarias que para estos efectos se promulguen, según lo dispone el Acuerdo Superior Nº 51 de 2002.</p>";

                if ($vinculacion == "Catedra") {
                    $body .= "
                        <p align='justify'>El Acuerdo Superior N°043 de 2014, establece el sistema de remuneración y vinculación de profesores catedráticos para los programas de pregrado de la Universidad del Cauca.</p>
                        <p align='justify'>La Universidad del Cauca, acorde con las necesidades institucionales vinculará a unos profesores Catedráticos para el cumplimiento de sus fines y misión.</p>
                        <p align='justify'>Los profesores Catedráticos a vincular para el $periodo_texto, cuyos puntos salariales le fueron estudiados y reconocidos por los miembros del CIARP, en sesión del $fecha_res_fmt, con la información remitida por las diferentes Facultades.</p>";
                } else {
                     // TEXTO ACTUALIZADO OCASIONALES
                     $body .= "
                     <p align='justify'>El Acuerdo Superior N°052 del 26 de septiembre de 2014, modificó parcialmente el Acuerdo Superior N° 017 de 2009, que define el sistema de vinculación y remuneración de los profesores Ocasionales en la Universidad del Cauca.</p>
                     <p align='justify'>La Universidad del Cauca, acorde con las necesidades institucionales vinculará a unos profesores Ocasionales para el cumplimiento de sus fines y misión.</p>
                     <p align='justify'>Los profesores Ocasionales para vincular en el $periodo_texto, les fue estudiado el puntaje salarial por los miembros del CIARP, en sesión del $fecha_res_fmt, con la información remitida por las diferentes facultades.</p>";
                }

                $body .= "<p>En mérito de lo expuesto anteriormente,</p><h4 style='text-align: center;'>RESUELVE:</h4>";
                if ($vinculacion == "Catedra") {
                   
                    $body .= "<p align='justify'><strong>ARTÍCULO PRIMERO:</strong> Reconocer los puntos para la base salarial de los profesores Catedráticos que se vincularán para el $periodo_texto, relacionada a continuación; asignando los siguientes puntos avalados por el CIARP, los cuales producirán efectos a partir de su vinculación, conforme a lo previsto en los artículos 5 y 6 del Acuerdo 043 del 7 de julio de 2014.</p>";
                } else {
                     // ARTICULO PRIMERO ACTUALIZADO OCASIONALES
                    $body .= "<p align='justify'><strong>ARTÍCULO PRIMERO:</strong> Reconocer los puntos para la base salarial de los profesores Ocasionales que se vincularán para el $periodo_texto, relacionada a continuación; asignando los siguientes puntos avalados por el CIARP, los cuales producirán efectos a partir de su vinculación, conforme a lo previsto en el Acuerdo Superior N° 017 de 2009 y el Acuerdo Superior N° 052 del 2014, artículo 2.</p>";
                }

                $body .= "<p style='text-align: center;'><strong>".strtoupper($row['Facultad'])."</strong><br><strong>".$row['Depto']."</strong></p>";

                // TABLAS
                $style_table = "border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%; text-align: center; font-size: 12px;'";
                $style_head = "style='background-color: #f2f2f2;'";
                
                if ($vinculacion == "Catedra") {
                    $body .= "
                    <table $style_table>
                        <tr $style_head><th>CEDULA</th><th>NOMBRE</th><th>ESTUDIO</th><th>CATEGORÍA</th><th>TOTAL</th></tr>
                        <tr>
                            <td>{$row['cedula']}</td><td>{$row['nombre']}</td>
                            <td>".number_format($row['Puntosestudio']+$row['puntosestudiop'], 1, ',', '.')."</td>
                            <td>{$row['categoria']} = ".number_format($row['puntosexper'], 1, ',', '.')."</td>
                            <td>".number_format($row['asignado'], 1, ',', '.')."</td>
                        </tr>
                        <tr><td colspan='5' style='text-align: left;'>$titulo_limpio</td></tr>
                    </table>";
                } else {
                    // TABLA OCASIONALES CON PRODUCTIVIDAD
                    $body .= "
                    <table $style_table>
                        <tr $style_head><th>CÉDULA</th><th>NOMBRE</th><th>PREGR</th><th>POSG</th><th>CATEG</th><th>EXPER.</th><th>PRODUCT</th><th>TOTAL</th></tr>
                        <tr>
                            <td>{$row['cedula']}</td><td>{$row['nombre']}</td>
                            <td>".number_format($row['Puntosestudio'], 1, ',', '.')."</td>
                            <td>".number_format($row['puntosestudiop'], 1, ',', '.')."</td>
                            <td>".number_format($row['puntoscategoria'], 1, ',', '.')."</td>
                            <td>".number_format($row['puntosexper'], 1, ',', '.')."</td>
                            <td>".number_format($row['puntosprodasig'], 1, ',', '.')."</td>
                            <td>".number_format($row['asignado'], 1, ',', '.')."</td>
                        </tr>
                        <tr><td colspan='8' style='text-align: left;'>{$row['titulo']}</td></tr>
                        <tr><td colspan='8' style='text-align: left;'><strong>Producción Académica:</strong> {$row['produccion_academica']}</td></tr>
                    </table>";
                }

                $body .= "
                <p align='justify'><strong>ARTÍCULO SEGUNDO:</strong> Notificar esta providencia a los profesores mencionados advirtiéndoles, que contra ésta procede el Recurso de Reposición ante la Vicerrectoría Académica (Comité CIARP) y en subsidio el de Apelación ante el Consejo Académico de la Universidad del Cauca, dentro de los diez (10) días siguientes a la fecha de la notificación.</p>
                <p align='justify'><strong>ARTÍCULO TERCERO:</strong> Comunicar el presente acto administrativo a la División de Gestión del Talento Humano, para efectos del reconocimiento y efecto en la liquidación de la nómina.</p>
                <p>Se expide en Popayán, el $fecha_res_fmt.</p>
                <br><p>Notifica,<br><br><strong>$elaboro</strong><br>Vicerrectoría Académica</p>";

                // REEMPLAZO DE GUIONES (ESTA ES LA LÍNEA QUE FALTABA Y QUE TENÍA TU ARCHIVO ANTERIOR)
                $mail->Body = str_replace("-----------------------------------------------------------------------------", "<br>", $body);

                $mail->send();

                // Actualizar BD
                $conn->query("UPDATE docentes SET notificado = 1, fecha_notificacion = '$fecha_actual' WHERE id = $id");
                echo "<p class='success'>Correo enviado a: $nombre</p>"; 
                flush();

            } catch (Exception $e) {
                echo "<p class='error'>Error enviando a $nombre: {$mail->ErrorInfo}</p>"; flush();
            }
            $stmt->close();
        } else {
            echo "<p class='error'>ID $id no encontrado.</p>"; flush();
        }
        $conn->close();
    }
    echo "<p><strong>Finalizado.</strong></p>";
} else {
    echo "<p class='error'>Sin selección.</p>";
}
echo '<p><br><a href="' . $_SERVER['HTTP_REFERER'] . '">Volver</a></p>';
echo "</div></body></html>";
?>