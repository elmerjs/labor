<?php
require 'conn.php'; // Asegúrate que la ruta a conn.php sea la correcta según tu estructura de carpetas

// 1. Capturamos el ID
$id_resolucion = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : '';

if (empty($id_resolucion)) {
    die("<div class='alert alert-danger'>Error: No se recibió el ID de la resolución.</div>");
}

// 2. Consulta
$sql = "SELECT id, nombre, Depto, produccion_academica, 
               puntosprodasig, Puntosestudio, puntosestudiop, 
               puntoscategoria, puntosexper, asignado
        FROM docentes 
        WHERE Resolucion = '$id_resolucion'
        ORDER BY nombre ASC";

$result = mysqli_query($conn, $sql);

// Arrays de errores
$errores_produccion = [];
$errores_totales = [];

if ($result && mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        
        // AUDITORÍA 1: Producción
        preg_match_all('/^\s*Puntos:\s*([\d.]+)/m', $row['produccion_academica'], $matches);
        $suma_texto = array_sum($matches[1]);
        $puntos_prod_sql = (float)$row['puntosprodasig'];
        $dif_prod = round($suma_texto - $puntos_prod_sql, 2);

        if (abs($dif_prod) > 0.01) {
            $row['calc_suma_texto'] = $suma_texto;
            $row['calc_dif_prod'] = $dif_prod;
            $errores_produccion[] = $row;
        }

        // AUDITORÍA 2: Totales
        $suma_componentes = (float)$row['Puntosestudio'] + (float)$row['puntosestudiop'] + 
                            (float)$row['puntoscategoria'] + (float)$row['puntosexper'] + 
                            (float)$row['puntosprodasig'];
        $asignado_sql = (float)$row['asignado'];
        $dif_total = round($suma_componentes - $asignado_sql, 2);

        if (abs($dif_total) > 0.1) {
            $row['calc_suma_componentes'] = $suma_componentes;
            $row['calc_dif_total'] = $dif_total;
            $errores_totales[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Auditoría - Resolución <?php echo $id_resolucion; ?></title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script defer src="https://use.fontawesome.com/releases/v5.15.4/js/all.js"></script>
    
    <style>
        /* ESTILOS COMPACTOS Y ENCUADRADOS */
        body { background-color: #e9ebee; font-size: 12px; } /* Fondo un poco más oscuro para resaltar el cuadro */
        
        .audit-wrapper {
            margin-top: 30px; /* Espacio para separar del header */
            margin-bottom: 50px;
        }

        .audit-card { 
            background: white; 
            padding: 15px 20px; 
            border-radius: 8px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.15); /* Sombra más pronunciada para efecto de tarjeta */
            border-top: 4px solid #8B0000; /* Detalle estético superior */
        }

        /* Encabezados */
        h3 { margin-top: 5px; margin-bottom: 15px; font-size: 18px; font-weight: bold; color: #333; }
        .btn-sm-custom { padding: 4px 12px; font-size: 12px; margin-left: 5px; }

        /* Pestañas */
        .nav-tabs { margin-bottom: 15px; border-bottom: 1px solid #ddd; }
        .nav-tabs > li > a { padding: 8px 15px; font-size: 13px; color: #666; }
        .nav-tabs > li.active > a, .nav-tabs > li.active > a:focus, .nav-tabs > li.active > a:hover { 
            border-top: 3px solid #8B0000; color: #8B0000; font-weight: bold; background: #fff;
        }

        /* Tabla Compacta */
        .table-condensed > thead > tr > th { 
            background-color: #f5f5f5; /* Encabezado gris claro, más limpio */
            color: #333; 
            border-bottom: 2px solid #ddd;
            text-align: center; 
            padding: 6px; 
            font-size: 12px;
        }
        .table-condensed > tbody > tr > td {
            padding: 4px 6px; 
            vertical-align: middle;
            font-size: 12px;
            border-bottom: 1px solid #eee;
        }

        /* Estilos de Texto */
        .text-num { font-family: 'Courier New', monospace; font-weight: bold; font-size: 1.1em; color: #444; }
        .depto-text { display: block; font-size: 0.85em; color: #888; margin-top: 2px; }
        
        /* Alertas */
        .alert-compact { padding: 8px 15px; margin-bottom: 15px; font-size: 12px; border-radius: 4px; }
        .bg-error { background-color: #fff5f5; }
        .badge-error { background: #d9534f; font-size: 10px; margin-left: 5px; }
    </style>
</head>
<body>

<?php require('include/headerz.php'); ?>
<br><br>
<div class="container audit-wrapper">
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            
            <div class="audit-card">
                
                <div class="row" style="margin-bottom: 10px;">
                    <div class="col-xs-7">
                        <h3><i class="fas fa-search-dollar"></i> Auditoría: Res. <?php echo $id_resolucion; ?></h3>
                    </div>
                    <div class="col-xs-5 text-right">
                        <button onclick="window.location.href='./dt_ss/index.php';" class="btn btn-default btn-sm btn-sm-custom">
                            <i class="fas fa-arrow-left"></i> Volver
                        </button>
                        <button onclick="window.print();" class="btn btn-primary btn-sm btn-sm-custom">
                            <i class="fas fa-print"></i> Imprimir
                        </button>
                    </div>
                </div>

                <ul class="nav nav-tabs" role="tablist">
                    <li role="presentation" class="active">
                        <a href="#tab_produccion" aria-controls="tab_produccion" role="tab" data-toggle="tab">
                            Producción vs Texto 
                            <?php if(count($errores_produccion) > 0): ?>
                                <span class="badge badge-error"><?php echo count($errores_produccion); ?></span>
                            <?php else: ?>
                                <i class="fas fa-check text-success" style="margin-left:5px;"></i>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#tab_totales" aria-controls="tab_totales" role="tab" data-toggle="tab">
                            Suma de Totales
                            <?php if(count($errores_totales) > 0): ?>
                                <span class="badge badge-error"><?php echo count($errores_totales); ?></span>
                            <?php else: ?>
                                <i class="fas fa-check text-success" style="margin-left:5px;"></i>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    
                    <div role="tabpanel" class="tab-pane active" id="tab_produccion">
                        <div class="alert alert-info alert-compact">
                            <i class="fas fa-info-circle"></i> Compara la suma de puntos encontrados en el texto vs. la columna <code>puntosprodasig</code>.
                        </div>

                        <table class="table table-condensed table-hover">
                            <thead>
                                <tr>
                                    <th width="40%" class="text-left">Docente</th>
                                    <th width="15%">Columna SQL</th>
                                    <th width="15%">Suma Texto</th>
                                    <th width="15%">Diferencia</th>
                                    <th width="15%">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($errores_produccion)): ?>
                                    <tr><td colspan="5" class="text-center text-success" style="padding: 20px;">Todo correcto.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($errores_produccion as $e): ?>
                                        <tr class="bg-error">
                                            <td>
                                                <strong><?php echo $e['nombre']; ?></strong>
                                                <span class="depto-text"><?php echo substr($e['Depto'], 0, 45); ?>...</span>
                                            </td>
                                            <td class="text-center text-num"><?php echo number_format($e['puntosprodasig'], 2); ?></td>
                                            <td class="text-center text-num text-primary"><?php echo number_format($e['calc_suma_texto'], 2); ?></td>
                                            <td class="text-center text-num text-danger">
                                                <?php echo ($e['calc_dif_prod'] > 0 ? "+" : "") . number_format($e['calc_dif_prod'], 2); ?>
                                            </td>
                                            <td class="text-center"><span class="label label-danger">Revisar</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div role="tabpanel" class="tab-pane" id="tab_totales">
                        <div class="alert alert-warning alert-compact">
                            <i class="fas fa-filter"></i> Verifica si la suma de los componentes coincide con el total <code>asignado</code>.
                        </div>

                        <table class="table table-condensed table-hover">
                            <thead>
                                <tr>
                                    <th width="35%" class="text-left">Docente</th>
                                    <th width="30%">Desglose (Est + Cat + Exp + Prod)</th>
                                    <th width="12%">Suma Calc.</th>
                                    <th width="12%">Asignado</th>
                                    <th width="11%">Dif.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($errores_totales)): ?>
                                    <tr><td colspan="5" class="text-center text-success" style="padding: 20px;">Todo correcto.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($errores_totales as $e): ?>
                                        <tr class="bg-error">
                                            <td><strong><?php echo $e['nombre']; ?></strong></td>
                                            <td style="font-size: 10px; color:#666;">
                                                E:<b><?php echo number_format($e['Puntosestudio']+$e['puntosestudiop'],1); ?></b> | 
                                                C:<b><?php echo number_format($e['puntoscategoria'],1); ?></b> | 
                                                X:<b><?php echo number_format($e['puntosexper'],1); ?></b> | 
                                                P:<b><?php echo number_format($e['puntosprodasig'],1); ?></b>
                                            </td>
                                            <td class="text-center text-num text-primary">
                                                <?php echo number_format($e['calc_suma_componentes'], 2); ?>
                                            </td>
                                            <td class="text-center text-num">
                                                <?php echo number_format($e['asignado'], 2); ?>
                                            </td>
                                            <td class="text-center text-num text-danger">
                                                <?php echo ($e['calc_dif_total'] > 0 ? "+" : "") . number_format($e['calc_dif_total'], 2); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div> 
            </div> </div>
    </div>
</div>

</body>
</html>