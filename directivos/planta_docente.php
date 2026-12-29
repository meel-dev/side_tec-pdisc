<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

if (!adminTieneAcceso([6, 7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para directivos y administradores.</div>';
    return;
}

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'asignar_docente') {
    $dni       = (int) ($_POST['dni'] ?? 0);
    $idMateria = (int) ($_POST['idMateria'] ?? 0);
    $situacion = trim((string) ($_POST['situacionRevista'] ?? ''));
    $toma      = trim((string) ($_POST['tomaPosesion'] ?? ''));
    $puntaje   = (int) ($_POST['puntaje'] ?? 0);

    if ($dni <= 0 || $idMateria <= 0) {
        $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione un docente y una materia.'];
    } else {
        $estadoAct = 1;
        $tomaParam = $toma !== '' ? $toma : null;
        $sitParam  = $situacion !== '' ? mb_substr($situacion, 0, 40) : null;

        $stmt = $conexion->prepare(
            'INSERT INTO profesormateria (dni, idMateria, estadoActividad, puntaje, tomaPosesion, situacionRevista)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('iiiiss', $dni, $idMateria, $estadoAct, $puntaje, $tomaParam, $sitParam);
        if ($stmt->execute()) {
            $alerta = ['tipo' => 'success', 'mensaje' => 'Materia asignada al docente correctamente.'];
        } else {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'No se pudo registrar la asignación docente.'];
        }
        $stmt->close();
    }
}

$docentes = $conexion->query(
    'SELECT DISTINCT p.dni, p.nombre, p.apellido
     FROM personas p
     INNER JOIN perfil pf ON pf.dni = p.dni
     WHERE CONCAT(";", pf.cargos, ";") LIKE "%;5;%" AND (p.baja IS NULL OR p.baja = 0)
     ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$materias = $conexion->query('SELECT id, nombre FROM materia ORDER BY nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];

$planta = $conexion->query(
    'SELECT pm.dni, pm.idMateria, pm.estadoActividad, pm.puntaje, pm.tomaPosesion, pm.situacionRevista,
            p.nombre, p.apellido, m.nombre AS nombreMateria
     FROM profesormateria pm
     INNER JOIN personas p ON p.dni = pm.dni
     INNER JOIN materia m ON m.id = pm.idMateria
     ORDER BY p.apellido ASC, p.nombre ASC, m.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0">Planta Docente</h2>
            <p class="text-muted small mb-0">Asignación de materias, situación de revista y toma de posesión.</p>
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
        <div class="card-header bg-light fw-semibold">Asignar materia a docente</div>
        <div class="card-body">
            <form method="POST" action="index.php?vista=planta_docente" class="row g-2 align-items-end">
                <input type="hidden" name="accion" value="asignar_docente">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Docente</label>
                    <select name="dni" class="form-select form-select-sm" required>
                        <option value="">Seleccionar docente...</option>
                        <?php foreach ($docentes as $d): ?>
                            <option value="<?= (int) $d['dni'] ?>">
                                <?= htmlspecialchars($d['apellido'] . ', ' . $d['nombre'] . ' (' . $d['dni'] . ')', ENT_QUOTES, 'UTF-8') ?>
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
                    <label class="form-label small mb-1">Sit. de revista</label>
                    <select name="situacionRevista" class="form-select form-select-sm">
                        <option value="Titular">Titular</option>
                        <option value="Provisional">Provisional</option>
                        <option value="Suplente">Suplente</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Toma posesión</label>
                    <input type="date" name="tomaPosesion" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary">Asignar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive card shadow-sm">
        <table class="table table-striped mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Docente</th>
                    <th>DNI</th>
                    <th>Materia</th>
                    <th>Sit. Revista</th>
                    <th>Toma de posesión</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($planta)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Sin asignaciones docentes cargadas en <code>profesormateria</code>.</td></tr>
                <?php else:
                    foreach ($planta as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $p['dni'] ?></td>
                            <td><?= htmlspecialchars((string) $p['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($p['situacionRevista'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($p['tomaPosesion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>
</div>
