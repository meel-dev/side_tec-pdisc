<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_profesor.php');

if (!profTieneAcceso()) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para profesores.</div>';
    return;
}

adminAsegurarTablaSolicitudes($conexion);

$dniProfesor   = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$nombreProf    = trim((string) ($_SESSION['ADICIONALES']['NOMBRE'] ?? 'Docente'));
$comisiones    = profObtenerComisiones($conexion, $dniProfesor);
$cursosInfo    = profObtenerCursos($conexion, $dniProfesor);
$materiasInfo  = profObtenerMaterias($conexion, $dniProfesor);
$estadosPet    = adminEstadosPeticion();

// Métricas rápidas
$totalAlumnosACargo = 0;
$cursosContados     = [];
foreach ($comisiones as $com) {
    $idC = (int) ($com['idCurso'] ?? 0);
    if ($idC > 0 && !isset($cursosContados[$idC])) {
        $cursosContados[$idC] = true;
        $totalAlumnosACargo  += (int) ($com['cantAlumnos'] ?? 0);
    }
}

$resEval = $conexion->query('SELECT COUNT(*) AS c FROM notas WHERE tipoCalificacion IN (1,2,3,4)');
$totalEvaluaciones = $resEval ? (int) ($resEval->fetch_assoc()['c'] ?? 0) : 0;

$stmtPet = $conexion->prepare(
    'SELECT s.id, s.estado, s.contenido, s.fechaSolicitud, s.fechaResolucion, s.observacion, m.nombre AS nombreMateria
     FROM solicituddirectivo s
     LEFT JOIN materia m ON m.id = s.idMateria
     WHERE s.dni = ?
     ORDER BY s.fechaSolicitud DESC, s.id DESC
     LIMIT 5'
);
$misPeticiones = [];
if ($stmtPet) {
    $stmtPet->bind_param('i', $dniProfesor);
    $stmtPet->execute();
    $misPeticiones = $stmtPet->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtPet->close();
}
?>

