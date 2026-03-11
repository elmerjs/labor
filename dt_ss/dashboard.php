<?php
require './../conn.php';
require('../include/headerz.php'); 

// ==========================================
// 1. SELECTORES GLOBALES (PERIODO Y VINCULACIÓN)
// ==========================================
$sql_periodos = "SELECT DISTINCT Vigencia, Periodo FROM Resolucion ORDER BY Vigencia DESC, Periodo DESC";
$periodos_disponibles = $conn->query($sql_periodos);

if (isset($_GET['filtro_periodo'])) {
    list($vigencia_actual, $periodo_actual) = explode('-', $_GET['filtro_periodo']);
} else {
    $vigencia_actual = date('Y');
    $periodo_actual = (date('n') <= 6) ? 'I' : 'II';
}

$filtro_vinculacion = isset($_GET['vinculacion']) ? $_GET['vinculacion'] : 'Todas';

$sql_vinc_res = ($filtro_vinculacion !== 'Todas') ? " AND Vinculacion = '$filtro_vinculacion'" : "";
$sql_vinc_doc = ($filtro_vinculacion !== 'Todas') ? " AND r.Vinculacion = '$filtro_vinculacion'" : "";

// ==========================================
// 2. ESTADÍSTICAS PARA LOS BOTONES DEL FILTRO
// ==========================================
$stats_vinc = [
    'Todas' => ['res' => 0, 'doc' => 0],
    'Catedra' => ['res' => 0, 'doc' => 0],
    'Ocasional' => ['res' => 0, 'doc' => 0],
    'Planta' => ['res' => 0, 'doc' => 0]
];
$sql_stats = "SELECT r.Vinculacion, COUNT(DISTINCT r.Id_resolucion) as cant_res, COUNT(d.id) as cant_doc 
              FROM Resolucion r 
              LEFT JOIN docentes d ON r.Id_resolucion = d.Resolucion 
              WHERE r.Vigencia = '$vigencia_actual' AND r.Periodo = '$periodo_actual' 
              GROUP BY r.Vinculacion";
$res_stats = $conn->query($sql_stats);
if($res_stats) {
    while($row = $res_stats->fetch_assoc()) {
        $v = $row['Vinculacion'];
        if(isset($stats_vinc[$v])) {
            $stats_vinc[$v]['res'] = $row['cant_res'];
            $stats_vinc[$v]['doc'] = $row['cant_doc'];
        }
        $stats_vinc['Todas']['res'] += $row['cant_res'];
        $stats_vinc['Todas']['doc'] += $row['cant_doc'];
    }
}

// ==========================================
// 3. CONSULTAS KPIs FILTRADAS
// ==========================================
$sql_res = "SELECT COUNT(*) as total FROM Resolucion WHERE Vigencia = '$vigencia_actual' AND Periodo = '$periodo_actual' $sql_vinc_res";
$total_resoluciones = $conn->query($sql_res)->fetch_assoc()['total'] ?? 0;

$sql_doc = "SELECT COUNT(d.id) as total FROM docentes d INNER JOIN Resolucion r ON d.Resolucion = r.Id_resolucion WHERE r.Vigencia = '$vigencia_actual' AND r.Periodo = '$periodo_actual' $sql_vinc_doc";
$total_docentes = $conn->query($sql_doc)->fetch_assoc()['total'] ?? 0;

$sql_pend = "SELECT COUNT(d.id) as total FROM docentes d INNER JOIN Resolucion r ON d.Resolucion = r.Id_resolucion WHERE (d.notificado = 0 OR d.notificado IS NULL) AND r.Vigencia = '$vigencia_actual' AND r.Periodo = '$periodo_actual' $sql_vinc_doc";
$total_pendientes = $conn->query($sql_pend)->fetch_assoc()['total'] ?? 0;

// ==========================================
// 4. RESOLUCIONES AGRUPADAS POR MES
// ==========================================
$sql_resoluciones = "SELECT Id_resolucion, numero_resolucion, Fecha_resolucion, Vinculacion 
                     FROM Resolucion 
                     WHERE Vigencia = '$vigencia_actual' AND Periodo = '$periodo_actual' $sql_vinc_res
                     ORDER BY Fecha_resolucion DESC, Id_resolucion DESC";
$result_resoluciones = $conn->query($sql_resoluciones);

