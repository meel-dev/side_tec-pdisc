<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_preceptor.php');

if (!precTieneAcceso()) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para preceptoría.</div>';
    return;
}

$dniPreceptor = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$cursosInfo   = precObtenerCursos($conexion, $dniPreceptor);
$cursos       = $cursosInfo['cursos'];

$idCursoSel  = isset($_GET['curso']) ? (int) $_GET['curso'] : 0;
$dniAluSel   = isset($_GET['alumno']) ? (int) $_GET['alumno'] : 0;
$alerta      = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'cargar_libro') {
        $dniPost   = (int) ($_POST['dni'] ?? 0);
        $matPost   = (int) ($_POST['idMateria'] ?? 0);
        $calPost   = (int) ($_POST['calificacion'] ?? 0);
        $fechaPost = trim((string) ($_POST['fecha'] ?? date('Y-m-d')));

        if ($dniPost > 0) {
            $dniAluSel = $dniPost;
        }

        if ($dniPost <= 0 || $matPost <= 0 || $calPost < 1 || $calPost > 10) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione alumno, materia y calificación entera entre 1 y 10.'];
        } else {
            $stmt = $conexion->prepare(
                'INSERT INTO libromatriz (idMateria, dni, fecha, calificacion) VALUES (?, ?, ?, ?)'
            );
            if ($stmt) {
                $stmt->bind_param('iisi', $matPost, $dniPost, $fechaPost, $calPost);
                if ($stmt->execute()) {
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Registro agregado al Libro Matriz correctamente.'];
                } else {
                    $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al guardar en el Libro Matriz.'];
                }
                $stmt->close();
            }
        }
    } elseif ($accion === 'eliminar_libro') {
        $dniPost   = (int) ($_POST['dni'] ?? 0);
        $matPost   = (int) ($_POST['idMateria'] ?? 0);
        $fechaPost = trim((string) ($_POST['fecha'] ?? ''));
        $calPost   = (int) ($_POST['calificacion'] ?? 0);

        if ($dniPost > 0 && $matPost > 0) {
            $stmtDel = $conexion->prepare(
                'DELETE FROM libromatriz WHERE dni = ? AND idMateria = ? AND fecha = ? AND calificacion = ? LIMIT 1'
            );
            if ($stmtDel) {
                $stmtDel->bind_param('iisi', $dniPost, $matPost, $fechaPost, $calPost);
                $stmtDel->execute();
                $ok = $stmtDel->affected_rows > 0;
                $stmtDel->close();
                $alerta = $ok
                    ? ['tipo' => 'success', 'mensaje' => 'Registro eliminado del Libro Matriz.']
                    : ['tipo' => 'warning', 'mensaje' => 'No se encontró el registro para eliminar.'];
            }
        }
    }
}

// Alumnos disponibles según filtro de curso
$sqlAlu = '
    SELECT a.dni, p.apellido, p.nombre, c.id AS idCurso, c.anio, c.division, c.orientacion, c.turno
    FROM alumno a
    INNER JOIN personas p ON p.dni = a.dni
    LEFT JOIN curso c ON c.id = a.idCurso
    WHERE (a.baja IS NULL OR a.baja = 0)
';
if ($idCursoSel > 0) {
    $sqlAlu .= ' AND a.idCurso = ' . $idCursoSel;
}
$sqlAlu .= ' ORDER BY p.apellido ASC, p.nombre ASC';
$listaAlumnos = $conexion->query($sqlAlu)?->fetch_all(MYSQLI_ASSOC) ?? [];

if ($dniAluSel <= 0 && !empty($listaAlumnos)) {
    $dniAluSel = (int) $listaAlumnos[0]['dni'];
}

$alumnoActual = null;
foreach ($listaAlumnos as $la) {
    if ((int) $la['dni'] === $dniAluSel) {
        $alumnoActual = $la;
        break;
    }
}
if ($alumnoActual === null && $dniAluSel > 0) {
    $stAl = $conexion->prepare(
        'SELECT p.dni, p.apellido, p.nombre, c.id AS idCurso, c.anio, c.division, c.orientacion, c.turno
         FROM personas p
         LEFT JOIN alumno a ON a.dni = p.dni
         LEFT JOIN curso c ON c.id = a.idCurso
         WHERE p.dni = ? LIMIT 1'
    );
    if ($stAl) {
        $stAl->bind_param('i', $dniAluSel);
        $stAl->execute();
        $alumnoActual = $stAl->get_result()->fetch_assoc() ?: null;
        $stAl->close();
    }
}

