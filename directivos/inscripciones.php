<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

if (!adminTieneAcceso([6, 7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para directivos y administradores.</div>';
    return;
}

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'inscribir') {
    $dniAlumno = (int) ($_POST['dniAlumno'] ?? 0);
    $idCurso   = (int) ($_POST['idCurso'] ?? 0);

    if ($dniAlumno <= 0 || $idCurso <= 0) {
        $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione un alumno y un curso.'];
    } else {
        $stmtChk = $conexion->prepare('SELECT 1 FROM alumno WHERE dni = ? LIMIT 1');
        $stmtChk->bind_param('i', $dniAlumno);
        $stmtChk->execute();
        $existe = ($stmtChk->get_result()->num_rows > 0);
        $stmtChk->close();

        if ($existe) {
            $stmt = $conexion->prepare('UPDATE alumno SET idCurso = ?, baja = 0, obsBaja = NULL WHERE dni = ?');
            $stmt->bind_param('ii', $idCurso, $dniAlumno);
        } else {
            $stmt = $conexion->prepare('INSERT INTO alumno (dni, idCurso, baja, obsBaja) VALUES (?, ?, 0, NULL)');
            $stmt->bind_param('ii', $dniAlumno, $idCurso);
        }

        if ($stmt->execute()) {
            $alerta = ['tipo' => 'success', 'mensaje' => 'Inscripción guardada correctamente.'];
        } else {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al guardar la inscripción.'];
        }
        $stmt->close();
    }
}

$alumnosDisponibles = $conexion->query(
    'SELECT DISTINCT p.dni, p.nombre, p.apellido
     FROM personas p
     INNER JOIN perfil pf ON pf.dni = p.dni
     WHERE CONCAT(";", pf.cargos, ";") LIKE "%;3;%" AND (p.baja IS NULL OR p.baja = 0)
     ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$cursos = $conexion->query('SELECT id, anio, division, orientacion, turno FROM curso ORDER BY anio ASC, division ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];

$inscripciones = $conexion->query(
    'SELECT a.dni, a.baja, p.nombre, p.apellido,
            c.anio, c.division, c.orientacion, c.turno
     FROM alumno a
     INNER JOIN personas p ON p.dni = a.dni
     LEFT JOIN curso c ON c.id = a.idCurso
     ORDER BY c.anio ASC, c.division ASC, p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0">Inscripciones de Alumnos</h2>
            <p class="text-muted small mb-0">Asignación y cambio de curso de estudiantes.</p>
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

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light fw-semibold">Inscribir / cambiar de curso</div>
        <div class="card-body">
            <form method="POST" action="index.php?vista=inscripciones" class="row g-2 align-items-end">
                <input type="hidden" name="accion" value="inscribir">
                <div class="col-md-5">
                    <label class="form-label small mb-1">Alumno</label>
                    <select name="dniAlumno" class="form-select form-select-sm" required>
                        <option value="">Seleccionar alumno...</option>
                        <?php foreach ($alumnosDisponibles as $al): ?>
                            <option value="<?= (int) $al['dni'] ?>">
                                <?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'] . ' (' . $al['dni'] . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small mb-1">Curso</label>
                    <select name="idCurso" class="form-select form-select-sm" required>
                        <option value="">Seleccionar curso...</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">
                                <?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '° ' . $c['orientacion'] . ' (' . $c['turno'] . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive card shadow-sm">
        <table class="table table-striped mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>DNI</th>
                    <th>Alumno</th>
                    <th>Curso</th>
                    <th>Turno</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($inscripciones)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No hay alumnos inscriptos.</td></tr>
                <?php else:
                    foreach ($inscripciones as $i):
                        $estaDeBaja = !empty($i['baja']);
                        ?>
                        <tr>
                            <td><?= (int) $i['dni'] ?></td>
                            <td><?= htmlspecialchars($i['apellido'] . ', ' . $i['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(($i['anio'] ?? '-') . '° ' . ($i['division'] ?? '-') . '° ' . ($i['orientacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($i['turno'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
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
