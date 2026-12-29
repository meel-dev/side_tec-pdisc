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
        if ($accion === 'guardar_curso') {
            $idCurso     = (int) ($_POST['id_curso'] ?? 0);
            $anio        = (int) ($_POST['anio'] ?? 0);
            $division    = (int) ($_POST['division'] ?? 0);
            $orientacion = trim((string) ($_POST['orientacion'] ?? ''));
            $turno       = trim((string) ($_POST['turno'] ?? ''));

            if ($anio < 1 || $anio > 7 || $division < 1 || $orientacion === '' || $turno === '') {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Complete año (1-7), división, orientación y turno.'];
            } else {
                $orientacion = mb_substr($orientacion, 0, 20);
                $turno       = mb_substr($turno, 0, 20);

                if ($idCurso > 0) {
                    $stmt = $conexion->prepare('UPDATE curso SET anio = ?, division = ?, orientacion = ?, turno = ? WHERE id = ?');
                    $stmt->bind_param('iissi', $anio, $division, $orientacion, $turno, $idCurso);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => "Curso #{$idCurso} actualizado correctamente."];
                } else {
                    $stmt = $conexion->prepare('INSERT INTO curso (anio, division, orientacion, turno) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('iiss', $anio, $division, $orientacion, $turno);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Curso creado correctamente.'];
                }
            }
        } elseif ($accion === 'eliminar_curso') {
            $idCurso = (int) ($_POST['id_curso'] ?? 0);
            if ($idCurso > 0) {
                $stmt = $conexion->prepare('DELETE FROM curso WHERE id = ?');
                $stmt->bind_param('i', $idCurso);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => "Curso #{$idCurso} eliminado."];
            }
        } elseif ($accion === 'guardar_materia') {
            $idOriginal = (int) ($_POST['id_original'] ?? 0);
            $idMat      = (int) ($_POST['id_materia'] ?? 0);
            $nombre     = trim((string) ($_POST['nombre'] ?? ''));
            $anio       = (int) ($_POST['anio'] ?? 0);

            if ($idMat <= 0 || $nombre === '' || $anio <= 0) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Complete código, nombre y año de la materia.'];
            } else {
                $nombre = mb_substr($nombre, 0, 40);
                if ($idOriginal > 0) {
                    $stmt = $conexion->prepare('UPDATE materia SET nombre = ?, anio = ? WHERE id = ?');
                    $stmt->bind_param('sii', $nombre, $anio, $idOriginal);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => "Materia #{$idOriginal} actualizada correctamente."];
                } else {
                    $stmt = $conexion->prepare('INSERT INTO materia (id, nombre, anio) VALUES (?, ?, ?)');
                    $stmt->bind_param('isi', $idMat, $nombre, $anio);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Materia creada correctamente.'];
                }
            }
        } elseif ($accion === 'eliminar_materia') {
            $idMat = (int) ($_POST['id_materia'] ?? 0);
            if ($idMat > 0) {
                $stmt = $conexion->prepare('DELETE FROM materia WHERE id = ?');
                $stmt->bind_param('i', $idMat);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => "Materia #{$idMat} eliminada."];
            }
        } elseif ($accion === 'vincular') {
            $idCurso   = (int) ($_POST['idCurso'] ?? 0);
            $idMateria = (int) ($_POST['idMateria'] ?? 0);
            $modulos   = (int) ($_POST['modulos'] ?? 0);

            if ($idCurso <= 0 || $idMateria <= 0 || $modulos <= 0) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione curso, materia y cantidad de módulos.'];
            } else {
                $stmtChk = $conexion->prepare('SELECT 1 FROM cursomateria WHERE idCurso = ? AND idMateria = ? LIMIT 1');
                $stmtChk->bind_param('ii', $idCurso, $idMateria);
                $stmtChk->execute();
                $existe = $stmtChk->get_result()->num_rows > 0;
                $stmtChk->close();

                if ($existe) {
                    $stmt = $conexion->prepare('UPDATE cursomateria SET modulos = ? WHERE idCurso = ? AND idMateria = ?');
                    $stmt->bind_param('iii', $modulos, $idCurso, $idMateria);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Carga horaria (módulos) actualizada para la vinculación existente.'];
                } else {
                    $stmt = $conexion->prepare('INSERT INTO cursomateria (idMateria, idCurso, modulos) VALUES (?, ?, ?)');
                    $stmt->bind_param('iii', $idMateria, $idCurso, $modulos);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Materia vinculada al curso correctamente.'];
                }
            }
        } elseif ($accion === 'desvincular') {
            $idCurso   = (int) ($_POST['idCurso'] ?? 0);
            $idMateria = (int) ($_POST['idMateria'] ?? 0);
            if ($idCurso > 0 && $idMateria > 0) {
                $stmt = $conexion->prepare('DELETE FROM cursomateria WHERE idCurso = ? AND idMateria = ? LIMIT 1');
                $stmt->bind_param('ii', $idCurso, $idMateria);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Vinculación eliminada.'];
            }
        }
    } catch (Throwable $e) {
        $alerta = ['tipo' => 'danger', 'mensaje' => 'No se pudo completar la operación (verificá si existen registros asociados o duplicados): ' . $e->getMessage()];
    }
}

