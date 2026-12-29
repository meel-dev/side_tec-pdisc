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

    if ($accion === 'crear_curso') {
        $anio        = (int) ($_POST['anio'] ?? 0);
        $division    = (int) ($_POST['division'] ?? 0);
        $orientacion = trim((string) ($_POST['orientacion'] ?? ''));
        $turno       = trim((string) ($_POST['turno'] ?? ''));

        if ($anio <= 0 || $division <= 0 || $orientacion === '' || $turno === '') {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Complete todos los campos del curso.'];
        } else {
            $stmt = $conexion->prepare('INSERT INTO curso (anio, division, orientacion, turno) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('iiss', $anio, $division, $orientacion, $turno);
            if ($stmt->execute()) {
                $alerta = ['tipo' => 'success', 'mensaje' => 'Curso registrado correctamente.'];
            } else {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al registrar el curso.'];
            }
            $stmt->close();
        }
    } elseif ($accion === 'crear_materia') {
        $idMat  = (int) ($_POST['id_materia'] ?? 0);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $anio   = (int) ($_POST['anio'] ?? 0);

        if ($idMat <= 0 || $nombre === '' || $anio <= 0) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Complete código, nombre y año de la materia.'];
        } else {
            $stmt = $conexion->prepare('INSERT INTO materia (id, nombre, anio) VALUES (?, ?, ?)');
            $stmt->bind_param('isi', $idMat, $nombre, $anio);
            if ($stmt->execute()) {
                $alerta = ['tipo' => 'success', 'mensaje' => 'Materia registrada correctamente.'];
            } else {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al registrar la materia (verificá que el código no exista).'];
            }
            $stmt->close();
        }
    } elseif ($accion === 'vincular') {
        $idCurso   = (int) ($_POST['idCurso'] ?? 0);
        $idMateria = (int) ($_POST['idMateria'] ?? 0);
        $modulos   = (int) ($_POST['modulos'] ?? 0);

        if ($idCurso <= 0 || $idMateria <= 0 || $modulos <= 0) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione curso, materia y cantidad de módulos.'];
        } else {
            $stmt = $conexion->prepare('INSERT INTO cursomateria (idMateria, idCurso, modulos) VALUES (?, ?, ?)');
            $stmt->bind_param('iii', $idMateria, $idCurso, $modulos);
            if ($stmt->execute()) {
                $alerta = ['tipo' => 'success', 'mensaje' => 'Materia asignada al curso correctamente.'];
            } else {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al asignar la materia al curso.'];
            }
            $stmt->close();
        }
    }
}

$cursos = $conexion->query('SELECT id, anio, division, orientacion, turno FROM curso ORDER BY anio ASC, division ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];
$materias = $conexion->query('SELECT id, nombre, anio FROM materia ORDER BY nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];
$asignaciones = $conexion->query(
    'SELECT cm.idCurso, cm.idMateria, cm.modulos,
            c.anio, c.division, c.orientacion, c.turno,
            m.nombre AS nombreMateria
     FROM cursomateria cm
     INNER JOIN curso c ON c.id = cm.idCurso
     INNER JOIN materia m ON m.id = cm.idMateria
     ORDER BY c.anio ASC, c.division ASC, m.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0">Cursos y Materias</h2>
            <p class="text-muted small mb-0">Administración de cursos, materias y su vinculación con carga horaria.</p>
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

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light fw-semibold">Nuevo curso</div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=cursos_materias" class="row g-2">
                        <input type="hidden" name="accion" value="crear_curso">
                        <div class="col-6">
                            <input type="number" name="anio" class="form-control form-control-sm" min="1" max="7" placeholder="Año (1-7)" required>
                        </div>
                        <div class="col-6">
                            <input type="number" name="division" class="form-control form-control-sm" min="1" max="20" placeholder="División" required>
                        </div>
                        <div class="col-12">
                            <input type="text" name="orientacion" class="form-control form-control-sm" maxlength="20" placeholder="Orientación (ej. Informática)" required>
                        </div>
                        <div class="col-12">
                            <input type="text" name="turno" class="form-control form-control-sm" maxlength="20" placeholder="Turno (ej. Mañana)" required>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-sm btn-primary">Guardar curso</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light fw-semibold">Nueva materia</div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=cursos_materias" class="row g-2">
                        <input type="hidden" name="accion" value="crear_materia">
                        <div class="col-6">
                            <input type="number" name="id_materia" class="form-control form-control-sm" min="1" placeholder="Código" required>
                        </div>
                        <div class="col-6">
                            <input type="number" name="anio" class="form-control form-control-sm" min="1" max="2100" placeholder="Año" required>
                        </div>
                        <div class="col-12">
                            <input type="text" name="nombre" class="form-control form-control-sm" maxlength="40" placeholder="Nombre de la materia" required>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-sm btn-primary">Guardar materia</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light fw-semibold">Asignar materia a curso</div>
                <div class="card-body">
                    <form method="POST" action="index.php?vista=cursos_materias" class="row g-2">
                        <input type="hidden" name="accion" value="vincular">
                        <div class="col-12">
                            <select name="idCurso" class="form-select form-select-sm" required>
                                <option value="">Seleccionar curso...</option>
                                <?php foreach ($cursos as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>">
                                        <?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '° ' . $c['orientacion'] . ' (' . $c['turno'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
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
                            <input type="number" name="modulos" class="form-control form-control-sm" min="1" max="30" placeholder="Módulos semanales" required>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-sm btn-success">Vincular</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light fw-semibold">Materias asignadas por curso (<?= count($asignaciones) ?>)</div>
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Curso</th>
                        <th>Orientación / Turno</th>
                        <th>Materia</th>
                        <th class="text-end">Módulos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($asignaciones)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Todavía no hay materias asignadas a cursos en <code>cursomateria</code>.</td></tr>
                    <?php else:
                        foreach ($asignaciones as $a): ?>
                            <tr>
                                <td><?= htmlspecialchars($a['anio'] . '° ' . $a['division'] . '°', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($a['orientacion'] . ' — ' . $a['turno'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $a['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end fw-semibold"><?= (int) $a['modulos'] ?></td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
