<?php
// resoluciones_docente.php
require './../conn.php';
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
require('../include/headerz.php'); // Este archivo abre <main> y carga estilos globales

$cedula = isset($_GET['cedula']) ? mysqli_real_escape_string($conn, $_GET['cedula']) : '';

if (empty($cedula)) {
    echo '<div class="alert alert-danger">Cédula no proporcionada.</div>';
    echo '</main></body></html>';
    exit;
}

// Obtener datos del docente desde tercero
$sqlDocente = "SELECT nombre_completo, email FROM tercero WHERE documento_tercero = '$cedula'";
$resDocente = $conn->query($sqlDocente);
$docente = $resDocente->fetch_assoc();
$nombreDocente = $docente ? $docente['nombre_completo'] : 'Desconocido';
$emailDocente = $docente ? $docente['email'] : 'Email no registrado';

// Obtener resoluciones donde aparece este docente
$sqlResoluciones = "SELECT r.Id_resolucion, r.numero_resolucion, r.Fecha_resolucion, r.Vinculacion, r.Periodo, r.Vigencia
                    FROM docentes d
                    INNER JOIN resolucion r ON d.Resolucion = r.Id_resolucion
                    WHERE d.cedula = '$cedula'
                    GROUP BY r.Id_resolucion
                    ORDER BY r.Vigencia DESC, r.Periodo DESC";
$resResoluciones = $conn->query($sqlResoluciones);
$resoluciones = $resResoluciones->fetch_all(MYSQLI_ASSOC);
$total = count($resoluciones);
?>

<style>
    .docente-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        border-radius: 30px;
        padding: 20px 30px;
        margin-bottom: 30px;
        box-shadow: 0 10px 20px rgba(0,39,138,0.2);
    }
    .docente-header h3 {
        margin: 0;
        font-weight: 600;
        font-size: 1.8rem;
    }
    .docente-header p {
        margin: 5px 0 0;
        opacity: 0.9;
        font-size: 1rem;
    }
    .resoluciones-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    .resolucion-card {
        background: white;
        border-radius: 20px;
        padding: 20px;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border-light);
        border-top: 5px solid var(--primary);
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .resolucion-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        border-top-color: var(--accent);
    }
    .resolucion-card .numero {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 10px;
    }
    .resolucion-card .fecha {
        font-size: 0.9rem;
        color: #64748B;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .resolucion-card .detalle {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px dashed var(--border-light);
        padding-top: 15px;
        margin-top: 10px;
    }
    .badge-vinculacion {
        background-color: var(--accent);
        color: white;
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    .periodo {
        background-color: #EFF6FF;
        color: var(--primary);
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    .search-box {
        max-width: 400px;
        margin-bottom: 30px;
    }
    .no-results {
        text-align: center;
        padding: 40px;
        color: #64748B;
        font-size: 1.2rem;
        background: white;
        border-radius: 20px;
    }
    .btn-volver {
        background: white;
        border: 1px solid var(--border-light);
        color: var(--text-dark);
        padding: 10px 25px;
        border-radius: 30px;
        font-weight: 500;
        transition: all 0.2s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 20px;
    }
    .btn-volver:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
</style>

<div class="container-fluid px-4">
    <!-- Botón volver -->
    <a href="directorio_docentes.php" class="btn-volver">
        <i class="fas fa-arrow-left"></i> Volver al directorio
    </a>

    <!-- Cabecera con información del docente -->
    <div class="docente-header">
        <h3><i class="fas fa-user-graduate me-2"></i><?= htmlspecialchars($nombreDocente) ?></h3>
        <p><i class="fas fa-id-card me-2"></i>Cédula: <?= htmlspecialchars($cedula) ?> | <i class="fas fa-envelope me-2"></i><?= htmlspecialchars($emailDocente) ?></p>
    </div>

    <!-- Buscador y contador -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h4 class="fw-bold" style="color: var(--primary);">
            <i class="fas fa-file-signature me-2"></i>Resoluciones encontradas: <?= $total ?>
        </h4>
        <div class="search-box">
            <input type="text" id="searchInput" class="form-control rounded-pill" placeholder="Buscar por número, fecha, tipo...">
        </div>
    </div>

    <!-- Grid de tarjetas -->
    <div class="resoluciones-grid" id="resolucionesGrid">
        <?php if ($total > 0): ?>
            <?php foreach ($resoluciones as $res): ?>
                <?php
                $fecha = new DateTime($res['Fecha_resolucion']);
                $fechaFormateada = $fecha->format('d/m/Y');
                $periodoCompleto = $res['Vigencia'] . '-' . $res['Periodo'];
                $vinculacion = $res['Vinculacion'];
                ?>
                <a href="../listardocentes.php?numero=<?= $res['Id_resolucion'] ?>" class="resolucion-card">
                    <div class="numero">Res. <?= htmlspecialchars($res['numero_resolucion']) ?></div>
                    <div class="fecha"><i class="far fa-calendar-alt"></i> <?= $fechaFormateada ?></div>
                    <div class="detalle">
                        <span class="badge-vinculacion"><?= $vinculacion ?></span>
                        <span class="periodo"><i class="far fa-clock"></i> <?= $periodoCompleto ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search fa-3x mb-3" style="color: #CBD5E1;"></i>
                <p>No se encontraron resoluciones para este docente.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Filtro simple en cliente
    document.getElementById('searchInput').addEventListener('keyup', function() {
        let filter = this.value.toLowerCase();
        let cards = document.querySelectorAll('.resolucion-card');
        let visibleCount = 0;
        cards.forEach(card => {
            let text = card.innerText.toLowerCase();
            if (text.includes(filter)) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        // Mostrar mensaje si no hay resultados
        let grid = document.getElementById('resolucionesGrid');
        let noResults = grid.querySelector('.no-results');
        if (visibleCount === 0 && cards.length > 0) {
            if (!noResults) {
                noResults = document.createElement('div');
                noResults.className = 'no-results';
                noResults.innerHTML = '<i class="fas fa-search fa-3x mb-3" style="color: #CBD5E1;"></i><p>No hay resoluciones que coincidan con la búsqueda.</p>';
                grid.appendChild(noResults);
            }
        } else {
            if (noResults && noResults.parentNode === grid) {
                noResults.remove();
            }
        }
    });
</script>

</main>
</body>
</html>