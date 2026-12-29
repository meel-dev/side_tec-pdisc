<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_profesor.php');

if (!profTieneAcceso()) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para profesores.</div>';
    return;
}

$dniProfesor  = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$cursosInfo   = profObtenerCursos($conexion, $dniProfesor);
$materiasInfo = profObtenerMaterias($conexion, $dniProfesor);
$cursos       = $cursosInfo['cursos'];
$materias     = $materiasInfo['materias'];
$tiposEval    = profTiposEvaluacion();

$idCursoSel   = isset($_GET['curso']) ? (int) $_GET['curso'] : (!empty($cursos) ? (int) $cursos[0]['id'] : 0);
$idMateriaSel = isset($_GET['materia']) ? (int) $_GET['materia'] : (!empty($materias) ? (int) $materias[0]['id'] : 0);
$filtroTipo   = isset($_GET['tipo']) ? trim((string) $_GET['tipo']) : 'todos';

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'guardar_lote') {
        $idCursoPost   = (int) ($_POST['idCurso'] ?? 0);
        $idMateriaPost = (int) ($_POST['idMateria'] ?? 0);
        $tipoPost      = (int) ($_POST['tipoCalificacion'] ?? 1);
        $fechaPost     = trim((string) ($_POST['fechaCalificacion'] ?? date('Y-m-d')));
        $notasInput    = isset($_POST['notas']) && is_array($_POST['notas']) ? $_POST['notas'] : [];

        $idCursoSel   = $idCursoPost > 0 ? $idCursoPost : $idCursoSel;
        $idMateriaSel = $idMateriaPost > 0 ? $idMateriaPost : $idMateriaSel;

        if ($idMateriaSel <= 0 || !isset($tiposEval[$tipoPost])) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccioná una materia y un tipo de evaluación válido (1 a 4).'];
        } else {
            $guardadas = 0;
            $conexion->begin_transaction();
            try {
                $stmt = $conexion->prepare(
                    'INSERT INTO notas (dni, idMateria, calificacion, fechaCalificacion, tipoCalificacion)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($notasInput as $dniKey => $valorRaw) {
                    $valorStr = trim((string) $valorRaw);
                    if ($valorStr === '') {
                        continue;
                    }
                    $dniAlu = (int) $dniKey;
                    $calif  = (float) $valorStr;
                    if ($dniAlu <= 0 || $calif < 1 || $calif > 10) {
                        throw new RuntimeException('Las calificaciones deben estar entre 1 y 10.');
                    }
                    $stmt->bind_param('iidsi', $dniAlu, $idMateriaSel, $calif, $fechaPost, $tipoPost);
                    $stmt->execute();
                    $guardadas++;
                }
                $stmt->close();
                $conexion->commit();

                if ($guardadas > 0) {
                    $nombreTipo = $tiposEval[$tipoPost]['nombre'];
                    $alerta     = ['tipo' => 'success', 'mensaje' => "Se registraron {$guardadas} calificación(es) de {$nombreTipo} correctamente."];
                } else {
                    $alerta = ['tipo' => 'warning', 'mensaje' => 'No ingresaste ninguna calificación para guardar.'];
                }
            } catch (Throwable $e) {
                $conexion->rollback();
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al guardar evaluaciones: ' . $e->getMessage()];
            }
        }
    } elseif ($accion === 'eliminar_nota') {
        $dniDel   = (int) ($_POST['dni'] ?? 0);
        $matDel   = (int) ($_POST['idMateria'] ?? 0);
        $calDel   = (float) ($_POST['calificacion'] ?? 0);
        $fecDel   = trim((string) ($_POST['fechaCalificacion'] ?? ''));
        $tipDel   = (int) ($_POST['tipoCalificacion'] ?? 0);

        if ($dniDel > 0 && $matDel > 0 && isset($tiposEval[$tipDel])) {
            $stmtDel = $conexion->prepare(
                'DELETE FROM notas
                 WHERE dni = ? AND idMateria = ? AND calificacion = ? AND fechaCalificacion = ? AND tipoCalificacion = ?
                 LIMIT 1'
            );
            if ($stmtDel) {
                $stmtDel->bind_param('iidsi', $dniDel, $matDel, $calDel, $fecDel, $tipDel);
                $stmtDel->execute();
                $okDel = $stmtDel->affected_rows > 0;
                $stmtDel->close();
                $alerta = $okDel
                    ? ['tipo' => 'success', 'mensaje' => 'Evaluación eliminada correctamente.']
                    : ['tipo' => 'warning', 'mensaje' => 'No se encontró la evaluación para eliminar.'];
            }
        }
    }
}

$alumnosCurso = profObtenerAlumnosPorCurso($conexion, $idCursoSel);

