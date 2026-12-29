<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_profesor.php');

if (!profTieneAcceso()) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para profesores.</div>';
    return;
}

adminAsegurarTablaSolicitudes($conexion);

$dniProfesor  = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$cursosInfo   = profObtenerCursos($conexion, $dniProfesor);
$materiasInfo = profObtenerMaterias($conexion, $dniProfesor);
$cursos       = $cursosInfo['cursos'];
$materias     = $materiasInfo['materias'];
$tiposPeriodo = profTiposPeriodo();

$idCursoSel   = isset($_GET['curso']) ? (int) $_GET['curso'] : (!empty($cursos) ? (int) $cursos[0]['id'] : 0);
$idMateriaSel = isset($_GET['materia']) ? (int) $_GET['materia'] : (!empty($materias) ? (int) $materias[0]['id'] : 0);

// Buscar petición activa (aprobada = 1 o pendiente = 0) para la materia seleccionada
$obtenerPeticionMateria = static function (mysqli $db, int $idMat): ?array {
    if ($idMat <= 0) {
        return null;
    }
    $stmt = $db->prepare(
        'SELECT id, estado, fechaSolicitud, fechaResolucion, observacion
         FROM solicituddirectivo
         WHERE idMateria = ? AND tipoSolicitud = 1 AND estado IN (0, 1)
         ORDER BY estado DESC, id DESC
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('i', $idMat);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila ?: null;
};

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion        = trim((string) ($_POST['accion'] ?? ''));
    $idCursoPost   = (int) ($_POST['idCurso'] ?? 0);
    $idMateriaPost = (int) ($_POST['idMateria'] ?? 0);
    if ($idCursoPost > 0) {
        $idCursoSel = $idCursoPost;
    }
    if ($idMateriaPost > 0) {
        $idMateriaSel = $idMateriaPost;
    }

    if ($accion === 'guardar_periodo') {
        $petActiva          = $obtenerPeticionMateria($conexion, $idMateriaSel);
        $puedeRectificar    = ($petActiva !== null && (int) $petActiva['estado'] === 1);
        $notasPost          = isset($_POST['periodo']) && is_array($_POST['periodo']) ? $_POST['periodo'] : [];
        $guardadas          = 0;
        $rectificadas       = 0;

        if ($idMateriaSel <= 0) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccioná una materia válida.'];
        } else {
            $conexion->begin_transaction();
            try {
                $stmtChk = $conexion->prepare(
                    'SELECT calificacion FROM notas WHERE dni = ? AND idMateria = ? AND tipoCalificacion = ? LIMIT 1'
                );
                $stmtIns = $conexion->prepare(
                    'INSERT INTO notas (dni, idMateria, calificacion, fechaCalificacion, tipoCalificacion)
                     VALUES (?, ?, ?, CURRENT_DATE, ?)'
                );
                $stmtUpd = $conexion->prepare(
                    'UPDATE notas
                     SET calificacion = ?, fechaCalificacion = CURRENT_DATE
                     WHERE dni = ? AND idMateria = ? AND tipoCalificacion = ?'
                );

                foreach ($notasPost as $dniKey => $tiposArr) {
                    if (!is_array($tiposArr)) {
                        continue;
                    }
                    $dniAlu = (int) $dniKey;
                    if ($dniAlu <= 0) {
                        continue;
                    }

                    foreach ($tiposArr as $tipoKey => $valorRaw) {
                        $tipoCod = (int) $tipoKey;
                        if (!isset($tiposPeriodo[$tipoCod])) {
                            continue;
                        }
                        $valStr = trim((string) $valorRaw);
                        if ($valStr === '') {
                            continue;
                        }
                        $calif = (float) $valStr;
                        if ($calif < 1 || $calif > 10) {
                            throw new RuntimeException('Todas las notas de cierre deben estar entre 1 y 10.');
                        }

                        $stmtChk->bind_param('iii', $dniAlu, $idMateriaSel, $tipoCod);
                        $stmtChk->execute();
                        $resExist = $stmtChk->get_result()->fetch_assoc();

                        if ($resExist) {
                            $valorAnterior = (float) $resExist['calificacion'];
                            if (abs($valorAnterior - $calif) < 0.001) {
                                continue;
                            }
                            if (!$puedeRectificar) {
                                continue;
                            }
                            $stmtUpd->bind_param('diii', $calif, $dniAlu, $idMateriaSel, $tipoCod);
                            $stmtUpd->execute();
                            $rectificadas++;
                        } else {
                            $stmtIns->bind_param('iidi', $dniAlu, $idMateriaSel, $calif, $tipoCod);
                            $stmtIns->execute();
                            $guardadas++;
                        }
                    }
                }

                $stmtChk->close();
                $stmtIns->close();
                $stmtUpd->close();

                // Si se rectificaron notas usando una petición aprobada, marcarla como ejecutada (estado = 2)
                if ($rectificadas > 0 && $puedeRectificar && $petActiva !== null) {
                    $idPet = (int) $petActiva['id'];
                    $stmtPetUpd = $conexion->prepare(
                        'UPDATE solicituddirectivo SET estado = 2, fechaResolucion = CURRENT_DATE WHERE id = ?'
                    );
                    if ($stmtPetUpd) {
                        $stmtPetUpd->bind_param('i', $idPet);
                        $stmtPetUpd->execute();
                        $stmtPetUpd->close();
                    }
                }

                $conexion->commit();

                if ($guardadas > 0 || $rectificadas > 0) {
                    $partes = [];
                    if ($guardadas > 0) {
                        $partes[] = "{$guardadas} nota(s) nueva(s) cargada(s) al boletín";
                    }
                    if ($rectificadas > 0) {
                        $partes[] = "{$rectificadas} nota(s) rectificada(s) (petición marcada como ejecutada)";
                    }
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Cierre guardado: ' . implode(' y ', $partes) . '.'];
                } else {
                    $alerta = ['tipo' => 'warning', 'mensaje' => 'No se detectaron cambios nuevos para guardar.'];
                }
            } catch (Throwable $e) {
                $conexion->rollback();
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al guardar el cierre de período: ' . $e->getMessage()];
            }
        }
    } elseif ($accion === 'solicitar_rectificacion') {
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        if ($idMateriaSel <= 0) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccioná una materia para enviar la petición.'];
        } else {
            $petExistente = $obtenerPeticionMateria($conexion, $idMateriaSel);
            if ($petExistente !== null) {
                $alerta = ['tipo' => 'info', 'mensaje' => 'Ya existe una petición activa para esta materia.'];
            } else {
                $contenido = $motivo !== ''
                    ? "Solicitud de rectificación de notas de cierre de período: {$motivo}"
                    : "El profesor DNI {$dniProfesor} solicita autorización para rectificar notas cerradas de la materia #{$idMateriaSel}.";
                $resCrear = adminCrearPeticion($conexion, $dniProfesor, $idMateriaSel, 1, $contenido);
                $alerta   = ['tipo' => $resCrear['tipo'], 'mensaje' => $resCrear['mensaje']];
            }
        }
    }
}

