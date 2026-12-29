<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

if (!adminTieneAcceso([6, 7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para directivos y administradores.</div>';
    return;
}

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    try {
        if ($accion === 'inscribir') {
            $dniAlumno = (int) ($_POST['dniAlumno'] ?? 0);
            $idCurso   = (int) ($_POST['idCurso'] ?? 0);

            if ($dniAlumno <= 0 || $idCurso <= 0) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione un alumno y un curso.'];
            } else {
                $stmtChk = $conexion->prepare('SELECT 1 FROM alumno WHERE dni = ? LIMIT 1');
                $stmtChk->bind_param('i', $dniAlumno);
                $stmtChk->execute();
                $existe = $stmtChk->get_result()->num_rows > 0;
                $stmtChk->close();

                if ($existe) {
                    $stmt = $conexion->prepare('UPDATE alumno SET idCurso = ?, baja = 0, obsBaja = NULL WHERE dni = ?');
                    $stmt->bind_param('ii', $idCurso, $dniAlumno);
                } else {
                    $stmt = $conexion->prepare('INSERT INTO alumno (dni, idCurso, baja, obsBaja) VALUES (?, ?, 0, NULL)');
                    $stmt->bind_param('ii', $dniAlumno, $idCurso);
                }
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Inscripción del alumno guardada correctamente.'];
            }
        } elseif ($accion === 'vincular_responsable') {
            $dniResp   = (int) ($_POST['dniResponsable'] ?? 0);
            $dniAlumno = (int) ($_POST['dniAlumno'] ?? 0);

            if ($dniResp <= 0 || $dniAlumno <= 0) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione un responsable y un alumno.'];
            } elseif ($dniResp === $dniAlumno) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'El responsable no puede ser la misma persona que el alumno.'];
            } else {
                $stmtChk = $conexion->prepare('SELECT 1 FROM responsable WHERE dniResponsable = ? AND dniAlumno = ? LIMIT 1');
                $stmtChk->bind_param('ii', $dniResp, $dniAlumno);
                $stmtChk->execute();
                $existe = $stmtChk->get_result()->num_rows > 0;
                $stmtChk->close();

                if ($existe) {
                    $alerta = ['tipo' => 'warning', 'mensaje' => 'Ese responsable ya está vinculado al alumno seleccionado.'];
                } else {
                    $stmt = $conexion->prepare('INSERT INTO responsable (dniResponsable, dniAlumno) VALUES (?, ?)');
                    $stmt->bind_param('ii', $dniResp, $dniAlumno);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Responsable / tutor vinculado correctamente al alumno.'];
                }
            }
        } elseif ($accion === 'desvincular_responsable') {
            $dniResp   = (int) ($_POST['dniResponsable'] ?? 0);
            $dniAlumno = (int) ($_POST['dniAlumno'] ?? 0);

            if ($dniResp > 0 && $dniAlumno > 0) {
                $stmt = $conexion->prepare('DELETE FROM responsable WHERE dniResponsable = ? AND dniAlumno = ? LIMIT 1');
                $stmt->bind_param('ii', $dniResp, $dniAlumno);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Vínculo de responsable eliminado.'];
            }
        }
    } catch (Throwable $e) {
        $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al procesar la operación: ' . $e->getMessage()];
    }
}

$filtroCurso = isset($_GET['curso']) ? (int) $_GET['curso'] : 0;