// Promedio de evaluaciones (1..4) por alumno en la materia seleccionada
$promedios = [];
if ($idCursoSel > 0 && $idMateriaSel > 0) {
    $stmtProm = $conexion->prepare(
        'SELECT n.dni, AVG(n.calificacion) AS prom, COUNT(*) AS cant
         FROM notas n
         INNER JOIN alumno a ON a.dni = n.dni
         WHERE a.idCurso = ? AND n.idMateria = ? AND n.tipoCalificacion IN (1, 2, 3, 4)
         GROUP BY n.dni'
    );
    if ($stmtProm) {
        $stmtProm->bind_param('ii', $idCursoSel, $idMateriaSel);
        $stmtProm->execute();
        $resP = $stmtProm->get_result();
        while ($fp = $resP->fetch_assoc()) {
            $promedios[(int) $fp['dni']] = [
                'prom' => round((float) $fp['prom'], 2),
                'cant' => (int) $fp['cant'],
            ];
        }
        $stmtProm->close();
    }
}

// Historial de evaluaciones (1..4) filtradas por curso y materia
$historial = [];
if ($idCursoSel > 0 && $idMateriaSel > 0) {
    $sqlHist = '
        SELECT n.dni, n.idMateria, n.calificacion, n.fechaCalificacion, n.tipoCalificacion,
               p.apellido, p.nombre
        FROM notas n
        INNER JOIN alumno a ON a.dni = n.dni
        INNER JOIN personas p ON p.dni = n.dni
        WHERE a.idCurso = ? AND n.idMateria = ? AND n.tipoCalificacion IN (1, 2, 3, 4)
    ';
    $tiposH  = 'ii';
    $paramsH = [$idCursoSel, $idMateriaSel];

    if ($filtroTipo !== 'todos' && in_array($filtroTipo, ['1', '2', '3', '4'], true)) {
        $sqlHist  .= ' AND n.tipoCalificacion = ?';
        $tiposH   .= 'i';
        $paramsH[] = (int) $filtroTipo;
    }

    $sqlHist .= ' ORDER BY n.fechaCalificacion DESC, p.apellido ASC, p.nombre ASC LIMIT 100';

    $stmtH = $conexion->prepare($sqlHist);
    if ($stmtH) {
        $stmtH->bind_param($tiposH, ...$paramsH);
        $stmtH->execute();
        $historial = $stmtH->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtH->close();
    }
}

