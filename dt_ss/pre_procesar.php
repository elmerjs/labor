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
    <title>Procesando automatización...</title>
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
        }
        .btn-primary { background: #2563EB; color: white; }
        .btn-success { background: #059669; color: white; }
        .btn-disabled { background: #4B5563; color: #9CA3AF; cursor: not-allowed; }
    </style>
</head>
<body>
<div id='output'>";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tempDir = __DIR__ . '/temp/';
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0777, true);
    }

    $simpleExcelPath = $tempDir . 'cedulas_' . time() . '.xlsx';
    move_uploaded_file($_FILES['file']['tmp_name'], $simpleExcelPath);

    $jsonPath = $tempDir . 'metadata_' . time() . '.json';
    file_put_contents($jsonPath, json_encode($_POST));

    $pythonScript = __DIR__ . '/automatizador.py';
    
    // Forzar salida sin buffer en Python con -u
    $command = "python -u \"$pythonScript\" \"$jsonPath\" \"$simpleExcelPath\" 2>&1";
    
    echo "<span class='info'>🔧 Iniciando proceso...</span>\n";
    flush();
    
    // Ejecutar y mostrar en tiempo real
    $process = popen($command, 'r');
    if (is_resource($process)) {
        $idResolucion = null;
        
        while (!feof($process)) {
            $buffer = fgets($process);
            if ($buffer !== false) {
                $line = htmlspecialchars(trim($buffer));
                if (empty($line)) continue;
                
                // Detectar tipo de línea
                $class = '';
                if (strpos($line, '✅') !== false) $class = 'success';
                else if (strpos($line, '❌') !== false) $class = 'error';
                else if (strpos($line, '🔍') !== false || strpos($line, '📤') !== false) $class = 'info';
                
                // Buscar ID de resolución
                if (preg_match('/ID_RESOLUCION:\s*(\d+)/i', $line, $matches)) {
                    $idResolucion = $matches[1];
                }
                
                echo "<span class='$class'>$line</span>\n";
                flush();
            }
        }
        
        pclose($process);
        
        // Limpiar archivos temporales
        @unlink($simpleExcelPath);
        @unlink($jsonPath);
        
        // Mostrar botones
        echo "</div><div class='buttons' id='buttons'>";
        echo "<a href='index.php' class='btn btn-primary'>📤 Cargar otro Excel</a>";
        
        if ($idResolucion) {
            echo "<a href='../listardocentes.php?numero=$idResolucion' class='btn btn-success'>👥 Ver docentes de esta resolución</a>";
        } else {
            echo "<span class='btn btn-disabled'>⚠️ No se pudo obtener ID</span>";
        }
        echo "</div>";
        
        echo "<script>
            document.getElementById('buttons').style.display = 'block';
            window.scrollTo(0, document.body.scrollHeight);
        </script>";
        
    } else {
        echo "<span class='error'>❌ Error al ejecutar Python</span>\n";
    }
}
?>
</body>
</html>