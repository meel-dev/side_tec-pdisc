<?php
declare(strict_types=1);

require_once(__DIR__ . '/../srv/utilidades.php');

$cargoActual = (int) ($_SESSION['SESION']['CARGO_ACTUAL'] ?? 0);
if (empty($_SESSION['EXTRA']['Logueado']) || !in_array($cargoActual, [5, 7], true)) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para profesores.</div>';
    return;
}

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_nota') {
    $dniAlumno        = (int) ($_POST['dni'] ?? 0);
    $idMateria        = (int) ($_POST['idMateria'] ?? 0);
    $calificacion     = (float) ($_POST['calificacion'] ?? 0);
    $tipoCalificacion = (int) ($_POST['tipoCalificacion'] ?? 1);
    $fecha            = trim((string) ($_POST['fechaCalificacion'] ?? date('Y-m-d')));

    if ($dniAlumno <= 0 || $idMateria <= 0 || $calificacion < 1 || $calificacion > 10) {
        $alerta = ['tipo' => 'danger', 'mensaje' => 'Verificá alumno, materia y calificación (entre 1 y 10).'];
    } else {
        $stmt = $conexion->prepare(
            'INSERT INTO notas (dni, idMateria, calificacion, fechaCalificacion, tipoCalificacion)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('iidsi', $dniAlumno, $idMateria, $calificacion, $fecha, $tipoCalificacion);
        if ($stmt->execute()) {
            $alerta = ['tipo' => 'success', 'mensaje' => 'Calificación registrada correctamente.'];
        } else {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al guardar la calificación.'];
        }
        $stmt->close();
    }
}

$alumnos = $conexion->query(
    'SELECT a.dni, p.apellido, p.nombre, c.anio, c.division
     FROM alumno a
     INNER JOIN personas p ON p.dni = a.dni
     LEFT JOIN curso c ON c.id = a.idCurso
     WHERE (a.baja IS NULL OR a.baja = 0) AND (p.baja IS NULL OR p.baja = 0)
     ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$materias = $conexion->query('SELECT id, nombre FROM materia ORDER BY nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];

$ultimasNotas = $conexion->query(
    'SELECT n.dni, n.calificacion, n.fechaCalificacion, n.tipoCalificacion,
            p.apellido, p.nombre, m.nombre AS nombreMateria
     FROM notas n
     LEFT JOIN personas p ON p.dni = n.dni
     LEFT JOIN materia m ON m.id = n.idMateria
     ORDER BY n.fechaCalificacion DESC
     LIMIT 25'
)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0">Cargar Notas</h2>
            <p class="text-muted small mb-0">Registro de calificaciones parciales y evaluaciones por alumno y materia.</p>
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
        <div class="card-header bg-light fw-semibold">Nueva calificación</div>
        <div class="card-body">
            <form method="POST" action="index.php?vista=cargar_notas" class="row g-2 align-items-end">
                <input type="hidden" name="accion" value="guardar_nota">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Alumno</label>
                    <select name="dni" class="form-select form-select-sm" required>
                        <option value="">Seleccionar alumno...</option>
                        <?php foreach ($alumnos as $al): ?>
                            <option value="<?= (int) $al['dni'] ?>">
                                <?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'] . ' (' . ($al['anio'] ?? '-') . '°' . ($al['division'] ?? '-') . '°)', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Materia</label>
                    <select name="idMateria" class="form-select form-select-sm" required>
                        <option value="">Seleccionar materia...</option>
                        <?php foreach ($materias as $m): ?>
                            <option value="<?= (int) $m['id'] ?>"><?= htmlspecialchars((string) $m['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Nota (1-10)</label>
                    <input type="number" name="calificacion" class="form-control form-control-sm" min="1" max="10" step="0.5" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Fecha</label>
                    <input type="date" name="fechaCalificacion" class="form-control form-control-sm" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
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
                    <th>Fecha</th>
                    <th>Alumno</th>
                    <th>Materia</th>
                    <th class="text-end">Calificación</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ultimasNotas)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Sin calificaciones registradas.</td></tr>
                <?php else:
                    foreach ($ultimasNotas as $n): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($n['fechaCalificacion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(trim((string) ($n['apellido'] ?? '') . ', ' . (string) ($n['nombre'] ?? ''), ', ') ?: ('DNI ' . (int) $n['dni']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($n['nombreMateria'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end fw-bold"><?= htmlspecialchars((string) $n['calificacion'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>
</div>
