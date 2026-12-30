<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

// Permite reutilizar exactamente esta vista desde `padres/indexPadres.php`
$modoPadre         = isset($modoPadre) && $modoPadre === true;
$dniAlumnoObjetivo = isset($dniAlumnoObjetivo) ? (int) $dniAlumnoObjetivo : (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$paramHijoUrl      = ($modoPadre && $dniAlumnoObjetivo > 0) ? '&hijo=' . $dniAlumnoObjetivo : '';

if ($dniAlumnoObjetivo <= 0) {
    echo '<div class="alert alert-warning mt-3" role="alert">No se pudo identificar al alumno en sesión.</div>';
    return;
}

// Datos del alumno y su curso actual
$datosAlumno = null;
$stmtAlu     = $conexion->prepare(
    'SELECT p.dni, p.nombre, p.apellido, p.fechaNacimiento,
            c.anio, c.division, c.orientacion, c.turno
     FROM personas p
     LEFT JOIN alumno a ON a.dni = p.dni
     LEFT JOIN curso c ON c.id = a.idCurso
     WHERE p.dni = ?
     LIMIT 1'
);
if ($stmtAlu) {
    $stmtAlu->bind_param('i', $dniAlumnoObjetivo);
    $stmtAlu->execute();
    $datosAlumno = $stmtAlu->get_result()->fetch_assoc() ?: null;
    $stmtAlu->close();
}

$nombreAlumno = $datosAlumno
    ? trim((string) $datosAlumno['nombre'] . ' ' . (string) $datosAlumno['apellido'])
    : 'Estudiante DNI ' . $dniAlumnoObjetivo;
$cursoAlumno = ($datosAlumno && !empty($datosAlumno['anio']))
    ? $datosAlumno['anio'] . '° ' . $datosAlumno['division'] . '° ' . ($datosAlumno['orientacion'] ?? '') . (!empty($datosAlumno['turno']) ? ' · Turno ' . $datosAlumno['turno'] : '')
    : 'Sin curso asignado';
$fotoAlumno = './images/user_profiles/' . rawurlencode((string) $dniAlumnoObjetivo) . '_128px.webp';

// Helper de valoración pedagógica
$valoracionBadge = static function (?float $nota): array {
    if ($nota === null) {
        return ['sigla' => '—', 'badge' => 'text-bg-light text-muted border'];
    }
    if ($nota >= 7.0) {
        return ['sigla' => 'TEA', 'badge' => 'text-bg-success'];
    }
    if ($nota >= 4.0) {
        return ['sigla' => 'TEP', 'badge' => 'text-bg-warning'];
    }
    return ['sigla' => 'TED', 'badge' => 'text-bg-danger'];
};

$etiquetasTipoNota = [
    1 => ['nombre' => 'Trabajo Práctico', 'badge' => 'text-bg-primary'],
    2 => ['nombre' => 'Examen',           'badge' => 'text-bg-danger'],
    3 => ['nombre' => 'Concepto',         'badge' => 'text-bg-info'],
    4 => ['nombre' => 'Asistencia',       'badge' => 'text-bg-success'],
    6 => ['nombre' => '1° Informe',       'badge' => 'text-bg-dark'],
    7 => ['nombre' => '1° Cuatrimestre',  'badge' => 'text-bg-dark'],
    8 => ['nombre' => '2° Informe',       'badge' => 'text-bg-dark'],
    9 => ['nombre' => '2° Cuatrimestre',  'badge' => 'text-bg-dark'],
];

// 1. Boletín (tipos 6 a 9)
$materiasBoletin = [];
$stmtBoletin     = $conexion->prepare(
    'SELECT m.id, m.nombre, n.calificacion, n.tipoCalificacion
     FROM materia m
     INNER JOIN notas n ON m.id = n.idMateria
     WHERE n.dni = ? AND n.tipoCalificacion IN (6, 7, 8, 9)
     ORDER BY m.nombre ASC, n.fechaCalificacion ASC'
);
if ($stmtBoletin) {
    $stmtBoletin->bind_param('i', $dniAlumnoObjetivo);
    $stmtBoletin->execute();
    $resBol = $stmtBoletin->get_result();
    while ($row = $resBol->fetch_assoc()) {
        $mid = (int) $row['id'];
        if (!isset($materiasBoletin[$mid])) {
            $materiasBoletin[$mid] = [
                'nombre' => (string) $row['nombre'],
                6        => null,
                7        => null,
                8        => null,
                9        => null,
            ];
        }
        $materiasBoletin[$mid][(int) $row['tipoCalificacion']] = (float) $row['calificacion'];
    }
    $stmtBoletin->close();
}

// 2. Todas las notas del alumno (para promedio general y pestaña Notas por materia)
$materiaSel   = isset($_GET['materia']) ? trim((string) $_GET['materia']) : 'todas';
$todasNotas   = [];
$materiasAlu  = [];
$sumaNotas    = 0.0;
$cantNotas    = 0;

$stmtNotas = $conexion->prepare(
    'SELECT n.idMateria, m.nombre AS nombreMateria, n.calificacion, n.fechaCalificacion, n.tipoCalificacion
     FROM notas n
     INNER JOIN materia m ON m.id = n.idMateria
     WHERE n.dni = ?
     ORDER BY n.fechaCalificacion DESC, m.nombre ASC'
);
if ($stmtNotas) {
    $stmtNotas->bind_param('i', $dniAlumnoObjetivo);
    $stmtNotas->execute();
    $resN = $stmtNotas->get_result();
    while ($rn = $resN->fetch_assoc()) {
        $todasNotas[] = $rn;
        $materiasAlu[(int) $rn['idMateria']] = (string) $rn['nombreMateria'];
        $sumaNotas += (float) $rn['calificacion'];
        $cantNotas++;
    }
    $stmtNotas->close();
}
asort($materiasAlu);
$promedioGeneral = $cantNotas > 0 ? round($sumaNotas / $cantNotas, 2) : null;
$valGeneral      = $valoracionBadge($promedioGeneral);

$notasFiltradas = array_values(array_filter(
    $todasNotas,
    static fn (array $n): bool => $materiaSel === 'todas' || (string) $n['idMateria'] === $materiaSel
));

// 3. Asistencias (resumen global + calendario mensual)
$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : (int) date('n');
$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : (int) date('Y');
if ($mes < 1 || $mes > 12) {
    $mes = (int) date('n');
}
if ($ano < 2000 || $ano > 2100) {
    $ano = (int) date('Y');
}

$mesesNombre = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
];

