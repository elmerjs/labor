<?php
// auditoria_puntos.php
require 'conn.php'; 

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

// Inclusión del Header (Abre <html>, <body> y el contenedor <main>)
require('include/headerz.php'); 
?>

<style>
    /* Variables de color heredadas del headerz */
    .audit-card {
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-light);
        border-top: 5px solid var(--primary);
        max-width: 1000px;
        margin: 0 auto; /* Centrar la tarjeta */
    }

    .audit-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .audit-header h3 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary);
        margin: 0;
    }

    .btn-custom-outline {
        background: transparent;
        border: 1px solid var(--border-light);
        color: var(--text-dark);
        padding: 8px 20px;
        border-radius: 30px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-custom-outline:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    .btn-custom-print {
        background: var(--primary);
        color: white;
        border: none;
        padding: 8px 20px;
        border-radius: 30px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-custom-print:hover { background: var(--primary-dark); transform: translateY(-1px); }

    /* Diseño de Pestañas (Tabs) Bootstrap 5 */
    .nav-tabs-custom {
        border-bottom: 2px solid var(--border-light);
        margin-bottom: 20px;
    }
    .nav-tabs-custom .nav-link {
        color: #64748B;
        font-weight: 600;
        border: none;
        padding: 12px 20px;
        background: transparent;
        margin-bottom: -2px; /* Superponer el borde inferior */
        border-bottom: 3px solid transparent;
        transition: all 0.2s;
    }
    .nav-tabs-custom .nav-link:hover { color: var(--primary); }
    .nav-tabs-custom .nav-link.active {
        color: var(--primary);
        border-bottom: 3px solid var(--accent);
    }

    /* Tablas */
    .table-audit { border-collapse: separate; border-spacing: 0; }
    .table-audit thead th {
        background-color: #F8FAFC;
        color: var(--text-dark);
        font-size: 0.85rem;
        text-transform: uppercase;
        padding: 12px 10px;
        border-bottom: 2px solid var(--border-light);
    }
    .table-audit tbody td {
        vertical-align: middle;
        padding: 12px 10px;
        font-size: 0.9rem;
        border-bottom: 1px solid var(--border-light);
    }
    
    /* Tipografías y ayudas visuales */
    .text-num { font-family: 'Courier New', monospace; font-weight: 700; font-size: 1rem; }
    .depto-text { display: block; font-size: 0.8rem; color: #64748B; margin-top: 2px; }
    .badge-error-count {
        background: var(--accent);
        color: white;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        margin-left: 8px;
    }
    .row-error { background-color: #FEF2F2; }
    .status-badge {
        background: var(--accent);
        color: white;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    .alert-custom {
        background-color: #EFF6FF;
        border-left: 4px solid var(--primary);
        padding: 15px 20px;
        border-radius: 8px;
        color: var(--primary-dark);
        margin-bottom: 20px;
        font-size: 0.9rem;
    }
</style>

<div class="container-fluid">
    <div class="audit-card">
        
        <div class="audit-header">
            <h3><i class="fas fa-search-dollar me-2"></i> Auditoría: Res. <?php echo htmlspecialchars($id_resolucion); ?></h3>
            <div>
                <a href="./dt_ss/index.php" class="btn-custom-outline me-2"><i class="fas fa-arrow-left"></i> Volver</a>
                <button onclick="window.print();" class="btn-custom-print"><i class="fas fa-print"></i> Imprimir</button>
            </div>
        </div>

        <ul class="nav nav-tabs nav-tabs-custom" id="auditTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-produccion-btn" data-bs-toggle="tab" data-bs-target="#tab-produccion" type="button" role="tab" aria-controls="tab-produccion" aria-selected="true">
                    Producción vs Texto
                    <?php if(count($errores_produccion) > 0): ?>
                        <span class="badge-error-count"><?php echo count($errores_produccion); ?></span>
                    <?php else: ?>
                        <i class="fas fa-check-circle text-success ms-2"></i>
                    <?php endif; ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-totales-btn" data-bs-toggle="tab" data-bs-target="#tab-totales" type="button" role="tab" aria-controls="tab-totales" aria-selected="false">
                    Suma de Totales
                    <?php if(count($errores_totales) > 0): ?>
                        <span class="badge-error-count"><?php echo count($errores_totales); ?></span>
                    <?php else: ?>
                        <i class="fas fa-check-circle text-success ms-2"></i>
                    <?php endif; ?>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="auditTabsContent">
            
            <div class="tab-pane fade show active" id="tab-produccion" role="tabpanel" aria-labelledby="tab-produccion-btn">
                <div class="alert-custom">
                    <i class="fas fa-info-circle me-2"></i> Compara la suma de puntos encontrados en el texto vs. la columna <code>puntosprodasig</code>.
                </div>

                <div class="table-responsive">
                    <table class="table table-audit">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Docente</th>
                                <th class="text-center" style="width: 15%;">Columna SQL</th>
                                <th class="text-center" style="width: 15%;">Suma Texto</th>
                                <th class="text-center" style="width: 15%;">Diferencia</th>
                                <th class="text-center" style="width: 15%;">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($errores_produccion)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-success py-5">
                                        <i class="fas fa-check-circle fa-3x mb-3"></i><br>
                                        <span class="fw-bold" style="font-size: 1.1rem;">Todo correcto en Producción.</span>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($errores_produccion as $e): ?>
                                    <tr class="row-error">
                                        <td>
                                            <strong class="text-dark"><?php echo $e['nombre']; ?></strong>
                                            <span class="depto-text"><?php echo substr($e['Depto'], 0, 45); ?>...</span>
                                        </td>
                                        <td class="text-center text-num"><?php echo number_format($e['puntosprodasig'], 2); ?></td>
                                        <td class="text-center text-num" style="color: var(--primary);"><?php echo number_format($e['calc_suma_texto'], 2); ?></td>
                                        <td class="text-center text-num text-danger">
                                            <?php echo ($e['calc_dif_prod'] > 0 ? "+" : "") . number_format($e['calc_dif_prod'], 2); ?>
                                        </td>
                                        <td class="text-center"><span class="status-badge">Revisar</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-totales" role="tabpanel" aria-labelledby="tab-totales-btn">
                <div class="alert-custom" style="background-color: #FFFBEB; border-color: #F59E0B; color: #B45309;">
                    <i class="fas fa-filter me-2"></i> Verifica si la suma de los componentes coincide con el total <code>asignado</code>.
                </div>

                <div class="table-responsive">
                    <table class="table table-audit">
                        <thead>
                            <tr>
                                <th style="width: 35%;">Docente</th>
                                <th style="width: 30%;">Desglose (Est + Cat + Exp + Prod)</th>
                                <th class="text-center" style="width: 12%;">Suma Calc.</th>
                                <th class="text-center" style="width: 12%;">Asignado</th>
                                <th class="text-center" style="width: 11%;">Dif.</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($errores_totales)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-success py-5">
                                        <i class="fas fa-check-circle fa-3x mb-3"></i><br>
                                        <span class="fw-bold" style="font-size: 1.1rem;">Todos los totales son correctos.</span>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($errores_totales as $e): ?>
                                    <tr class="row-error">
                                        <td><strong class="text-dark"><?php echo $e['nombre']; ?></strong></td>
                                        <td style="font-size: 0.8rem; color:#64748B;">
                                            E: <b class="text-dark"><?php echo number_format($e['Puntosestudio']+$e['puntosestudiop'],1); ?></b> | 
                                            C: <b class="text-dark"><?php echo number_format($e['puntoscategoria'],1); ?></b> | 
                                            X: <b class="text-dark"><?php echo number_format($e['puntosexper'],1); ?></b> | 
                                            P: <b class="text-dark"><?php echo number_format($e['puntosprodasig'],1); ?></b>
                                        </td>
                                        <td class="text-center text-num" style="color: var(--primary);">
                                            <?php echo number_format($e['calc_suma_componentes'], 2); ?>
                                        </td>
                                        <td class="text-center text-num text-dark">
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

        </div> </div> </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

</main>
</body>
</html>