<div class="pb-4">
    <!-- Encabezado -->
    <div class="card border-0 shadow-sm mb-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-uppercase small fw-semibold opacity-75 mb-1">
                    <i class="bx bx-chalkboard me-1"></i>Espacio Docente · E.E.S.T. N°2
                </div>
                <h2 class="mb-1 text-start fw-bold">Hola, Prof. <?= htmlspecialchars($nombreProf, ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="mb-0 small opacity-75">
                    Gestioná tus comisiones, cargá evaluaciones parciales (TP, Examen, Concepto, Asistencia) y cerrá los informes del boletín.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?vista=cargar_notas" class="btn btn-light btn-sm fw-semibold">
                    <i class="bx bx-notepad me-1"></i>Cargar evaluaciones
                </a>
                <a href="index.php?vista=cierre_periodo" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bx bx-edit me-1"></i>Cierre de período
                </a>
                <a href="index.php?vista=alumnos" class="btn btn-outline-light btn-sm fw-semibold">
                    <i class="bx bx-group me-1"></i>Mis alumnos
                </a>
            </div>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Mis materias</div>
                    <div class="fs-3 fw-bold text-primary"><?= count($materiasInfo['esRespaldo'] ? [] : $materiasInfo['materias']) ?></div>
                    <div class="small text-muted"><?= count($materiasInfo['materias']) ?> disponibles en sistema</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Mis cursos / comisiones</div>
                    <div class="fs-3 fw-bold text-success"><?= count($comisiones) ?></div>
                    <div class="small text-muted"><?= $totalAlumnosACargo ?> alumno(s) asignados</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Evaluaciones cargadas</div>
                    <div class="fs-3 fw-bold text-info"><?= $totalEvaluaciones ?></div>
                    <div class="small text-muted">TP, Exámenes, Concepto, Asist.</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold">Mis peticiones</div>
                    <div class="fs-3 fw-bold text-warning"><?= count($misPeticiones) ?></div>
                    <div class="small text-muted">Solicitudes de rectificación</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Comisiones asignadas -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bx bx-grid-alt me-1 text-primary"></i>Mis materias y cursos</h5>
        <a href="index.php?vista=cargar_notas" class="btn btn-sm btn-outline-primary">Ir a evaluaciones</a>
    </div>

    <?php if (empty($comisiones)): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center py-4">
                <i class="bx bx-info-circle text-primary fs-2 d-block mb-2"></i>
                <h6 class="fw-semibold mb-1">Todavía no tenés comisiones vinculadas en <code>profesormateria</code> / <code>cursomateria</code></h6>
                <p class="text-muted small mb-3">
                    Mientras Secretaría asigna tu planta docente, podés seleccionar cualquier curso y materia habilitados desde los accesos directos.
                </p>
                <div class="d-flex justify-content-center flex-wrap gap-2">
                    <a href="index.php?vista=cargar_notas" class="btn btn-sm btn-primary">
                        <i class="bx bx-notepad me-1"></i>Cargar evaluaciones
                    </a>
                    <a href="index.php?vista=cierre_periodo" class="btn btn-sm btn-outline-dark">
                        <i class="bx bx-edit me-1"></i>Cierre de período
                    </a>
                    <a href="index.php?vista=alumnos" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-group me-1"></i>Ver listado de alumnos
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <?php foreach ($comisiones as $com):
                $idC = (int) ($com['idCurso'] ?? 0);
                $idM = (int) $com['idMateria'];
                $cursoTxt = $idC > 0 ? profFormatearCurso($com) : 'Curso sin vincular';
                ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge text-bg-primary"><?= htmlspecialchars($cursoTxt, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($com['situacionRevista'])): ?>
                                    <span class="badge text-bg-light text-dark border"><?= htmlspecialchars((string) $com['situacionRevista'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>
                            <h5 class="fw-bold mb-1"><?= htmlspecialchars((string) $com['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <div class="small text-muted mb-3 flex-grow-1">
                                <i class="bx bx-group me-1"></i><?= (int) ($com['cantAlumnos'] ?? 0) ?> alumno(s)
                                <?php if (!empty($com['modulos'])): ?>
                                    · <i class="bx bx-time-five ms-1 me-1"></i><?= (int) $com['modulos'] ?> módulos
                                <?php endif; ?>
                            </div>
                            <div class="d-flex flex-wrap gap-1 pt-2 border-top">
                                <a href="index.php?vista=cargar_notas&curso=<?= $idC ?>&materia=<?= $idM ?>" class="btn btn-sm btn-primary flex-fill">
                                    <i class="bx bx-notepad me-1"></i>Evaluaciones
                                </a>
                                <a href="index.php?vista=cierre_periodo&curso=<?= $idC ?>&materia=<?= $idM ?>" class="btn btn-sm btn-outline-dark flex-fill">
                                    <i class="bx bx-edit me-1"></i>Período
                                </a>
                                <a href="index.php?vista=alumnos&curso=<?= $idC ?>" class="btn btn-sm btn-outline-secondary" title="Ver alumnos">
                                    <i class="bx bx-group"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Estado de mis peticiones de rectificación -->
    <?php if (!empty($misPeticiones)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom fw-semibold py-3">
                <i class="bx bx-envelope me-1 text-warning"></i>Mis peticiones de rectificación de notas
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Materia</th>
                            <th>Detalle</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($misPeticiones as $p):
                            $est = $estadosPet[(int) $p['estado']] ?? ['texto' => 'Desconocido', 'badge' => 'text-bg-secondary'];
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= (int) $p['id'] ?></td>
                                <td><?= htmlspecialchars((string) ($p['nombreMateria'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small">
                                    <?= htmlspecialchars((string) ($p['contenido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($p['observacion'])): ?>
                                        <div class="text-muted"><strong>Dirección:</strong> <?= htmlspecialchars((string) $p['observacion'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-nowrap"><?= htmlspecialchars((string) ($p['fechaSolicitud'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge <?= htmlspecialchars($est['badge'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($est['texto'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