$materias = $conexion->query('SELECT id, nombre, anio FROM materia ORDER BY anio ASC, nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];

$registrosLibro = [];
$aprobadas      = 0;
$sumaCalif      = 0;
if ($dniAluSel > 0) {
    $stLib = $conexion->prepare(
        'SELECT lm.idMateria, lm.dni, lm.fecha, lm.calificacion,
                m.nombre AS nombreMateria, m.anio AS anioMateria
         FROM libromatriz lm
         INNER JOIN materia m ON m.id = lm.idMateria
         WHERE lm.dni = ?
         ORDER BY lm.fecha DESC, m.nombre ASC'
    );
    if ($stLib) {
        $stLib->bind_param('i', $dniAluSel);
        $stLib->execute();
        $registrosLibro = $stLib->get_result()->fetch_all(MYSQLI_ASSOC);
        $stLib->close();
    }
    foreach ($registrosLibro as $rl) {
        $cVal = (int) $rl['calificacion'];
        $sumaCalif += $cVal;
        if ($cVal >= 7) {
            $aprobadas++;
        }
    }
}
$promLibro = !empty($registrosLibro) ? round($sumaCalif / count($registrosLibro), 2) : null;
$urlActual = 'index.php?vista=libro_matriz&curso=' . $idCursoSel . '&alumno=' . $dniAluSel;
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Libro Matriz</h2>
            <p class="text-muted small mb-0">Historial académico definitivo de materias acreditadas por estudiante (<code>libromatriz</code>).</p>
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

    <!-- Selector de curso y alumno -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="vista" value="libro_matriz">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Filtrar por curso</label>
                    <select name="curso" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0" <?= $idCursoSel === 0 ? 'selected' : '' ?>>Todos los cursos</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === $idCursoSel) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(precFormatearCurso($c), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Estudiante</label>
                    <select name="alumno" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php if (empty($listaAlumnos)): ?>
                            <option value="0">Sin alumnos disponibles</option>
                        <?php else:
                            foreach ($listaAlumnos as $la): ?>
                                <option value="<?= (int) $la['dni'] ?>" <?= ((int) $la['dni'] === $dniAluSel) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($la['apellido'] . ', ' . $la['nombre'] . ' (DNI ' . $la['dni'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach;
                        endif; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary">Ver folio</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($alumnoActual !== null): ?>
        <!-- Cabecera del folio del alumno -->
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted text-uppercase fw-semibold">Folio del estudiante</div>
                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($alumnoActual['apellido'] . ', ' . $alumnoActual['nombre'], ENT_QUOTES, 'UTF-8') ?></h4>
                        <div class="small text-muted">
                            DNI <?= (int) $alumnoActual['dni'] ?> ·
                            <?= !empty($alumnoActual['anio']) ? htmlspecialchars(precFormatearCurso($alumnoActual), ENT_QUOTES, 'UTF-8') : 'Sin curso asignado' ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm text-center h-100">
                    <div class="card-body">
                        <div class="small text-muted">Acreditadas (≥ 7)</div>
                        <div class="fs-3 fw-bold text-success"><?= $aprobadas ?> / <?= count($registrosLibro) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm text-center h-100">
                    <div class="card-body">
                        <div class="small text-muted">Promedio Matriz</div>
                        <div class="fs-3 fw-bold text-primary"><?= $promLibro !== null ? htmlspecialchars((string) $promLibro, ENT_QUOTES, 'UTF-8') : '—' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulario para agregar asiento al Libro Matriz -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-dark text-white fw-semibold py-2">
                <i class="bx bx-plus-circle me-1"></i>Asentar calificación en el Libro Matriz
            </div>
            <div class="card-body">
                <form method="POST" action="<?= htmlspecialchars($urlActual, ENT_QUOTES, 'UTF-8') ?>" class="row g-2 align-items-end">
                    <input type="hidden" name="accion" value="cargar_libro">
                    <input type="hidden" name="dni" value="<?= (int) $alumnoActual['dni'] ?>">
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Materia *</label>
                        <select name="idMateria" class="form-select form-select-sm" required>
                            <option value="">Seleccionar materia...</option>
                            <?php foreach ($materias as $m): ?>
                                <option value="<?= (int) $m['id'] ?>">
                                    <?= htmlspecialchars($m['nombre'] . ' (' . ($m['anio'] ?? '-') . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Calificación (1-10) *</label>
                        <input type="number" name="calificacion" class="form-control form-control-sm" min="1" max="10" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Fecha de acreditación *</label>
                        <input type="date" name="fecha" class="form-control form-control-sm" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-save me-1"></i>Asentar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de registros del Libro Matriz -->
        <div class="table-responsive card border-0 shadow-sm">
            <table class="table table-striped table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Materia</th>
                        <th class="text-center">Año</th>
                        <th class="text-center">Calificación</th>
                        <th class="text-center">Condición</th>
                        <th>Fecha</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registrosLibro)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Este alumno todavía no tiene asientos en el Libro Matriz.</td></tr>
                    <?php else:
                        foreach ($registrosLibro as $rl):
                            $cal = (int) $rl['calificacion'];
                            $apr = $cal >= 7;
                            ?>
                            <tr>
                                <td class="fw-medium"><?= htmlspecialchars((string) $rl['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center small text-muted"><?= htmlspecialchars((string) ($rl['anioMateria'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $apr ? 'text-bg-success' : 'text-bg-danger' ?> fs-6 px-3"><?= $cal ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $apr ? 'text-bg-success' : 'text-bg-warning' ?>">
                                        <?= $apr ? 'Acreditada' : 'Pendiente' ?>
                                    </span>
                                </td>
                                <td class="small"><?= htmlspecialchars((string) ($rl['fecha'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end">
                                    <form method="POST" action="<?= htmlspecialchars($urlActual, ENT_QUOTES, 'UTF-8') ?>" class="d-inline" onsubmit="return confirm('¿Eliminar este asiento del Libro Matriz?');">
                                        <input type="hidden" name="accion" value="eliminar_libro">
                                        <input type="hidden" name="dni" value="<?= (int) $rl['dni'] ?>">
                                        <input type="hidden" name="idMateria" value="<?= (int) $rl['idMateria'] ?>">
                                        <input type="hidden" name="fecha" value="<?= htmlspecialchars((string) ($rl['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="calificacion" value="<?= $cal ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bx bx-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