$peticionActual  = $obtenerPeticionMateria($conexion, $idMateriaSel);
$puedeRectificar = ($peticionActual !== null && (int) $peticionActual['estado'] === 1);
$tienePendiente  = ($peticionActual !== null && (int) $peticionActual['estado'] === 0);

$alumnosCurso = profObtenerAlumnosPorCurso($conexion, $idCursoSel);

// Promedio de evaluaciones parciales (1..4) como referencia
$promedios = [];
// Notas cerradas (6..9) existentes en `notas`
$notasPeriodo = [];

if ($idCursoSel > 0 && $idMateriaSel > 0) {
    $stmtProm = $conexion->prepare(
        'SELECT n.dni, AVG(n.calificacion) AS prom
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
            $promedios[(int) $fp['dni']] = round((float) $fp['prom'], 2);
        }
        $stmtProm->close();
    }

    $stmtPer = $conexion->prepare(
        'SELECT n.dni, n.tipoCalificacion, n.calificacion
         FROM notas n
         INNER JOIN alumno a ON a.dni = n.dni
         WHERE a.idCurso = ? AND n.idMateria = ? AND n.tipoCalificacion IN (6, 7, 8, 9)'
    );
    if ($stmtPer) {
        $stmtPer->bind_param('ii', $idCursoSel, $idMateriaSel);
        $stmtPer->execute();
        $resPer = $stmtPer->get_result();
        while ($fn = $resPer->fetch_assoc()) {
            $notasPeriodo[(int) $fn['dni']][(int) $fn['tipoCalificacion']] = (float) $fn['calificacion'];
        }
        $stmtPer->close();
    }
}