$urlActual = 'index.php?vista=cargar_notas&curso=' . $idCursoSel . '&materia=' . $idMateriaSel . '&tipo=' . urlencode($filtroTipo);
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Cargar Evaluaciones</h2>
            <p class="text-muted small mb-0">Registrá notas parciales por curso y materia: TP (1), Examen (2), Concepto (3) y Asistencia (4).</p>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?vista=cierre_periodo&curso=<?= $idCursoSel ?>&materia=<?= $idMateriaSel ?>" class="btn btn-sm btn-outline-primary">
                <i class="bx bx-edit me-1"></i>Ir a cierre de período
            </a>
            <a href="index.php?vista=inicio" class="btn btn-sm btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>Volver
            </a>
        </div>
    </div>

    <?php if ($alerta !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alerta['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <!-- Selector de Curso y Materia -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="vista" value="cargar_notas">
                <div class="col-md-5">
                    <label for="sel_curso" class="form-label small fw-semibold mb-1">Curso</label>
                    <select id="sel_curso" name="curso" class="form-select form-select-sm" required>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === $idCursoSel) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(profFormatearCurso($c), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="sel_materia" class="form-label small fw-semibold mb-1">Materia</label>
                    <select id="sel_materia" name="materia" class="form-select form-select-sm" required>
                        <?php foreach ($materias as $m): ?>
                            <option value="<?= (int) $m['id'] ?>" <?= ((int) $m['id'] === $idMateriaSel) ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $m['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-filter-alt me-1"></i>Filtrar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Formulario de carga de evaluaciones por curso -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-dark text-white fw-semibold py-2">
            <i class="bx bx-plus-circle me-1"></i>Nueva evaluación para el curso
        </div>
        <div class="card-body">
            <?php if (empty($alumnosCurso)): ?>
                <div class="text-center text-muted py-3">No hay alumnos activos inscriptos en el curso seleccionado.</div>
            <?php else: ?>
                <form method="POST" action="<?= htmlspecialchars($urlActual, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="accion" value="guardar_lote">
                    <input type="hidden" name="idCurso" value="<?= $idCursoSel ?>">
                    <input type="hidden" name="idMateria" value="<?= $idMateriaSel ?>">

                    <div class="row g-2 mb-3 align-items-end">
                        <div class="col-md-5">
                            <label for="ev_tipo" class="form-label small fw-semibold mb-1">Tipo de evaluación</label>
                            <select id="ev_tipo" name="tipoCalificacion" class="form-select form-select-sm" required>
                                <?php foreach ($tiposEval as $codT => $infoT): ?>
                                    <option value="<?= (int) $codT ?>">
                                        <?= htmlspecialchars((string) $codT . ' — ' . $infoT['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="ev_fecha" class="form-label small fw-semibold mb-1">Fecha de evaluación</label>
                            <input type="date" id="ev_fecha" name="fechaCalificacion" class="form-control form-control-sm" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-3 text-md-end">
                            <button type="submit" class="btn btn-sm btn-success w-100">
                                <i class="bx bx-save me-1"></i>Guardar calificaciones
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>DNI</th>
                                    <th>Apellido y Nombre</th>
                                    <th class="text-center">Evaluaciones previas</th>
                                    <th class="text-center">Promedio actual</th>
                                    <th style="width: 170px;">Nota (1 a 10)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alumnosCurso as $al):
                                    $dniA = (int) $al['dni'];
                                    $pr   = $promedios[$dniA] ?? null;
                                    $val  = profValoracionPedagogica($pr !== null ? (float) $pr['prom'] : null);
                                    ?>
                                    <tr>
                                        <td class="text-muted small"><?= $dniA ?></td>
                                        <td class="fw-medium"><?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center small text-muted"><?= $pr !== null ? (int) $pr['cant'] : 0 ?></td>
                                        <td class="text-center">
                                            <?php if ($pr !== null): ?>
                                                <span class="badge <?= htmlspecialchars($val['badge'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $pr['prom'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($val['sigla'], ENT_QUOTES, 'UTF-8') ?>)
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted small">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <input
                                                type="number"
                                                name="notas[<?= $dniA ?>]"
                                                class="form-control form-control-sm text-center"
                                                min="1"
                                                max="10"
                                                step="0.5"
                                                placeholder="Sin nota"
                                            >
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Historial de evaluaciones -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <span class="fw-semibold"><i class="bx bx-history me-1 text-primary"></i>Historial de evaluaciones cargadas</span>
            <div class="btn-group btn-group-sm" role="group">
                <a href="index.php?vista=cargar_notas&curso=<?= $idCursoSel ?>&materia=<?= $idMateriaSel ?>&tipo=todos" class="btn <?= $filtroTipo === 'todos' ? 'btn-dark' : 'btn-outline-dark' ?>">Todas</a>
                <?php foreach ($tiposEval as $codT => $infoT):
                    $codTStr = (string) $codT;
                    ?>
                    <a href="index.php?vista=cargar_notas&curso=<?= $idCursoSel ?>&materia=<?= $idMateriaSel ?>&tipo=<?= htmlspecialchars($codTStr, ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $filtroTipo === $codTStr ? 'btn-primary' : 'btn-outline-secondary' ?>">
                        <?= htmlspecialchars($infoT['corto'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Alumno</th>
                        <th>Tipo</th>
                        <th class="text-center">Calificación</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($historial)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin evaluaciones parciales para este curso y materia.</td></tr>
                    <?php else:
                        foreach ($historial as $h):
                            $tCod  = (int) $h['tipoCalificacion'];
                            $tInfo = $tiposEval[$tCod] ?? ['nombre' => "Tipo {$tCod}", 'badge' => 'text-bg-secondary'];
                            $valH  = profValoracionPedagogica((float) $h['calificacion']);
                            ?>
                            <tr>
                                <td class="small text-nowrap"><?= htmlspecialchars((string) ($h['fechaCalificacion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($h['apellido'] . ', ' . $h['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge <?= htmlspecialchars($tInfo['badge'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tInfo['nombre'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="text-center">
                                    <span class="badge <?= htmlspecialchars($valH['badge'], ENT_QUOTES, 'UTF-8') ?> fs-6">
                                        <?= htmlspecialchars((string) $h['calificacion'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="<?= htmlspecialchars($urlActual, ENT_QUOTES, 'UTF-8') ?>" class="d-inline" onsubmit="return confirm('¿Eliminar esta calificación?');">
                                        <input type="hidden" name="accion" value="eliminar_nota">
                                        <input type="hidden" name="dni" value="<?= (int) $h['dni'] ?>">
                                        <input type="hidden" name="idMateria" value="<?= (int) $h['idMateria'] ?>">
                                        <input type="hidden" name="calificacion" value="<?= htmlspecialchars((string) $h['calificacion'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="fechaCalificacion" value="<?= htmlspecialchars((string) ($h['fechaCalificacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="tipoCalificacion" value="<?= $tCod ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar nota">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