$mesAnterior  = $mes === 1 ? 12 : $mes - 1;
$anoAnterior  = $mes === 1 ? $ano - 1 : $ano;
$mesSiguiente = $mes === 12 ? 1 : $mes + 1;
$anoSiguiente = $mes === 12 ? $ano + 1 : $ano;

$resumenAsis = ['P' => 0, 'T' => 0, 'F' => 0, 'J' => 0];
$stmtAsisRes = $conexion->prepare(
    'SELECT tipoAsistencia, COUNT(*) AS cant FROM asistencias WHERE dni = ? GROUP BY tipoAsistencia'
);
if ($stmtAsisRes) {
    $stmtAsisRes->bind_param('i', $dniAlumnoObjetivo);
    $stmtAsisRes->execute();
    $rAs = $stmtAsisRes->get_result();
    while ($fa = $rAs->fetch_assoc()) {
        $codA = strtoupper(trim((string) $fa['tipoAsistencia']));
        if (isset($resumenAsis[$codA])) {
            $resumenAsis[$codA] = (int) $fa['cant'];
        }
    }
    $stmtAsisRes->close();
}
$totalAsisGlobal = array_sum($resumenAsis);
$pctPresencial   = $totalAsisGlobal > 0 ? round(($resumenAsis['P'] / $totalAsisGlobal) * 100, 1) : 100.0;