// Cargar datos para edición si corresponde
$cursoEditar = null;
if (isset($_GET['editar_curso']) && (int) $_GET['editar_curso'] > 0) {
    $idEC = (int) $_GET['editar_curso'];
    $stEC = $conexion->prepare('SELECT * FROM curso WHERE id = ? LIMIT 1');
    if ($stEC) {
        $stEC->bind_param('i', $idEC);
        $stEC->execute();
        $cursoEditar = $stEC->get_result()->fetch_assoc() ?: null;
        $stEC->close();
    }
}

$materiaEditar = null;
if (isset($_GET['editar_materia']) && (int) $_GET['editar_materia'] > 0) {
    $idEM = (int) $_GET['editar_materia'];
    $stEM = $conexion->prepare('SELECT * FROM materia WHERE id = ? LIMIT 1');
    if ($stEM) {
        $stEM->bind_param('i', $idEM);
        $stEM->execute();
        $materiaEditar = $stEM->get_result()->fetch_assoc() ?: null;
        $stEM->close();
    }
}

$filtroCurso = isset($_GET['curso']) ? (int) $_GET['curso'] : 0;

$cursos = $conexion->query(
    'SELECT c.id, c.anio, c.division, c.orientacion, c.turno,
            (SELECT COUNT(*) FROM alumno a WHERE a.idCurso = c.id AND (a.baja IS NULL OR a.baja = 0)) AS cantAlumnos,
            (SELECT COUNT(*) FROM cursomateria cm WHERE cm.idCurso = c.id) AS cantMaterias
     FROM curso c
     ORDER BY c.anio ASC, c.division ASC, c.id ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$materias = $conexion->query(
    'SELECT m.id, m.nombre, m.anio,
            (SELECT COUNT(*) FROM cursomateria cm WHERE cm.idMateria = m.id) AS cantCursos
     FROM materia m
     ORDER BY m.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$sqlAsig = '
    SELECT cm.idCurso, cm.idMateria, cm.modulos,
           c.anio, c.division, c.orientacion, c.turno,
           m.nombre AS nombreMateria
    FROM cursomateria cm
    INNER JOIN curso c ON c.id = cm.idCurso
    INNER JOIN materia m ON m.id = cm.idMateria
';
if ($filtroCurso > 0) {
    $sqlAsig .= ' WHERE cm.idCurso = ' . $filtroCurso;
}
$sqlAsig .= ' ORDER BY c.anio ASC, c.division ASC, m.nombre ASC';
$asignaciones = $conexion->query($sqlAsig)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Cursos y Materias</h2>
            <p class="text-muted small mb-0">Creá y editá cursos, materias y definí la grilla curricular (<code>cursomateria</code>).</p>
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

    <!-- Formularios superiores: Curso / Materia / Vinculación -->
    <div class="row g-3 mb-4">
        <!-- Form Curso -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100 <?= $cursoEditar ? 'border border-warning' : '' ?>">
                <div class="card-header bg-dark text-white fw-semibold d-flex justify-content-between align-items-center py-2">
                    <span><i class="bx bx-chalkboard me-1"></i><?= $cursoEditar ? 'Editar curso #' . (int) $cursoEditar['id'] : 'Nuevo curso' ?></span>
                    <?php if ($cursoEditar): ?>
                        <a href="index.php?vista=cursos_materias" class="btn btn-xs btn-outline-light py-0 px-2 small">Cancelar</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=cursos_materias" class="row g-2">
                        <input type="hidden" name="accion" value="guardar_curso">
                        <input type="hidden" name="id_curso" value="<?= (int) ($cursoEditar['id'] ?? 0) ?>">
                        <div class="col-6">
                            <label class="form-label small mb-1">Año (1-7) *</label>
                            <input type="number" name="anio" class="form-control form-control-sm" min="1" max="7" value="<?= htmlspecialchars((string) ($cursoEditar['anio'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">División *</label>
                            <input type="number" name="division" class="form-control form-control-sm" min="1" max="20" value="<?= htmlspecialchars((string) ($cursoEditar['division'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Orientación *</label>
                            <input type="text" name="orientacion" class="form-control form-control-sm" maxlength="20" placeholder="Basico / Informática / Construcción" value="<?= htmlspecialchars((string) ($cursoEditar['orientacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Turno *</label>
                            <input type="text" name="turno" class="form-control form-control-sm" maxlength="20" placeholder="Mañana / Tarde / Vespertino" value="<?= htmlspecialchars((string) ($cursoEditar['turno'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-12 d-grid mt-2">
                            <button type="submit" class="btn btn-sm <?= $cursoEditar ? 'btn-warning' : 'btn-primary' ?>">
                                <i class="bx bx-save me-1"></i><?= $cursoEditar ? 'Actualizar curso' : 'Guardar curso' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Form Materia -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100 <?= $materiaEditar ? 'border border-warning' : '' ?>">
                <div class="card-header bg-dark text-white fw-semibold d-flex justify-content-between align-items-center py-2">
                    <span><i class="bx bx-book me-1"></i><?= $materiaEditar ? 'Editar materia #' . (int) $materiaEditar['id'] : 'Nueva materia' ?></span>
                    <?php if ($materiaEditar): ?>
                        <a href="index.php?vista=cursos_materias" class="btn btn-xs btn-outline-light py-0 px-2 small">Cancelar</a>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=cursos_materias" class="row g-2">
                        <input type="hidden" name="accion" value="guardar_materia">
                        <input type="hidden" name="id_original" value="<?= (int) ($materiaEditar['id'] ?? 0) ?>">
                        <div class="col-6">
                            <label class="form-label small mb-1">Código *</label>
                            <input type="number" name="id_materia" class="form-control form-control-sm" min="1" value="<?= htmlspecialchars((string) ($materiaEditar['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $materiaEditar ? 'readonly' : 'required' ?>>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Año lectivo *</label>
                            <input type="number" name="anio" class="form-control form-control-sm" min="1" max="2100" value="<?= htmlspecialchars((string) ($materiaEditar['anio'] ?? date('Y')), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Nombre de la materia *</label>
                            <input type="text" name="nombre" class="form-control form-control-sm" maxlength="40" placeholder="Ej. Programación Web" value="<?= htmlspecialchars((string) ($materiaEditar['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-12 d-grid mt-2">
                            <button type="submit" class="btn btn-sm <?= $materiaEditar ? 'btn-warning' : 'btn-primary' ?>">
                                <i class="bx bx-save me-1"></i><?= $materiaEditar ? 'Actualizar materia' : 'Guardar materia' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Form Vincular -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-success text-white fw-semibold py-2">
                    <i class="bx bx-link me-1"></i>Vincular materia a curso
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=cursos_materias" class="row g-2">
                        <input type="hidden" name="accion" value="vincular">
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
                        <div class="col-12">
                            <label class="form-label small mb-1">Materia *</label>
                            <select name="idMateria" class="form-select form-select-sm" required>
                                <option value="">Seleccionar materia...</option>
                                <?php foreach ($materias as $m): ?>
                                    <option value="<?= (int) $m['id'] ?>">
                                        <?= htmlspecialchars($m['nombre'] . ' (#' . $m['id'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1">Módulos semanales *</label>
                            <input type="number" name="modulos" class="form-control form-control-sm" min="1" max="30" placeholder="Ej. 4" required>
                        </div>
                        <div class="col-12 d-grid mt-2">
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="bx bx-check me-1"></i>Vincular / Actualizar módulos
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Grilla Curso-Materia -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <span class="fw-semibold"><i class="bx bx-network-chart me-1 text-success"></i>Materias asignadas por curso (<?= count($asignaciones) ?>)</span>
            <form method="GET" action="index.php" class="d-flex gap-1">
                <input type="hidden" name="vista" value="cursos_materias">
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
                        <th>Curso</th>
                        <th>Orientación / Turno</th>
                        <th>Materia</th>
                        <th class="text-center">Módulos</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($asignaciones)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin materias vinculadas aún en <code>cursomateria</code>.</td></tr>
                    <?php else:
                        foreach ($asignaciones as $a): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($a['anio'] . '° ' . $a['division'] . '°', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($a['orientacion'] . ' · ' . $a['turno'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $a['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center"><span class="badge text-bg-primary"><?= (int) $a['modulos'] ?> mód.</span></td>
                                <td class="text-end">
                                    <form method="POST" action="index.php?vista=cursos_materias&curso=<?= $filtroCurso ?>" class="d-inline" onsubmit="return confirm('¿Desvincular esta materia del curso?');">
                                        <input type="hidden" name="accion" value="desvincular">
                                        <input type="hidden" name="idCurso" value="<?= (int) $a['idCurso'] ?>">
                                        <input type="hidden" name="idMateria" value="<?= (int) $a['idMateria'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Desvincular">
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

    <!-- Listados de Cursos y Materias con edición/eliminación -->
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom fw-semibold py-2">
                    <i class="bx bx-list-ul me-1 text-primary"></i>Cursos registrados (<?= count($cursos) ?>)
                </div>
                <div class="table-responsive" style="max-height: 380px;">
                    <table class="table table-sm table-striped table-hover mb-0 align-middle">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Curso</th>
                                <th>Orientación</th>
                                <th>Turno</th>
                                <th class="text-center">Alum.</th>
                                <th class="text-center">Mat.</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cursos as $c): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '°', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small"><?= htmlspecialchars((string) $c['orientacion'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars((string) $c['turno'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center small"><?= (int) $c['cantAlumnos'] ?></td>
                                    <td class="text-center small"><?= (int) $c['cantMaterias'] ?></td>
                                    <td class="text-end text-nowrap">
                                        <a href="index.php?vista=cursos_materias&editar_curso=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-warning py-0 px-2" title="Editar curso">
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        <form method="POST" action="index.php?vista=cursos_materias" class="d-inline" onsubmit="return confirm('¿Eliminar el curso <?= (int) $c['anio'] ?>° <?= (int) $c['division'] ?>°?');">
                                            <input type="hidden" name="accion" value="eliminar_curso">
                                            <input type="hidden" name="id_curso" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Eliminar curso">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom fw-semibold py-2">
                    <i class="bx bx-book-open me-1 text-primary"></i>Materias registradas (<?= count($materias) ?>)
                </div>
                <div class="table-responsive" style="max-height: 380px;">
                    <table class="table table-sm table-striped table-hover mb-0 align-middle">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Cód.</th>
                                <th>Nombre</th>
                                <th class="text-center">Año</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($materias)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Sin materias cargadas.</td></tr>
                            <?php else:
                                foreach ($materias as $m): ?>
                                    <tr>
                                        <td class="small text-muted">#<?= (int) $m['id'] ?></td>
                                        <td class="fw-medium"><?= htmlspecialchars((string) $m['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center small"><?= htmlspecialchars((string) ($m['anio'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end text-nowrap">
                                            <a href="index.php?vista=cursos_materias&editar_materia=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-warning py-0 px-2" title="Editar materia">
                                                <i class="bx bx-edit"></i>
                                            </a>
                                            <form method="POST" action="index.php?vista=cursos_materias" class="d-inline" onsubmit="return confirm('¿Eliminar la materia #<?= (int) $m['id'] ?>?');">
                                                <input type="hidden" name="accion" value="eliminar_materia">
                                                <input type="hidden" name="id_materia" value="<?= (int) $m['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Eliminar materia">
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
    </div>
</div>