$meses_espanol = [
    '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
    '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
    '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
];

$resoluciones_agrupadas = [];
if ($result_resoluciones && $result_resoluciones->num_rows > 0) {
    while ($row = $result_resoluciones->fetch_assoc()) {
        $mes_num = date('m', strtotime($row['Fecha_resolucion']));
        $nombre_mes = $meses_espanol[$mes_num];
        $resoluciones_agrupadas[$nombre_mes][] = $row;
    }
}

// ==========================================
// 5. DATOS INICIALES GRÁFICOS
// ==========================================
$labels_fac = []; $data_fac = []; $labels_dep = []; $data_dep = [];

$res_fac = $conn->query("SELECT d.Facultad, COUNT(d.id) as cant FROM docentes d INNER JOIN Resolucion r ON d.Resolucion = r.Id_resolucion WHERE r.Vigencia = '$vigencia_actual' AND r.Periodo = '$periodo_actual' $sql_vinc_doc GROUP BY d.Facultad ORDER BY cant DESC");
if($res_fac) { 
    while($row = $res_fac->fetch_assoc()) { 
        $fac = $row['Facultad'];
        if (stripos($fac, 'Agrarias') !== false) $nombre_limpio = 'Agrarias';
        elseif (stripos($fac, 'Salud') !== false) $nombre_limpio = 'Salud';
        elseif (stripos($fac, 'Contables') !== false) $nombre_limpio = 'FCCEA';
        elseif (stripos($fac, 'Humanas') !== false) $nombre_limpio = 'Humanas';
        elseif (stripos($fac, 'Naturales') !== false || stripos($fac, 'Exactas') !== false) $nombre_limpio = 'Facned';
        elseif (stripos($fac, 'Derecho') !== false) $nombre_limpio = 'Derecho';
        elseif (stripos($fac, 'Civil') !== false) $nombre_limpio = 'Ing. Civil';
        elseif (stripos($fac, 'Electrón') !== false || stripos($fac, 'Electron') !== false) $nombre_limpio = 'FIET';
        elseif (stripos($fac, 'Artes') !== false) $nombre_limpio = 'Artes';
        else $nombre_limpio = trim(str_replace('Facultad de ', '', $fac));
        
        $labels_fac[] = $nombre_limpio; 
        $data_fac[] = $row['cant']; 
    } 
}

$res_dep = $conn->query("SELECT d.Depto, COUNT(d.id) as cant FROM docentes d INNER JOIN Resolucion r ON d.Resolucion = r.Id_resolucion WHERE r.Vigencia = '$vigencia_actual' AND r.Periodo = '$periodo_actual' $sql_vinc_doc GROUP BY d.Depto ORDER BY cant DESC LIMIT 8");
if($res_dep) { 
    while($row = $res_dep->fetch_assoc()) { 
        $depto_limpio = trim(str_ireplace('Departamento de ', '', $row['Depto']));
        if (mb_strlen($depto_limpio) > 35) { $depto_limpio = mb_substr($depto_limpio, 0, 35) . '...'; }
        $labels_dep[] = $depto_limpio; 
        $data_dep[] = $row['cant']; 
    } 
}
?>

