<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_preceptor.php');

if (!precTieneAcceso()) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para preceptoría.</div>';
    return;
}

$dniPreceptor = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$nombrePrec   = trim((string) ($_SESSION['ADICIONALES']['NOMBRE'] ?? 'Preceptor/a'));
$cursosInfo   = precObtenerCursos($conexion, $dniPreceptor);
$cursos       = $cursosInfo['cursos'];
$cursosPropios = $cursosInfo['esRespaldo'] ? [] : $cursos;

$totalAlumnosACargo = 0;
$cursosConAsisHoy   = 0;
foreach ($cursosPropios as $c) {
    $totalAlumnosACargo += (int) ($c['cantAlumnos'] ?? 0);
    if ((int) ($c['asisHoy'] ?? 0) > 0) {
        $cursosConAsisHoy++;
    }
}

$resPrev = $conexion->query('SELECT COUNT(*) AS c FROM previas WHERE baja IS NULL OR baja = 0');
$totalPrevias = $resPrev ? (int) ($resPrev->fetch_assoc()['c'] ?? 0) : 0;

$totalActas = 0;
$resTabActas = $conexion->query("SHOW TABLES LIKE 'actas'");
if ($resTabActas && $resTabActas->num_rows > 0) {
    $resAct = $conexion->query('SELECT COUNT(*) AS c FROM actas');
    $totalActas = $resAct ? (int) ($resAct->fetch_assoc()['c'] ?? 0) : 0;
}
?>

<div class="pb-4">
    <!-- Encabezado -->
    <div class="card border-0 shadow-sm mb-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #0e7490 60%, #0284c7 100%);">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-uppercase small fw-semibold opacity-75 mb-1">
                    <i class="bx bx-user-voice me-1"></i>Preceptoría · Control Diario
                </div>
                <h2 class="mb-1 text-start fw-bold">Hola, <?= htmlspecialchars($nombrePrec, ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="mb-0 small opacity-75">
                    Tomá asistencia diaria, consultá contactos de familias, gestioná el Libro Matriz, materias previas y actas escolares.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?vista=asistencias" class="btn btn-light btn-sm fw-semibold">
                    <i class="bx bx-calendar-check me-1"></i>Tomar asistencia
                </a>
                <a href="index.php?vista=alumnos" class="btn btn-outline-light btn-sm fw-semibold">
                    <i class="bx bx-group me-1"></i>Alumnos y contactos
                </a>
                <a href="index.php?vista=actas" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bx bx-file me-1"></i>Actas
                </a>
            </div>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Mis cursos asignados</div>
                    <div class="fs-3 fw-bold text-primary"><?= count($cursosPropios) ?></div>
                    <div class="small text-muted"><?= $totalAlumnosACargo ?> alumno(s) activos</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Asistencia de hoy</div>
                    <div class="fs-3 fw-bold text-success"><?= $cursosConAsisHoy ?> / <?= count($cursosPropios) ?></div>
                    <div class="small text-muted">Cursos con parte cargado hoy</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Materias previas</div>
                    <div class="fs-3 fw-bold text-warning"><?= $totalPrevias ?></div>
                    <div class="small text-muted"><a href="index.php?vista=previas" class="text-decoration-none">Ver seguimiento</a></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Actas registradas</div>
                    <div class="fs-3 fw-bold text-info"><?= $totalActas ?></div>
                    <div class="small text-muted"><a href="index.php?vista=actas" class="text-decoration-none">Abrir actas</a></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cursos asignados -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bx bx-chalkboard me-1 text-primary"></i>Mis cursos asignados</h5>
        <a href="index.php?vista=libro_matriz" class="btn btn-sm btn-outline-primary">
            <i class="bx bx-book-open me-1"></i>Abrir Libro Matriz
        </a>
    </div>

    <?php if (empty($cursosPropios)): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center py-4">
                <i class="bx bx-info-circle text-primary fs-2 d-block mb-2"></i>
                <h6 class="fw-semibold mb-1">Todavía no tenés cursos asignados en <code>preceptorcurso</code></h6>
                <p class="text-muted small mb-3">
                    Podés acceder igualmente a todos los módulos usando los accesos rápidos mientras Secretaría asigna tus cursos.
                </p>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="index.php?vista=asistencias" class="btn btn-sm btn-primary">Asistencias</a>
                    <a href="index.php?vista=alumnos" class="btn btn-sm btn-outline-dark">Alumnos y contactos</a>
                    <a href="index.php?vista=libro_matriz" class="btn btn-sm btn-outline-secondary">Libro Matriz</a>
                    <a href="index.php?vista=previas" class="btn btn-sm btn-outline-secondary">Previas</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <?php foreach ($cursosPropios as $c):
                $idC      = (int) $c['id'];
                $tomoHoy  = ((int) $c['asisHoy']) > 0;
                ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge text-bg-primary fs-6"><?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '°', ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge <?= $tomoHoy ? 'text-bg-success' : 'text-bg-warning' ?>">
                                    <?= $tomoHoy ? 'Asistencia tomada hoy' : 'Pendiente hoy' ?>
                                </span>
                            </div>
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars((string) ($c['orientacion'] ?? 'Ciclo Básico'), ENT_QUOTES, 'UTF-8') ?></h6>
                            <div class="small text-muted mb-3 flex-grow-1">
                                Turno <?= htmlspecialchars((string) ($c['turno'] ?? '—'), ENT_QUOTES, 'UTF-8') ?> ·
                                <strong><?= (int) $c['cantAlumnos'] ?></strong> alumno(s)
                            </div>
                            <div class="d-flex flex-wrap gap-1 pt-2 border-top">
                                <a href="index.php?vista=asistencias&curso=<?= $idC ?>" class="btn btn-sm btn-primary flex-fill">
                                    <i class="bx bx-calendar-check me-1"></i>Asistencias
                                </a>
                                <a href="index.php?vista=alumnos&curso=<?= $idC ?>" class="btn btn-sm btn-outline-dark flex-fill">
                                    <i class="bx bx-group me-1"></i>Alumnos
                                </a>
                                <a href="index.php?vista=libro_matriz&curso=<?= $idC ?>" class="btn btn-sm btn-outline-secondary" title="Libro Matriz">
                                    <i class="bx bx-book-open"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
