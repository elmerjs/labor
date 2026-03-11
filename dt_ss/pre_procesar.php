<?php
// 1. CONFIGURACIÓN DE BUFFERS
set_time_limit(0);
ini_set('output_buffering', 'off');
ini_set('zlib.output_compression', false);
while (@ob_end_flush());
ob_implicit_flush(true);

// 2. ENCABEZADO HTML
echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Procesando automatización CIARP...</title>
    <link href='https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&display=swap' rel='stylesheet'>
    <style>
        body { background: #0F172A; font-family: 'JetBrains Mono', monospace; padding: 20px; color: #A7F3D0; }
        #output { white-space: pre-wrap; word-wrap: break-word; line-height: 1.5; }
        .success { color: #34D399; }
        .error { color: #F87171; }
        .info { color: #60A5FA; }
        .buttons { margin-top: 30px; display: none; text-align: center; }
        .btn { 
            padding: 12px 25px; border-radius: 30px; text-decoration: none; font-weight: bold;
            margin: 0 10px; display: inline-block; font-family: Arial, sans-serif;
            transition: all 0.2s;
        }
        .btn-primary { background: #2563EB; color: white; }
        .btn-primary:hover { background: #1D4ED8; }
        .btn-success { background: #059669; color: white; }
        .btn-success:hover { background: #047857; }
        .btn-disabled { background: #4B5563; color: #9CA3AF; cursor: not-allowed; }
    </style>
</head>
<body>
<div id='output'>";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // === NUEVO: IDENTIFICAR EL ORIGEN ===
    // Si viene del index, regresamos al index. Por defecto, vamos al dashboard.
    $url_origen = (isset($_POST['origen']) && $_POST['origen'] === 'index') ? 'index.php' : 'dashboard.php';

    $tempDir = __DIR__ . '/temp/';
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0777, true);
    }

    $simpleExcelPath = $tempDir . 'cedulas_' . time() . '.xlsx';
    $jsonPath = $tempDir . 'metadata_' . time() . '.json';
    
    // Validación de Subida Segura
    if (move_uploaded_file($_FILES['file']['tmp_name'], $simpleExcelPath)) {
        
        file_put_contents($jsonPath, json_encode($_POST));

        $pythonScript = __DIR__ . '/automatizador.py';
        
        // Seguridad: escapeshellarg
        $cmdScript = escapeshellarg($pythonScript);
        $cmdJson = escapeshellarg($jsonPath);
        $cmdExcel = escapeshellarg($simpleExcelPath);
        
        $command = "python -u $cmdScript $cmdJson $cmdExcel 2>&1";
        
        echo "<span class='info'>🔧 Iniciando proceso de auditoría y vinculación...</span>\n";
        flush();
        
        $process = popen($command, 'r');
        if (is_resource($process)) {
            $idResolucion = null;
            
            while (!feof($process)) {
                $buffer = fgets($process);
                if ($buffer !== false) {
                    $line = htmlspecialchars(trim($buffer));
                    if (empty($line)) continue;
                    
                    $class = '';
                    if (strpos($line, '✅') !== false) $class = 'success';
                    else if (strpos($line, '❌') !== false) $class = 'error';
                    else if (strpos($line, '🔍') !== false || strpos($line, '📤') !== false || strpos($line, '🤖') !== false) $class = 'info';
                    
                    if (preg_match('/ID_RESOLUCION:\s*(\d+)/i', $line, $matches)) {
                        $idResolucion = $matches[1];
                    }
                    
                    echo "<span class='$class'>$line</span>\n";
                    flush();
                }
            }
            
            pclose($process);
            
            @unlink($simpleExcelPath);
            @unlink($jsonPath);
            
            echo "</div><div class='buttons' id='buttons'>";
            
            // === BOTÓN DINÁMICO ===
            echo "<a href='$url_origen' class='btn btn-primary'>🏠 Volver</a>";
            
            if ($idResolucion) {
                echo "<a href='../listardocentes.php?numero=$idResolucion' class='btn btn-success'>👥 Ver docentes procesados</a>";
            } else {
                echo "<span class='btn btn-disabled'>⚠️ Error: No se pudo obtener el ID</span>";
            }
            echo "</div>";
            
            echo "<script>
                document.getElementById('buttons').style.display = 'block';
                window.scrollTo(0, document.body.scrollHeight);
            </script>";
            
        } else {
            echo "<span class='error'>❌ Error del servidor: No se pudo iniciar el motor de Python.</span>\n";
        }
    } else {
        echo "<span class='error'>❌ Error: No se pudo cargar el archivo Excel al servidor.</span>\n";
        echo "</div><div class='buttons' style='display:block;'><a href='$url_origen' class='btn btn-primary'>Volver</a></div>";
    }
} else {
    echo "<span class='error'>❌ Acceso denegado.</span>\n";
}
?>
</body>
</html>