<style>
    :root { --uc-blue: rgb(0, 42, 158); --uc-red: rgb(229, 39, 36); }
    /* KPIs compactados */
    .kpi-card { background: white; border-radius: 12px; padding: 16px 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; height: 100%; transition: all 0.3s; }
    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
    .border-blue { border-bottom: 4px solid var(--uc-blue); } .border-green { border-bottom: 4px solid #10b981; } .border-warning { border-bottom: 4px solid #f59e0b; }
    .kpi-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .bg-icon-blue { background: rgba(0, 42, 158, 0.1); color: var(--uc-blue); } .bg-icon-green { background: rgba(16, 185, 129, 0.1); color: #10b981; } .bg-icon-warning { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
    .kpi-title { font-size: 0.75rem; font-weight: 600; color: #64748b; text-transform: uppercase; margin-bottom: 2px; }
    .kpi-value { font-size: 1.6rem; font-weight: 700; color: #1e293b; line-height: 1; margin-bottom: 0; transition: color 0.3s;}
    
    .dashboard-panel { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
    .quick-action-btn { width: 28px; height: 28px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; color: white; transition: all 0.2s; text-decoration: none; font-size: 0.8rem;}
    .quick-action-btn:hover { color: white; transform: scale(1.1); }
    
    .res-link { cursor: pointer; color: var(--uc-blue); padding: 4px 8px; border-radius: 6px; transition: 0.2s; }
    .res-link:hover { background: #eff6ff; }

    .accordion-item { border: 1px solid #e2e8f0; border-radius: 12px !important; overflow: hidden; margin-bottom: 8px; }
    .accordion-button { font-weight: 600; font-size: 0.9rem; color: var(--uc-blue); background-color: #f8fafc; padding: 10px 16px; }
    .accordion-button:not(.collapsed) { background-color: #eff6ff; color: var(--uc-blue); box-shadow: none; }
    .accordion-button:focus { box-shadow: none; border-color: rgba(0,42,158,0.1); }
    .accordion-body { padding: 0; }

    /* Filtros compactados */
    .filter-group { background: white; padding: 3px; border-radius: 10px; border: 1px solid var(--border-light); box-shadow: var(--shadow-sm); display: inline-flex; flex-wrap: wrap; gap: 3px; }
    .filter-btn { border: none; background: transparent; color: #64748B; padding: 5px 10px; border-radius: 6px; font-weight: 600; font-size: 0.8rem; transition: all 0.2s; text-decoration: none; display: flex; align-items: center; gap: 5px; }
    .filter-btn:hover { color: var(--uc-blue); background: #F8FAFC; }
    .filter-btn.active { background: var(--uc-blue); color: white; box-shadow: 0 2px 4px rgba(0, 42, 158, 0.2); pointer-events: none; }
    .filter-badge { background: #E2E8F0; color: #475569; padding: 1px 5px; border-radius: 20px; font-size: 0.7rem; transition: all 0.2s; }
    .filter-btn.active .filter-badge { background: rgba(255,255,255,0.2); color: white; }
    /* Scroll personalizado y elegante para las resoluciones */
    .scroll-resoluciones {
        max-height: 320px; /* Altura máxima para alinear con los gráficos */
        overflow-y: auto;
        padding-right: 5px;
    }
    .scroll-resoluciones::-webkit-scrollbar { width: 6px; }
    .scroll-resoluciones::-webkit-scrollbar-track { background: #f8fafc; border-radius: 4px; }
    .scroll-resoluciones::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    .scroll-resoluciones::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
</style>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

<div class="container-fluid px-4 py-3">
    
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h4 class="fw-bold mb-0" style="color: var(--uc-blue);">
                <i class="fas fa-chart-pie me-2"></i>Métricas <span id="titulo-contexto" class="text-secondary" style="font-size: 1.1rem;">Generales</span>
            </h4>
        </div>
        
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="filter-group m-0">
                <?php 
                $tipos = [
                    'Todas' => ['icon' => 'fa-layer-group', 'label' => 'Total'],
                    'Catedra' => ['icon' => 'fa-chalkboard-teacher', 'label' => 'Cátedra'],
                    'Ocasional' => ['icon' => 'fa-briefcase', 'label' => 'Ocasional'],
                    'Planta' => ['icon' => 'fa-building', 'label' => 'Planta']
                ];
                foreach($tipos as $key => $tipo): 
                    $act = ($filtro_vinculacion === $key) ? 'active' : '';
                    $res_count = $stats_vinc[$key]['res'];
                ?>
                <a href="?filtro_periodo=<?= $vigencia_actual.'-'.$periodo_actual ?>&vinculacion=<?= $key ?>" 
                   class="filter-btn <?= $act ?>" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Ver <?= $tipo['label'] ?>">
                    <i class="fas <?= $tipo['icon'] ?>"></i> <?= $tipo['label'] ?> 
                    <span class="filter-badge"><?= $res_count ?> Res.</span>
                </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="dashboard.php" class="bg-white px-2 py-0 rounded-pill shadow-sm border d-flex align-items-center m-0" style="height: 32px;">
                <input type="hidden" name="vinculacion" value="<?= htmlspecialchars($filtro_vinculacion) ?>">
                <i class="fas fa-calendar-alt text-primary me-2" style="font-size: 0.8rem;"></i>
                <span class="text-muted fw-bold me-1" style="font-size: 0.75rem;" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Vigencia académica de la contratación.">PERIODO:</span>
                <select name="filtro_periodo" class="form-select form-select-sm border-0 fw-bold text-dark p-0 pe-3" style="width: auto; background: transparent; cursor: pointer; font-size: 0.8rem; box-shadow: none;" onchange="this.form.submit()">
                    <?php while($p = $periodos_disponibles->fetch_assoc()): 
                        $val = $p['Vigencia'].'-'.$p['Periodo'];
                        $selected = ($val == $vigencia_actual.'-'.$periodo_actual) ? 'selected' : '';
                    ?>
                    <option value="<?= $val ?>" <?= $selected ?>><?= $p['Vigencia'] ?> - <?= $p['Periodo'] ?></option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
            <div class="kpi-card border-blue">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-title">Total Resoluciones</div>
                        <div class="kpi-value"><?= number_format($total_resoluciones) ?></div>
                    </div>
                    <div class="kpi-icon bg-icon-blue"><i class="fas fa-file-signature"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="kpi-card border-green">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-title">Docentes Procesados <span id="ctx-docentes" class="text-primary fw-bold"></span></div>
                        <div class="kpi-value" id="val-docentes"><?= number_format($total_docentes) ?></div>
                    </div>
                    <div class="kpi-icon bg-icon-green"><i class="fas fa-chalkboard-teacher"></i></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="kpi-card border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-title">Avisos Pendientes <span id="ctx-pendientes" class="text-warning fw-bold"></span></div>
                        <div class="kpi-value" id="val-pendientes"><?= number_format($total_pendientes) ?></div>
                    </div>
                    <div class="kpi-icon bg-icon-warning"><i class="fas fa-paper-plane"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-5">
            <div class="dashboard-panel h-100">
                <div class="mb-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold m-0 d-flex align-items-center" style="color: var(--uc-blue);">
                        <i class="fas fa-folder-open me-2"></i>Resoluciones del Periodo
                        <i class="fas fa-lightbulb text-warning ms-2" style="font-size: 1rem; cursor: help;" data-bs-toggle="tooltip" data-bs-placement="top" title="Agrupadas por mes de firma."></i>
                    </h6>
                    
                    <button class="btn text-white shadow-sm px-3 py-1 fw-bold" 
                            style="background-color: #10b981; border-radius: 8px; font-size: 0.75rem; transition: transform 0.2s;" 
                            type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNuevaResolucion" 
                            onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                        <i class="fas fa-cloud-upload-alt me-1"></i> Nueva Resolución
                    </button>
                </div>
                
                <div class="accordion scroll-resoluciones" id="accordionMeses">
                    <?php if (!empty($resoluciones_agrupadas)): ?>
                        <?php 
                        $i = 0; 
                        foreach ($resoluciones_agrupadas as $mes => $resoluciones): 
                            $is_first = ($i === 0); 
                        ?>
                            <div class="accordion-item shadow-sm">
                                <h2 class="accordion-header" id="heading<?= $i ?>">
                                <button class="accordion-button <?= $is_first ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $i ?>" aria-expanded="<?= $is_first ? 'true' : 'false' ?>" aria-controls="collapse<?= $i ?>">
                                    <div class="d-flex w-100 justify-content-between align-items-center pe-3">
                                        <span><i class="fas fa-calendar-alt me-2 text-muted"></i> <?= $mes ?></span>
                                        <span class="badge bg-primary rounded-pill" style="min-width: 28px; text-align: center; font-size:0.75rem;">
                                            <?= count($resoluciones) ?>
                                        </span>
                                    </div>
                                </button>
                            </h2>
                                <div id="collapse<?= $i ?>" class="accordion-collapse collapse <?= $is_first ? 'show' : '' ?>" aria-labelledby="heading<?= $i ?>" data-bs-parent="#accordionMeses">
                                    <div class="accordion-body">
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Resolución (Analizar)</th>
                                                        <th>Tipo</th>
                                                        <th class="text-center">Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($resoluciones as $row): ?>
                                                    <tr>
                                                        <td class="fw-bold">
                                                            <a onclick="cargarEstadisticas(<?= $row['Id_resolucion'] ?>, '<?= $row['numero_resolucion'] ?>')" class="res-link fw-bold text-decoration-none d-inline-flex align-items-center">
                                                                <?= htmlspecialchars($row['numero_resolucion']) ?> 
                                                                <i class="fas fa-search-chart ms-2 text-warning" title="Analizar esta resolución"></i>
                                                            </a>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">
                                                                <?= htmlspecialchars($row['Vinculacion']) ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-center">
                                                            <div class="d-flex justify-content-center gap-1">
                                                                <a href="../listardocentes.php?numero=<?= $row['Id_resolucion'] ?>" class="quick-action-btn" style="background:#0F172A;" title="Ver Docentes"><i class="fas fa-eye"></i></a>
                                                                <a href="../../labor/resolucion_doc.php?id=<?= $row['Id_resolucion'] ?>" class="quick-action-btn" style="background:#2563EB;" title="Word" target="_blank"><i class="fas fa-file-word"></i></a>
                                                                <a href="../excel_report.php?id=<?= $row['Id_resolucion'] ?>" class="quick-action-btn" style="background:#1D7E3C;" title="Excel" target="_blank"><i class="fas fa-file-excel"></i></a>

                                                                <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                                                                <button class="quick-action-btn btn-delete-res" data-id="<?= $row['Id_resolucion'] ?>" style="background:#DC2626; border: none;" title="Eliminar Resolución">
                                                                    <i class="fas fa-trash-alt"></i>
                                                                </button>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php $i++; endforeach; ?>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-folder-open fa-2x mb-2" style="opacity: 0.2;"></i>
                            <p class="small">No hay resoluciones registradas.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <div class="dashboard-panel h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0" style="color: var(--uc-blue);">Distribución <?= $filtro_vinculacion !== 'Todas' ? '('.$filtro_vinculacion.')' : '' ?></h6>
                    <button onclick="location.href='?filtro_periodo=<?= $vigencia_actual.'-'.$periodo_actual ?>&vinculacion=<?= htmlspecialchars($filtro_vinculacion) ?>'" class="btn btn-sm btn-light border text-muted fw-bold" style="font-size: 0.75rem;" title="Restaurar vista">
                        <i class="fas fa-sync-alt me-1"></i> Ver Global
                    </button>
                </div>
                
                <div class="row flex-grow-1">
                    <div class="col-12 col-sm-5 d-flex flex-column align-items-center mb-3 mb-sm-0">
                        <span class="badge bg-light text-dark border mb-2 w-100 py-1" style="font-size:0.75rem;">Por Facultades</span>
                        <div style="position: relative; height: 210px; width: 100%;">
                            <canvas id="chartFacultades"></canvas>
                        </div>
                    </div>
                    <div class="col-12 col-sm-7 d-flex flex-column align-items-center">
                        <span class="badge bg-light text-dark border mb-2 w-100 py-1" style="font-size:0.75rem;">Top Departamentos</span>
                        <div style="position: relative; height: 210px; width: 100%;">
                            <canvas id="chartDepartamentos"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3" id="seccion-tabla-docentes" style="display: none;">
        <div class="col-12">
            <div class="dashboard-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold m-0" style="color: var(--uc-blue);">
                        <i class="fas fa-users me-2"></i>Docentes Procesados en la Resolución <span id="lbl-res-tabla" class="text-danger"></span>
                    </h6>
                    <a id="btn-ver-completo" href="#" class="btn btn-sm text-white fw-bold shadow-sm" style="background-color: var(--uc-blue); font-size: 0.8rem;" target="_blank">
                        <i class="fas fa-external-link-alt me-1"></i> Ver Gestión
                    </a>
                </div>
                <div class="table-responsive">
                    <table id="tablaDocentesDash" class="table table-hover align-middle w-100" style="font-size: 0.8rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Cédula</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Facultad</th>
                                <th>Depto</th>
                                <th>Preg</th>
                                <th>Posg</th>
                                <th>Exp</th>
                                <th>Prod</th>
                                <th>Cat</th>
                                <th>Total</th>
                                <th class="text-center">Aviso</th>
                            </tr>
                        </thead>
                        <tbody>
                            </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="offcanvas offcanvas-end shadow" tabindex="-1" id="offcanvasNuevaResolucion" aria-labelledby="offcanvasLabel" style="width: 450px; border-left: none;">
    <div class="offcanvas-header" style="background-color: #10b981; color: white; padding: 1rem 1.5rem;">
        <h5 class="offcanvas-title m-0 fw-bold" id="offcanvasLabel">
            <i class="fas fa-cloud-upload-alt me-2"></i>Nueva Resolución
        </h5>
        <button type="button" class="btn-close btn-close-white" style="filter: brightness(0) invert(1);" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body">
        <?php
        $fecha_hoy = date('Y-m-d');
        $nombre_usuario = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
        ?>
        <form id="resolucionForm" method="post" action="pre_procesar.php" enctype="multipart/form-data">
            <input type="hidden" name="origen" value="dashboard">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">N° Resolución</label>
                    <input type="text" class="form-control" name="numero_resolucion" autofocus required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">Fecha 
                        <span style="color: #e06666; font-size: 0.75rem; font-weight: bold;" title="Verifique que coincida con el PDF"><i class="fas fa-exclamation-triangle"></i></span>
                    </label>
                    <input type="date" class="form-control" name="Fecha_resolucion" value="<?= $fecha_hoy ?>" required>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">Vicerrector(a)</label>
                    <select class="form-select" name="Vicerrector" required>
                        <option value="">Seleccionar...</option>
                        <?php
                        $queryv = "SELECT * FROM vicerrector";
                        $resultadv = mysqli_query($conn, $queryv);
                        if($resultadv){
                            while ($listav = mysqli_fetch_array($resultadv)) {
                                $selected = (stripos($listav['NOMBRE'], 'Aida') !== false) ? 'selected' : '';
                                echo '<option value="'.$listav['CC'].'" '.$selected.'>'.$listav['NOMBRE'].'</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">¿Encargo?</label>
                    <select class="form-select" name="Encargo" required>
                        <option value="No" selected>No</option>
                        <option value="Si">Sí</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">Elaboró</label>
                    <input type="text" class="form-control" name="Elaboro" value="<?= $nombre_usuario ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">Revisó</label>
                    <input type="text" class="form-control" name="Reviso" value="Marjhory Castro" required>
                </div>
            </div>

            <hr class="my-3">

            <div class="row g-3 mb-3">
                <div class="col-md-5">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">Vinculación</label>
                    <select class="form-select" name="Vinculacion" required>
                        <option value="Catedra">Cátedra</option>
                        <option value="Ocasional">Ocasional</option>
                        <option value="Planta">Planta</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">Vigencia</label>
                    <input type="number" class="form-control" name="Vigencia" value="<?= $vigencia_actual ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #475569;">Periodo</label>
                    <select class="form-select" name="Periodo" required>
                        <option value="I" <?= ($periodo_actual == 'I') ? 'selected' : '' ?>>I</option>
                        <option value="II" <?= ($periodo_actual == 'II') ? 'selected' : '' ?>>II</option>
                    </select>
                </div>
            </div>

            <div class="mb-4 mt-3">
                <label class="form-label" style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #10b981;"><i class="fas fa-file-excel me-1"></i> Archivo Excel</label>
                <div id="dropzoneDashboard" style="border: 2px dashed #CBD5E1; border-radius: 16px; padding: 24px 20px; text-align: center; background: #F8FAFC; cursor: pointer; transition: all 0.2s;" onclick="document.getElementById('fileDashboard').click();">
                    <i class="fas fa-cloud-upload-alt" style="font-size: 2.2rem; color: #10b981; margin-bottom: 10px;"></i>
                    <p class="mb-1" style="font-size: 0.9rem;">Arrastra tu archivo .xlsx aquí</p>
                    <input type="file" id="fileDashboard" name="file" accept=".xlsx" style="display: none;" required onchange="if(this.files.length > 0) { document.getElementById('fileDisplayDash').innerHTML = '<i class=\'fas fa-check-circle me-1\'></i> ' + this.files[0].name; this.parentElement.style.borderColor = '#10b981'; this.parentElement.style.backgroundColor = '#ecfdf5'; }">
                    <div id="fileDisplayDash" style="color: var(--uc-red); font-weight: bold; margin-top: 10px; font-size: 0.85rem;"></div>
                </div>
            </div>

            <button type="submit" class="btn w-100 py-2 text-white shadow-sm" style="background-color: #10b981; font-weight: bold; border-radius: 10px; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                <i class="fas fa-check-circle me-2"></i> Procesar Resolución
            </button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
Chart.register(ChartDataLabels);

let chartFac, chartDep, tablaDocentesDash;
const bgColors = ['#00278A', '#2563EB', '#3B82F6', '#60A5FA', '#1D7E3C', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];

// 💡 NUEVO: Función para limpiar el nombre de la facultad en la tabla
function getFacultadCorta(fac) {
    if (!fac) return 'N/A';
    let f = fac.toLowerCase();
    if (f.includes('agrarias')) return 'Agrarias';
    if (f.includes('salud')) return 'Salud';
    if (f.includes('contables')) return 'FCCEA';
    if (f.includes('humanas')) return 'Humanas';
    if (f.includes('naturales') || f.includes('exactas')) return 'Facned';
    if (f.includes('derecho')) return 'Derecho';
    if (f.includes('civil')) return 'Ing. Civil';
    if (f.includes('electrón') || f.includes('electron')) return 'FIET';
    if (f.includes('artes')) return 'Artes';
    return fac.replace(/Facultad de /gi, '').trim();
}

document.addEventListener("DOMContentLoaded", function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) { return new bootstrap.Tooltip(tooltipTriggerEl); });
    
    // Inicializar DataTable vacío
    tablaDocentesDash = $('#tablaDocentesDash').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Todos"]],
        order: [[1, 'asc']] // Ordenar por nombre
    });

    const ctxFac = document.getElementById('chartFacultades').getContext('2d');
    const ctxDep = document.getElementById('chartDepartamentos').getContext('2d');
    
    chartFac = new Chart(ctxFac, {
        type: 'doughnut',
        data: { 
            labels: <?= json_encode($labels_fac) ?>, 
            datasets: [{ data: <?= json_encode($data_fac) ?>, backgroundColor: bgColors, borderWidth: 2 }] 
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '55%', 
            layout: { padding: 40 }, 
            plugins: {
                legend: { display: false }, 
                tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)', padding: 10, cornerRadius: 8 },
                datalabels: {
                    color: '#475569', anchor: 'end', align: 'end', offset: 5,
                    font: { weight: '300', family: "'DIN', 'Inter', 'Helvetica Neue', sans-serif", size: 10 },
                    formatter: function(value, context) {
                        if (value > 0) {
                            let nombre = context.chart.data.labels[context.dataIndex];
                            return nombre + ': ' + value;
                        }
                        return '';
                    }
                }
            }
        }
    });

    chartDep = new Chart(ctxDep, {
        type: 'bar', 
        data: { 
            labels: <?= json_encode($labels_dep) ?>, 
            datasets: [{ 
                label: 'Docentes',
                data: <?= json_encode($data_dep) ?>, 
                backgroundColor: bgColors.slice().reverse(), 
                borderRadius: 4 
            }] 
        },
        options: {
            indexAxis: 'y', 
            responsive: true, maintainAspectRatio: false,
            layout: { padding: { right: 30 } }, 
            plugins: {
                legend: { display: false }, 
                tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)', padding: 10, cornerRadius: 8 },
                datalabels: {
                    color: '#475569', anchor: 'end', align: 'right',
                    font: { weight: 'bold', family: "'Inter', sans-serif", size: 10 },
                    formatter: function(value) { return value > 0 ? value : ''; }
                }
            },
            scales: {
                x: { ticks: { display: false }, grid: { display: false, drawBorder: false } },
                y: { 
                    ticks: { font: {size: 9, family: "'Inter', sans-serif"}, color: '#475569' }, 
                    grid: { display: false },
                    afterFit: function(scaleInstance) {
                        scaleInstance.width = 160; 
                    }
                }
            }
        }
    });
});

function cargarEstadisticas(idRes, numRes) {
    $('#titulo-contexto').html('<span class="badge bg-warning text-dark"><i class="fas fa-search me-1"></i> Analizando Res. ' + numRes + '</span>');
    
    $.ajax({
        url: 'get_dashboard_data.php',
        method: 'POST',
        data: { id_res: idRes },
        dataType: 'json',
        success: function(res) {
            if(res.success) {
                $('#ctx-docentes').html('(Res. ' + numRes + ')');
                $('#ctx-pendientes').html('(Res. ' + numRes + ')');

                $('#val-docentes').fadeOut(150, function(){ $(this).text(res.docentes).css('color', 'var(--uc-blue)').fadeIn(150); });
                $('#val-pendientes').fadeOut(150, function(){ $(this).text(res.pendientes).css('color', 'var(--uc-red)').fadeIn(150); });

                chartFac.data.labels = res.facultades.labels;
                chartFac.data.datasets[0].data = res.facultades.data;
                chartFac.update();

                chartDep.data.labels = res.departamentos.labels.map(function(depto) {
                    let limpio = depto.replace(/departamento de /gi, '').trim();
                    limpio = limpio.replace(/departamento de /gi, '').trim(); 
                    return limpio.length > 35 ? limpio.substring(0, 35) + '...' : limpio;
                });
                
                chartDep.data.datasets[0].data = res.departamentos.data;
                chartDep.update();

                // Mostrar tabla DataTables y llenarla
                $('#seccion-tabla-docentes').fadeIn();
                $('#lbl-res-tabla').text(numRes);
                $('#btn-ver-completo').attr('href', '../listardocentes.php?numero=' + idRes);
                
                tablaDocentesDash.clear();
                if(res.lista_docentes && res.lista_docentes.length > 0) {
                    if(res.lista_docentes && res.lista_docentes.length > 0) {
                    if(res.lista_docentes && res.lista_docentes.length > 0) {
                    res.lista_docentes.forEach(function(doc) {
                        // Recortar el nombre a 20 caracteres y evitar saltos de línea
                        // Recortar el nombre a 20 caracteres y evitar saltos de línea
                        let nombreCorto = doc.nombre.length > 20 ? doc.nombre.substring(0, 20) + '...' : doc.nombre;
                        let nombreHtml = `<span title="${doc.nombre}" style="white-space: nowrap; cursor: help;">${nombreCorto}</span>`;
                        
                        // 💡 NUEVO: Lógica del Email (Minúsculas, recortado y con tooltip)
                        let emailText = doc.email ? doc.email.toLowerCase() : 'Sin correo';
                        let emailCorto = emailText.length > 22 ? emailText.substring(0, 20) + '...' : emailText;
                        let colorEmail = doc.email ? '#475569' : '#ef4444'; // Gris si hay, Rojo si falta
                        let emailHtml = `<span title="${emailText}" style="white-space: nowrap; cursor: help; color: ${colorEmail};">${emailCorto}</span>`;
                        
                        // Facultad corta
                        let facCorta = getFacultadCorta(doc.Facultad);
                        let facHtml = `<span title="${doc.Facultad}" style="white-space: nowrap; cursor: help;">${facCorta}</span>`;
                        
                        // Departamento sin saltos
                        let depHtml = `<span style="white-space: nowrap;">${doc.Depto}</span>`;
                        
                        // Desglose de Puntos
                        let preg = doc.Puntosestudio || '0';
                        let posg = doc.puntosestudiop || '0';
                        let exp = doc.puntosexper || '0';
                        let prod = doc.puntosprodasig || '0';
                        let catPuntos = doc.puntoscategoria || '0';
                        let asignado = `<strong style="color:var(--uc-blue);">${doc.asignado || 0}</strong>`;
                        
                        // Ícono de estado (Aviso)
                        let notificadoIcon = (doc.notificado && parseInt(doc.notificado) > 0) 
                            ? '<i class="fas fa-check-circle text-success" title="Notificado"></i>' 
                            : '<i class="fas fa-clock text-warning" title="Pendiente"></i>';
                        
                        tablaDocentesDash.row.add([
                            doc.cedula,
                            nombreHtml,
                            emailHtml,
                            facHtml,
                            depHtml,
                            preg,
                            posg,
                            exp,
                            prod,
                            catPuntos,
                            asignado,
                            `<div class="text-center">${notificadoIcon}</div>`
                        ]);
                    });
                }
                }   
                }
                tablaDocentesDash.draw();
                
                $('html, body').animate({ scrollTop: $("#seccion-tabla-docentes").offset().top - 20 }, 500);
            }
        }
    });
}

// Lógica del botón Eliminar
$(document).on('click', '.btn-delete-res', function() {
    var idRes = $(this).data('id');
    if (confirm('¿Está seguro de eliminar esta resolución y todos sus docentes asociados? Esta acción no se puede deshacer.')) {
        $.ajax({
            url: 'eliminar_resolucion.php',
            method: 'POST',
            data: { id: idRes },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('Resolución eliminada correctamente.');
                    location.reload(); 
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error de comunicación con el servidor.');
            }
        });
    }
});
</script>
</main>
</body>
</html>