$asistenciasMes = [];
$stmtAsisMes    = $conexion->prepare(
    'SELECT DAY(fechaAsistencia) AS dia, tipoAsistencia
     FROM asistencias
     WHERE dni = ? AND MONTH(fechaAsistencia) = ? AND YEAR(fechaAsistencia) = ?
     ORDER BY fechaAsistencia ASC'
);
if ($stmtAsisMes) {
    $stmtAsisMes->bind_param('iii', $dniAlumnoObjetivo, $mes, $ano);
    $stmtAsisMes->execute();
    $rMes = $stmtAsisMes->get_result();
    while ($fm = $rMes->fetch_assoc()) {
        $asistenciasMes[(int) $fm['dia']] = strtoupper(trim((string) $fm['tipoAsistencia']));
    }
    $stmtAsisMes->close();
}

// 4. Previas
$previasAlu  = [];
$stmtPrevias = $conexion->prepare(
    'SELECT pr.notaActualizada, pr.descripcion, pr.fechaPrevia,
            m.nombre AS nombreMateria, c.anio, c.division
     FROM previas pr
     LEFT JOIN materia m ON m.id = pr.idMateria
     LEFT JOIN curso c ON c.id = pr.idCurso
     WHERE pr.dni = ? AND (pr.baja IS NULL OR pr.baja = 0)
     ORDER BY pr.fechaPrevia DESC'
);
if ($stmtPrevias) {
    $stmtPrevias->bind_param('i', $dniAlumnoObjetivo);
    $stmtPrevias->execute();
    $previasAlu = $stmtPrevias->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtPrevias->close();
}

// 5. Últimas noticias publicadas
$noticiasRecientes = array_slice(adminListarNoticias($conexion, true), 0, 3);
$categoriasNot     = adminCategoriasNoticias();

// Pestaña activa
$tabActiva = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'boletin';
if (isset($_GET['mes']) || isset($_GET['ano'])) {
    $tabActiva = 'asistencias';
} elseif (isset($_GET['materia'])) {
    $tabActiva = 'notas';
}
if (!in_array($tabActiva, ['boletin', 'notas', 'asistencias', 'previas', 'noticias'], true)) {
    $tabActiva = 'boletin';
}

$heroGrad = $modoPadre
    ? 'linear-gradient(135deg, #064e3b 0%, #0f766e 55%, #0284c7 100%)'
    : 'linear-gradient(135deg, #1e1b4b 0%, #1d4ed8 55%, #0ea5e9 100%)';
?>