$urlActual = 'index.php?vista=cierre_periodo&curso=' . $idCursoSel . '&materia=' . $idMateriaSel;
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Cierre de Período (Boletín)</h2>
            <p class="text-muted small mb-0">Cargá las notas de <strong>1°/2° Informe de avance</strong> y <strong>1°/2° Cuatrimestre</strong> (tipos 6 a 9) que alimentan el boletín del alumno.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?vista=cargar_notas&curso=<?= $idCursoSel ?>&materia=<?= $idMateriaSel ?>" class="btn btn-sm btn-outline-primary">
                <i class="bx bx-notepad me-1"></i>Ver evaluaciones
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

    <!-- Estado de petición de rectificación -->
    <?php if ($puedeRectificar): ?>
        <div class="alert alert-success d-flex align-items-center shadow-sm" role="alert">
            <i class="bx bx-lock-open-alt fs-4 me-2"></i>
            <div>
                <strong>Rectificación autorizada por Dirección</strong> (Petición #<?= (int) $peticionActual['id'] ?>).
                Podés modificar notas cerradas; al guardar los cambios, la petición pasará automáticamente a <em>Ejecutada</em>.
            </div>
        </div>
    <?php elseif ($tienePendiente): ?>
        <div class="alert alert-warning d-flex align-items-center shadow-sm" role="alert">
            <i class="bx bx-time-five fs-4 me-2"></i>
            <div>
                Tenés una <strong>petición de rectificación pendiente</strong> (#<?= (int) $peticionActual['id'] ?>) para esta materia.
                Mientras Dirección la revisa, podés cargar notas vacías, pero las cerradas permanecen bloqueadas.
            </div>
        </div>
    <?php endif; ?>

    <!-- Selector de Curso y Materia -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="vista" value="cierre_periodo">
                <div class="col-md-5">
                    <label for="cp_curso" class="form-label small fw-semibold mb-1">Curso</label>
                    <select id="cp_curso" name="curso" class="form-select form-select-sm" required>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === $idCursoSel) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(profFormatearCurso($c), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="cp_materia" class="form-label small fw-semibold mb-1">Materia</label>
                    <select id="cp_materia" name="materia" class="form-select form-select-sm" required>
                        <?php foreach ($materias as $m): ?>
                            <option value="<?= (int) $m['id'] ?>" <?= ((int) $m['id'] === $idMateriaSel) ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $m['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-filter-alt me-1"></i>Cargar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Planilla de cierre de período -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <span class="fw-semibold"><i class="bx bx-table me-1"></i>Planilla de cierre de período</span>
            <?php if (!$puedeRectificar && !$tienePendiente && $idMateriaSel > 0): ?>
                <button
                    type="button"
                    class="btn btn-sm btn-warning"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseRectificacion"
                    aria-expanded="false"
                >
                    <i class="bx bx-envelope me-1"></i>Solicitar rectificación de notas cerradas
                </button>
            <?php endif; ?>
        </div>

        <!-- Formulario colapsable de petición a Dirección -->
        <?php if (!$puedeRectificar && !$tienePendiente && $idMateriaSel > 0): ?>
            <div class="collapse border-bottom bg-light" id="collapseRectificacion">
                <div class="p-3">
                    <form method="POST" action="<?= htmlspecialchars($urlActual, ENT_QUOTES, 'UTF-8') ?>" class="row g-2 align-items-end">
                        <input type="hidden" name="accion" value="solicitar_rectificacion">
                        <input type="hidden" name="idCurso" value="<?= $idCursoSel ?>">
                        <input type="hidden" name="idMateria" value="<?= $idMateriaSel ?>">
                        <div class="col-md-9">
                            <label for="rect_motivo" class="form-label small fw-semibold mb-1">Motivo de la solicitud para Dirección</label>
                            <input
                                type="text"
                                id="rect_motivo"
                                name="motivo"
                                class="form-control form-control-sm"
                                placeholder="Ej. Error de carga en 1° Cuatrimestre del alumno..."
                                required
                            >
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-sm btn-warning fw-semibold">Enviar petición</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card-body p-0">
            <?php if (empty($alumnosCurso)): ?>
                <div class="text-center text-muted py-4">No hay alumnos activos en el curso seleccionado.</div>
            <?php else: ?>
                <form method="POST" action="<?= htmlspecialchars($urlActual, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="accion" value="guardar_periodo">
                    <input type="hidden" name="idCurso" value="<?= $idCursoSel ?>">
                    <input type="hidden" name="idMateria" value="<?= $idMateriaSel ?>">

                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Alumno</th>
                                    <th class="text-center">Prom. Eval.</th>
                                    <?php foreach ($tiposPeriodo as $codP => $infoP): ?>
                                        <th class="text-center" style="min-width: 120px;">
                                            <?= htmlspecialchars($infoP['corto'], ENT_QUOTES, 'UTF-8') ?>
                                            <div class="small text-muted fw-normal">Tipo <?= (int) $codP ?></div>
                                        </th>
                                    <?php endforeach; ?>
                                    <th class="text-center">Valoración</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alumnosCurso as $al):
                                    $dniA    = (int) $al['dni'];
                                    $promEv  = $promedios[$dniA] ?? null;
                                    $notasAl = $notasPeriodo[$dniA] ?? [];

                                    // Última nota cerrada para mostrar TEA/TEP/TED
                                    $ultimaCerrada = null;
                                    foreach ([9, 8, 7, 6] as $codCheck) {
                                        if (isset($notasAl[$codCheck])) {
                                            $ultimaCerrada = $notasAl[$codCheck];
                                            break;
                                        }
                                    }
                                    $val = profValoracionPedagogica($ultimaCerrada);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-medium"><?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="small text-muted">DNI <?= $dniA ?></div>
                                        </td>
                                        <td class="text-center small">
                                            <?= $promEv !== null ? '<span class="badge text-bg-light text-dark border">' . htmlspecialchars((string) $promEv, ENT_QUOTES, 'UTF-8') . '</span>' : '<span class="text-muted">—</span>' ?>
                                        </td>
                                        <?php foreach ($tiposPeriodo as $codP => $infoP):
                                            $tieneNota = array_key_exists((int) $codP, $notasAl);
                                            $valorNota = $tieneNota ? (string) $notasAl[(int) $codP] : '';
                                            $bloqueado = ($tieneNota && !$puedeRectificar);
                                            ?>
                                            <td class="text-center">
                                                <input
                                                    type="number"
                                                    name="periodo[<?= $dniA ?>][<?= (int) $codP ?>]"
                                                    class="form-control form-control-sm text-center <?= $bloqueado ? 'bg-light text-muted' : '' ?>"
                                                    min="1"
                                                    max="10"
                                                    step="0.5"
                                                    value="<?= htmlspecialchars($valorNota, ENT_QUOTES, 'UTF-8') ?>"
                                                    placeholder="—"
                                                    <?= $bloqueado ? 'readonly title="Nota cerrada. Solicitá rectificación a Dirección para modificarla."' : '' ?>
                                                >
                                            </td>
                                        <?php endforeach; ?>
                                        <td class="text-center">
                                            <span class="badge <?= htmlspecialchars($val['badge'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($val['sigla'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="small text-muted">
                            <i class="bx bx-info-circle me-1"></i>
                            <strong>TEA:</strong> 7 a 10 · <strong>TEP:</strong> 4 a 6,5 · <strong>TED:</strong> 1 a 3,5. Las notas guardadas se reflejan de inmediato en el boletín del alumno.
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-4">
                            <i class="bx bx-save me-1"></i>Guardar cierre de período
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
