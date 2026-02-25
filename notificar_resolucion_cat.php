<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Incluye los archivos necesarios de PHPMailer
require 'vendor/phpmailer/phpmailer/src/Exception.php';
require 'vendor/phpmailer/phpmailer/src/PHPMailer.php';
require 'vendor/phpmailer/phpmailer/src/SMTP.php';
$config = require 'config_email.php';

// Obtén el id de la URL
$id_resolucion = $_GET['id_resolucion'] ?? null;

if ($id_comision) {
    // Conexión a la base de datos
    $conn = new mysqli("localhost", "root", "", "puntos");

    if ($conn->connect_error) {
        die("Conexión fallida: " . $conn->connect_error);
    }

    // Consulta SQL para obtener los datos
    $sql = "
    
    
    SELECT Resolucion.numero_resolucion, Resolucion.Fecha_resolucion, Resolucion.Elaboro, docentes.id, docentes.cedula, docentes.Facultad, docentes.Depto, docentes.nombre, docentes.titulo, docentes.Puntosestudio, docentes.puntosexper, docentes.categoria, docentes.anio, docentes.periodo, docentes.asignado,  comisiones_academicas.tercero.email FROM docentes
LEFT JOIN Resolucion on Resolucion.Id_resolucion = docentes.Resolucion
LEFT JOIN comisiones_academicas.tercero  on comisiones_academicas.tercero.documento_tercero = docentes.cedula

WHERE docentes.Resolucion=?

                ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_resolucion); 
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $comision = $result->fetch_assoc();
        $numero_resolucion = $comision['numero_resolucion'];
        $id = $comision['id'];
        $fecha_resolucion = $comision['Fecha_resolucion'];
        $elaboro = $comision['Elaboro'];
        $cedula = $comision['cedula'];
        $facultad = $comision['Facultad'];
        $depto = $comision['Depto'];
        $nombre = $comision['nombre'];
        $titulo = $comision['titulo'];
        $puntos_estudio = $comision['Puntosestudio'];
        $puntos_experiencia = $comision['puntosexper'];
        $categoria = $comision['categoria'];
        $anio = $comision['anio'];
        $periodo = $comision['periodo'];
        $asignado = $comision['asignado'];
        $email = $comision['email'];
        // Crear instancia de PHPMailer
        $mail = new PHPMailer(true);

        try {
            // Configuración del servidor SMTP
            $mail->SMTPDebug = 0; // Cambia a 2 para ver los mensajes de depuración
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
           $mail->Username   =  $config['smtp_username'];
            $mail->Password   =  $config['smtp_password'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // Opciones SSL para mayor compatibilidad
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
  $mail->CharSet = 'UTF-8';
            // Configurar destinatarios
            $mail->setFrom($config['smtp_username'], 'Notificaciones CIARP');
            $mail->addAddress($mail, $nombre_completo);
        
            // Agregar copias (CC)
         
            // Contenido del correo
            $mail->isHTML(true);
            $mail->Subject = 'Notificación Resolución VRA N°'.$numero_resolucion.' de  '. $fecha_resolucion .' - '.$nombre;
            $mail->Body    = "<p>Atento saludo</p>


<p>Por medio del presente, remito la RESOLUCIÓN VRA N° $numero_resolucion de $fecha_resolucion, por la cual se autoriza una comisión académica en el territorio nacional al profesor(a)  $nombre , en atención a las solicitud allegada a la Vicerrectoría Académica. Lo anterior, con el fin de comunicar a través de este medio electrónico el precitado acto administrativo</p>



<p>Es preciso recalcar el deber especial del comisionado  la entrega en físico a esta Vicerrectoría, de la copia del informe de la comisión que le ha sido autorizada, una vez haya culminado esta, lo anterior en cumplimiento de la Resolución Rectoral 901 de 2023 </p>
<p>Universitariamente,</p>

<p><strong>AIDA PATRICIA GONZÁLEZ NIEVA</strong><br>Vicerrectora Académica</p>

<p>Elaboró: $elaboro.</p>
";
            // Enviar el correo
            $mail->send();
            
            
            // Realizar el INSERT después de enviar el correo
        $fecha_actual = date('Y-m-d H:i:s');
        $update_sql = "UPDATE puntos SET notificado = 1, fecha_notificacion = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $fecha_actual, $id);
        $update_stmt->execute();

            if ($update_stmt->affected_rows > 0) {
                echo "<br>notificado correctamente.";
            } else {
                echo "<br>Error al acutalizar comunicacion.";
            }
            echo 'Correo enviado correctamente a ' . $nombre;
            
        } catch (Exception $e) {
            echo "No se pudo enviar el correo: {$mail->ErrorInfo}";
        }
    } else {
        echo "No se encontraron datos para el ID proporcionado.";
    }

    // Cerrar la conexión
    $conn->close();
} else {
    echo "ID  no proporcionado.";
}
echo '<br><a href="' . $_SERVER['HTTP_REFERER'] . '">Volver a la página anterior</a>';
?>