<style>
.alu-hero {
    border-radius: 16px;
}
.alu-avatar {
    width: 68px;
    height: 68px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid rgba(255, 255, 255, 0.75);
}
.alu-kpi-card {
    border-radius: 14px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.alu-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 0.5rem 1rem rgba(15, 23, 42, 0.09) !important;
}
.alu-cal-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 6px;
}
.alu-cal-table th {
    text-align: center;
    font-size: 12px;
    text-transform: uppercase;
    color: #64748b;
    padding-bottom: 6px;
}
.alu-cal-cell {
    height: 58px;
    border-radius: 10px;
    text-align: center;
    vertical-align: middle;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 14px;
    font-weight: 500;
}
.alu-cal-cell.is-P { background: #dcfce7; border-color: #86efac; color: #166534; font-weight: 700; }
.alu-cal-cell.is-T { background: #fef9c3; border-color: #fde047; color: #854d0e; font-weight: 700; }
.alu-cal-cell.is-F { background: #fee2e2; border-color: #fca5a5; color: #991b1b; font-weight: 700; }
.alu-cal-cell.is-J { background: #e0f2fe; border-color: #7dd3fc; color: #075985; font-weight: 700; }
.alu-cal-cell.is-empty { background: transparent; border: none; }
</style>

<div class="pb-4">
    <!-- Hero de identidad del estudiante -->
    <div class="card border-0 shadow-sm text-white alu-hero mb-4" style="background: <?= $heroGrad ?>;">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <img
                    src="<?= htmlspecialchars($fotoAlumno, ENT_QUOTES, 'UTF-8') ?>"
                    onerror="this.onerror=null; this.src='./images/user_profiles/default.jpg';"
                    alt="Foto del estudiante"
                    class="alu-avatar shadow-sm"
                >
                <div>
                    <span class="badge text-bg-light text-dark mb-1">
                        <i class="bx <?= $modoPadre ? 'bx-home-heart' : 'bxs-graduation' ?> me-1"></i>
                        <?= $modoPadre ? 'Seguimiento Familiar · Estudiante a cargo' : 'Mi Trayectoria Escolar' ?>
                    </span>
                    <h2 class="mb-0 text-start fw-bold"><?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?></h2>
                    <div class="small opacity-75">
                        DNI <?= $dniAlumnoObjetivo ?> · <?= htmlspecialchars($cursoAlumno, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?vista=noticias" class="btn btn-light btn-sm fw-semibold">
                    <i class="bx bx-news me-1"></i>Portal de noticias
                </a>
            </div>
        </div>
    </div>

    <!-- Tarjetas KPI gráficas -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 alu-kpi-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Promedio general</span>
                        <span class="badge <?= htmlspecialchars($valGeneral['badge'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($valGeneral['sigla'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="fs-2 fw-bold mb-1"><?= $promedioGeneral !== null ? htmlspecialchars((string) $promedioGeneral, ENT_QUOTES, 'UTF-8') : '—' ?></div>
                    <?php $pctProm = $promedioGeneral !== null ? min(100, round(($promedioGeneral / 10) * 100)) : 0; ?>
                    <div class="progress mb-1" style="height: 6px;">
                        <div class="progress-bar bg-primary" style="width: <?= $pctProm ?>%;"></div>
                    </div>
                    <div class="small text-muted"><?= $cantNotas ?> calificación(es) registrada(s)</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 alu-kpi-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Asistencia</span>
                        <i class="bx bx-calendar-check fs-4 text-success"></i>
                    </div>
                    <div class="fs-2 fw-bold mb-1"><?= htmlspecialchars((string) $pctPresencial, ENT_QUOTES, 'UTF-8') ?>%</div>
                    <div class="progress mb-1" style="height: 6px;">
                        <div class="progress-bar bg-success" style="width: <?= $pctPresencial ?>%;"></div>
                    </div>
                    <div class="small text-muted">
                        <span class="text-success fw-semibold"><?= $resumenAsis['P'] ?>P</span> ·
                        <span class="text-warning fw-semibold"><?= $resumenAsis['T'] ?>T</span> ·
                        <span class="text-danger fw-semibold"><?= $resumenAsis['F'] ?>F</span> ·
                        <span class="text-info fw-semibold"><?= $resumenAsis['J'] ?>J</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 alu-kpi-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Materias en boletín</span>
                        <i class="bx bx-book-content fs-4 text-primary"></i>
                    </div>
                    <div class="fs-2 fw-bold mb-1"><?= count($materiasBoletin) ?></div>
                    <div class="small text-muted">Con informes o cuatrimestres cerrados</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100 alu-kpi-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted fw-semibold">Materias previas</span>
                        <i class="bx bx-task fs-4 <?= empty($previasAlu) ? 'text-success' : 'text-danger' ?>"></i>
                    </div>
                    <div class="fs-2 fw-bold mb-1"><?= count($previasAlu) ?></div>
                    <div class="small <?= empty($previasAlu) ? 'text-success fw-semibold' : 'text-danger fw-semibold' ?>">
                        <?= empty($previasAlu) ? 'Sin materias adeudadas' : 'Materias pendientes de aprobar' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navegación por pestañas -->
    <ul class="nav nav-pills gap-2 mb-4 bg-light p-2 rounded-3 shadow-sm">
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'boletin' ? 'active' : 'text-dark' ?>" href="index.php?vista=inicio&tab=boletin<?= htmlspecialchars($paramHijoUrl, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bx bx-book-content me-1"></i>Mi Boletín
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'notas' ? 'active' : 'text-dark' ?>" href="index.php?vista=inicio&tab=notas<?= htmlspecialchars($paramHijoUrl, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bx bx-notepad me-1"></i>Notas por materia
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'asistencias' ? 'active' : 'text-dark' ?>" href="index.php?vista=inicio&tab=asistencias<?= htmlspecialchars($paramHijoUrl, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bx bx-calendar-check me-1"></i>Asistencias
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'previas' ? 'active' : 'text-dark' ?>" href="index.php?vista=inicio&tab=previas<?= htmlspecialchars($paramHijoUrl, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bx bx-task me-1"></i>Previas
                <?php if (!empty($previasAlu)): ?>
                    <span class="badge text-bg-danger ms-1"><?= count($previasAlu) ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'noticias' ? 'active' : 'text-dark' ?>" href="index.php?vista=inicio&tab=noticias<?= htmlspecialchars($paramHijoUrl, ENT_QUOTES, 'UTF-8') ?>">
                <i class="bx bx-news me-1"></i>Noticias
            </a>
        </li>
    </ul>

    <?php if ($tabActiva === 'boletin'): ?>
        <!-- 1. BOLETÍN -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bx bx-book-content me-1 text-primary"></i>Boletín de Calificaciones (Informes y Cuatrimestres)</span>
                <span class="small text-muted">TEA: 7-10 · TEP: 4-6,5 · TED: 1-3,5</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Materia</th>
                            <th class="text-center">1° Informe de avance</th>
                            <th class="text-center">1° Cuatrimestre</th>
                            <th class="text-center">2° Informe de avance</th>
                            <th class="text-center">2° Cuatrimestre</th>
                            <th class="text-center">Valoración</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($materiasBoletin)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Todavía no hay notas de informes o cuatrimestres cerrados en el boletín.
                                </td>
                            </tr>
                        <?php else:
                            foreach ($materiasBoletin as $mat):
                                $ultima = null;
                                foreach ([9, 8, 7, 6] as $k) {
                                    if ($mat[$k] !== null) {
                                        $ultima = $mat[$k];
                                        break;
                                    }
                                }
                                $valM = $valoracionBadge($ultima);
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($mat['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php foreach ([6, 7, 8, 9] as $colT):
                                        $v = $mat[$colT];
                                        $b = $valoracionBadge($v);
                                        ?>
                                        <td class="text-center">
                                            <?php if ($v !== null): ?>
                                                <span class="badge <?= htmlspecialchars($b['badge'], ENT_QUOTES, 'UTF-8') ?> fs-6 px-3">
                                                    <?= htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted small">Sin nota</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="text-center">
                                        <span class="badge <?= htmlspecialchars($valM['badge'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($valM['sigla'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tabActiva === 'notas'): ?>
        <!-- 2. NOTAS POR MATERIA -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-2">
                <form method="GET" action="index.php" class="row g-2 align-items-center">
                    <input type="hidden" name="vista" value="inicio">
                    <input type="hidden" name="tab" value="notas">
                    <?php if ($modoPadre): ?>
                        <input type="hidden" name="hijo" value="<?= $dniAlumnoObjetivo ?>">
                    <?php endif; ?>
                    <div class="col-md-9">
                        <select name="materia" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="todas" <?= $materiaSel === 'todas' ? 'selected' : '' ?>>Todas las materias (<?= count($todasNotas) ?> notas)</option>
                            <?php foreach ($materiasAlu as $idM => $nomM): ?>
                                <option value="<?= (int) $idM ?>" <?= ((string) $idM === $materiaSel) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($nomM, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="submit" class="btn btn-sm btn-primary">Filtrar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive card border-0 shadow-sm">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Fecha</th>
                        <th>Materia</th>
                        <th>Tipo de evaluación</th>
                        <th class="text-center">Nota</th>
                        <th style="width: 180px;">Desempeño</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($notasFiltradas)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No hay calificaciones registradas para el filtro seleccionado.</td></tr>
                    <?php else:
                        foreach ($notasFiltradas as $nf):
                            $tCod  = (int) $nf['tipoCalificacion'];
                            $tMeta = $etiquetasTipoNota[$tCod] ?? ['nombre' => "Tipo {$tCod}", 'badge' => 'text-bg-secondary'];
                            $calN  = (float) $nf['calificacion'];
                            $valN  = $valoracionBadge($calN);
                            $pctN  = min(100, max(0, round(($calN / 10) * 100)));
                            $barC  = $calN >= 7 ? 'bg-success' : ($calN >= 4 ? 'bg-warning' : 'bg-danger');
                            ?>
                            <tr>
                                <td class="small text-nowrap"><?= htmlspecialchars((string) ($nf['fechaCalificacion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="fw-medium"><?= htmlspecialchars((string) $nf['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge <?= htmlspecialchars($tMeta['badge'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tMeta['nombre'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="text-center">
                                    <span class="badge <?= htmlspecialchars($valN['badge'], ENT_QUOTES, 'UTF-8') ?> fs-6 px-3">
                                        <?= htmlspecialchars((string) $calN, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar <?= $barC ?>" style="width: <?= $pctN ?>%;"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tabActiva === 'asistencias'): ?>
        <!-- 3. ASISTENCIAS (CALENDARIO GRÁFICO) -->
        <?php
        $diasEnMes      = cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
        $primerDiaSemana = (int) date('w', strtotime("{$ano}-{$mes}-01"));
        $leyendaTipos   = [
            'P' => 'Presente',
            'T' => 'Tarde',
            'F' => 'Falta',
            'J' => 'Justificada',
        ];
        ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <a href="index.php?vista=inicio&tab=asistencias&mes=<?= $mesAnterior ?>&ano=<?= $anoAnterior ?><?= htmlspecialchars($paramHijoUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-chevron-left"></i> Anterior
                </a>
                <h5 class="mb-0 fw-bold"><?= htmlspecialchars($mesesNombre[$mes] . ' ' . $ano, ENT_QUOTES, 'UTF-8') ?></h5>
                <a href="index.php?vista=inicio&tab=asistencias&mes=<?= $mesSiguiente ?>&ano=<?= $anoSiguiente ?><?= htmlspecialchars($paramHijoUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-secondary">
                    Siguiente <i class="bx bx-chevron-right"></i>
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="alu-cal-table">
                        <thead>
                            <tr>
                                <th>Dom</th>
                                <th>Lun</th>
                                <th>Mar</th>
                                <th>Mié</th>
                                <th>Jue</th>
                                <th>Vie</th>
                                <th>Sáb</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <?php
                                for ($i = 0; $i < $primerDiaSemana; $i++) {
                                    echo '<td class="alu-cal-cell is-empty"></td>';
                                }
                                for ($dia = 1; $dia <= $diasEnMes; $dia++) {
                                    $estadoDia = $asistenciasMes[$dia] ?? '';
                                    $clsDia    = $estadoDia !== '' ? 'is-' . $estadoDia : '';
                                    $lblDia    = $leyendaTipos[$estadoDia] ?? '';
                                    echo '<td class="alu-cal-cell ' . htmlspecialchars($clsDia, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($lblDia, ENT_QUOTES, 'UTF-8') . '">';
                                    echo '<div>' . $dia . '</div>';
                                    if ($estadoDia !== '') {
                                        echo '<div style="font-size: 11px;">' . htmlspecialchars($estadoDia, ENT_QUOTES, 'UTF-8') . '</div>';
                                    }
                                    echo '</td>';

                                    if (($dia + $primerDiaSemana) % 7 === 0 && $dia !== $diasEnMes) {
                                        echo '</tr><tr>';
                                    }
                                }
                                $resto = ($diasEnMes + $primerDiaSemana) % 7;
                                if ($resto !== 0) {
                                    for ($i = $resto; $i < 7; $i++) {
                                        echo '<td class="alu-cal-cell is-empty"></td>';
                                    }
                                }
                                ?>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-3 mt-3 pt-3 border-top small">
                    <span><span class="badge text-bg-success me-1">P</span> Presente</span>
                    <span><span class="badge text-bg-warning me-1">T</span> Tarde</span>
                    <span><span class="badge text-bg-danger me-1">F</span> Falta</span>
                    <span><span class="badge text-bg-info me-1">J</span> Justificada</span>
                </div>
            </div>
        </div>

    <?php elseif ($tabActiva === 'previas'): ?>
        <!-- 4. PREVIAS -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 fw-semibold">
                <i class="bx bx-task me-1 text-primary"></i>Materias Previas
            </div>
            <?php if (empty($previasAlu)): ?>
                <div class="card-body text-center py-5">
                    <i class="bx bx-check-circle text-success fs-1 d-block mb-2"></i>
                    <h5 class="fw-bold mb-1">¡Excelente!</h5>
                    <p class="text-muted small mb-0">No se registran materias previas adeudadas.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Materia</th>
                                <th>Curso de origen</th>
                                <th>Fecha</th>
                                <th>Descripción</th>
                                <th class="text-center">Nota actualizada</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($previasAlu as $pr):
                                $notaPr = $pr['notaActualizada'] !== null ? (float) $pr['notaActualizada'] : null;
                                $valPr  = $valoracionBadge($notaPr);
                                ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars((string) ($pr['nombreMateria'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small"><?= htmlspecialchars(($pr['anio'] ?? '-') . '° ' . ($pr['division'] ?? '-') . '°', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small"><?= htmlspecialchars((string) ($pr['fechaPrevia'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars((string) ($pr['descripcion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= htmlspecialchars($valPr['badge'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= $notaPr !== null ? htmlspecialchars((string) $notaPr, ENT_QUOTES, 'UTF-8') : 'Pendiente' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <!-- 5. NOTICIAS RECIENTES -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="bx bx-news me-1 text-primary"></i>Últimos comunicados de la escuela</h5>
            <a href="index.php?vista=noticias" class="btn btn-sm btn-primary">Ver todas las noticias</a>
        </div>
        <div class="row g-3">
            <?php foreach ($noticiasRecientes as $not):
                $catN  = (string) $not['categoria'];
                $metaN = $categoriasNot[$catN] ?? $categoriasNot['Institucional'];
                ?>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 overflow-hidden" style="border-radius: 14px;">
                        <div class="p-3 text-white d-flex justify-content-between align-items-center" style="background: <?= htmlspecialchars($metaN['gradiente'], ENT_QUOTES, 'UTF-8') ?>;">
                            <span class="badge text-bg-light text-dark"><?= htmlspecialchars($catN, ENT_QUOTES, 'UTF-8') ?></span>
                            <i class="bx <?= htmlspecialchars($metaN['icono'], ENT_QUOTES, 'UTF-8') ?> fs-4"></i>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="small text-muted mb-1"><?= htmlspecialchars(date('d/m/Y', strtotime((string) $not['fecha_publicacion'])), ENT_QUOTES, 'UTF-8') ?></div>
                            <h6 class="fw-bold mb-2"><?= htmlspecialchars((string) $not['titulo'], ENT_QUOTES, 'UTF-8') ?></h6>
                            <p class="small text-muted flex-grow-1 mb-3"><?= htmlspecialchars((string) $not['copete'], ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="index.php?vista=noticias" class="btn btn-sm btn-outline-primary">Leer en el portal</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