$alumnosDisponibles = $conexion->query(
    'SELECT DISTINCT p.dni, p.nombre, p.apellido
     FROM personas p
     INNER JOIN perfil pf ON pf.dni = p.dni
     WHERE CONCAT(";", pf.cargos, ";") LIKE "%;3;%" AND (p.baja IS NULL OR p.baja = 0)
     ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

// Responsables: muestra primero los de cargo Padre (2) y luego otros adultos activos
$responsablesDisponibles = $conexion->query(
    'SELECT p.dni, p.nombre, p.apellido,
            MAX(CASE WHEN CONCAT(";", pf.cargos, ";") LIKE "%;2;%" THEN 1 ELSE 0 END) AS esPadre
     FROM personas p
     LEFT JOIN perfil pf ON pf.dni = p.dni
     WHERE (p.baja IS NULL OR p.baja = 0)
       AND NOT (CONCAT(";", COALESCE(pf.cargos, "1"), ";") = ";3;")
     GROUP BY p.dni
     ORDER BY esPadre DESC, p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$cursos = $conexion->query('SELECT id, anio, division, orientacion, turno FROM curso ORDER BY anio ASC, division ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];

$sqlInsc = '
    SELECT a.dni, a.baja, p.nombre, p.apellido,
           c.id AS idCurso, c.anio, c.division, c.orientacion, c.turno,
           GROUP_CONCAT(DISTINCT CONCAT(pr.apellido, ", ", pr.nombre, " (", pr.dni, ")") SEPARATOR " | ") AS responsablesTexto
    FROM alumno a
    INNER JOIN personas p ON p.dni = a.dni
    LEFT JOIN curso c ON c.id = a.idCurso
    LEFT JOIN responsable r ON r.dniAlumno = a.dni
    LEFT JOIN personas pr ON pr.dni = r.dniResponsable
';
if ($filtroCurso > 0) {
    $sqlInsc .= ' WHERE a.idCurso = ' . $filtroCurso;
}
$sqlInsc .= ' GROUP BY a.dni ORDER BY c.anio ASC, c.division ASC, p.apellido ASC, p.nombre ASC';
$inscripciones = $conexion->query($sqlInsc)?->fetch_all(MYSQLI_ASSOC) ?? [];

$vinculosResp = $conexion->query(
    'SELECT r.dniResponsable, r.dniAlumno,
            pr.apellido AS apeResp, pr.nombre AS nomResp,
            MAX(ic.numCelular) AS celResp, MAX(ic.correo) AS correoResp,
            pa.apellido AS apeAlu, pa.nombre AS nomAlu,
            c.anio, c.division
     FROM responsable r
     INNER JOIN personas pr ON pr.dni = r.dniResponsable
     INNER JOIN personas pa ON pa.dni = r.dniAlumno
     LEFT JOIN infocontacto ic ON ic.dni = r.dniResponsable
     LEFT JOIN alumno a ON a.dni = r.dniAlumno
     LEFT JOIN curso c ON c.id = a.idCurso
     GROUP BY r.dniResponsable, r.dniAlumno
     ORDER BY pa.apellido ASC, pr.apellido ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Inscripciones y Responsables</h2>
            <p class="text-muted small mb-0">Asigná alumnos a su curso (<code>alumno</code>) y vinculales su padre o tutor (<code>responsable</code>).</p>
        </div>
        <a href="index.php?vista=inicio" class="btn btn-sm btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i>Volver
        </a>
    </div>

    <?php if ($alerta !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alerta['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <!-- Formularios superiores: Inscribir alumno + Vincular responsable -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white fw-semibold py-2">
                    <i class="bx bx-user-check me-1"></i>Inscribir o cambiar de curso (<code>alumno</code>)
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=inscripciones&curso=<?= $filtroCurso ?>" class="row g-2">
                        <input type="hidden" name="accion" value="inscribir">
                        <div class="col-12">
                            <label class="form-label small mb-1">Alumno *</label>
                            <select name="dniAlumno" class="form-select form-select-sm" required>
                                <option value="">Seleccionar alumno...</option>
                                <?php foreach ($alumnosDisponibles as $al): ?>
                                    <option value="<?= (int) $al['dni'] ?>">
                                        <?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'] . ' (DNI ' . $al['dni'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Curso *</label>
                            <select name="idCurso" class="form-select form-select-sm" required>
                                <option value="">Seleccionar curso...</option>
                                <?php foreach ($cursos as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === $filtroCurso) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '° ' . $c['orientacion'] . ' (' . $c['turno'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 d-grid mt-2">
                            <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-save me-1"></i>Guardar inscripción</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-primary text-white fw-semibold py-2">
                    <i class="bx bx-link me-1"></i>Vincular padre / tutor (<code>responsable</code>)
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=inscripciones&curso=<?= $filtroCurso ?>" class="row g-2">
                        <input type="hidden" name="accion" value="vincular_responsable">
                        <div class="col-12">
                            <label class="form-label small mb-1">Padre / Tutor responsable *</label>
                            <select name="dniResponsable" class="form-select form-select-sm" required>
                                <option value="">Seleccionar responsable...</option>
                                <?php foreach ($responsablesDisponibles as $resp): ?>
                                    <option value="<?= (int) $resp['dni'] ?>">
                                        <?= htmlspecialchars($resp['apellido'] . ', ' . $resp['nombre'] . ' (DNI ' . $resp['dni'] . ')' . (!empty($resp['esPadre']) ? ' — Padre' : ''), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Alumno a cargo *</label>
                            <select name="dniAlumno" class="form-select form-select-sm" required>
                                <option value="">Seleccionar alumno...</option>
                                <?php foreach ($alumnosDisponibles as $al): ?>
                                    <option value="<?= (int) $al['dni'] ?>">
                                        <?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'] . ' (DNI ' . $al['dni'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 d-grid mt-2">
                            <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-user-plus me-1"></i>Vincular responsable</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Listado de alumnos inscriptos -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <span class="fw-semibold"><i class="bx bxs-graduation me-1 text-primary"></i>Alumnos inscriptos (<?= count($inscripciones) ?>)</span>
            <form method="GET" action="index.php" class="d-flex gap-1">
                <input type="hidden" name="vista" value="inscripciones">
                <select name="curso" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0" <?= $filtroCurso === 0 ? 'selected' : '' ?>>Todos los cursos</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === $filtroCurso) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '° ' . $c['orientacion'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>DNI</th>
                        <th>Alumno</th>
                        <th>Curso</th>
                        <th>Responsable(s)</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($inscripciones)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No hay alumnos inscriptos en el curso seleccionado.</td></tr>
                    <?php else:
                        foreach ($inscripciones as $i):
                            $estaDeBaja = !empty($i['baja']);
                            ?>
                            <tr>
                                <td class="small text-muted"><?= (int) $i['dni'] ?></td>
                                <td class="fw-medium"><?= htmlspecialchars($i['apellido'] . ', ' . $i['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge text-bg-light text-dark border">
                                        <?= htmlspecialchars(($i['anio'] ?? '-') . '° ' . ($i['division'] ?? '-') . '° ' . ($i['orientacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="small"><?= !empty($i['responsablesTexto']) ? htmlspecialchars((string) $i['responsablesTexto'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">Sin tutor vinculado</span>' ?></td>
                                <td>
                                    <span class="badge <?= $estaDeBaja ? 'text-bg-danger' : 'text-bg-success' ?>">
                                        <?= $estaDeBaja ? 'Baja' : 'Activo' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Listado de vínculos responsable <-> alumno -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom fw-semibold py-2">
            <i class="bx bx-group me-1 text-primary"></i>Vínculos Padre / Tutor ↔ Alumno (<?= count($vinculosResp) ?>)
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Responsable / Tutor</th>
                        <th>Contacto del tutor</th>
                        <th>Alumno a cargo</th>
                        <th>Curso</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vinculosResp)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Todavía no hay responsables vinculados en <code>responsable</code>.</td></tr>
                    <?php else:
                        foreach ($vinculosResp as $v): ?>
                            <tr>
                                <td class="fw-medium">
                                    <?= htmlspecialchars($v['apeResp'] . ', ' . $v['nomResp'], ENT_QUOTES, 'UTF-8') ?>
                                    <span class="small text-muted">(DNI <?= (int) $v['dniResponsable'] ?>)</span>
                                </td>
                                <td class="small text-muted">
                                    <?= htmlspecialchars((string) ($v['correoResp'] ?: ($v['celResp'] ?: 'Sin datos de contacto')), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($v['apeAlu'] . ', ' . $v['nomAlu'], ENT_QUOTES, 'UTF-8') ?>
                                    <span class="small text-muted">(DNI <?= (int) $v['dniAlumno'] ?>)</span>
                                </td>
                                <td class="small"><?= htmlspecialchars(($v['anio'] ?? '-') . '° ' . ($v['division'] ?? '-') . '°', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end">
                                    <form method="POST" action="index.php?vista=inscripciones&curso=<?= $filtroCurso ?>" class="d-inline" onsubmit="return confirm('¿Desvincular este responsable del alumno?');">
                                        <input type="hidden" name="accion" value="desvincular_responsable">
                                        <input type="hidden" name="dniResponsable" value="<?= (int) $v['dniResponsable'] ?>">
                                        <input type="hidden" name="dniAlumno" value="<?= (int) $v['dniAlumno'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Desvincular">
                                            <i class="bx bx-unlink"></i>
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
