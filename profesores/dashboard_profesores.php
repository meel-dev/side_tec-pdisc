<?php
require_once(__DIR__ . '/../srv/utilidades.php');

$dniProfesor = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);

// Materias asignadas al profesor en `profesormateria`
$stmtMat = $conexion->prepare(
    'SELECT m.id, m.nombre, pm.estadoActividad, pm.situacionRevista, pm.tomaPosesion
     FROM profesormateria pm
     INNER JOIN materia m ON m.id = pm.idMateria
     WHERE pm.dni = ?
     ORDER BY m.nombre ASC'
);
$stmtMat->bind_param('i', $dniProfesor);
$stmtMat->execute();
$materiasAsignadas = $stmtMat->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtMat->close();

$totalCursos   = (int) ($conexion->query('SELECT COUNT(*) AS c FROM curso')->fetch_assoc()['c'] ?? 0);
$totalMaterias = (int) ($conexion->query('SELECT COUNT(*) AS c FROM materia')->fetch_assoc()['c'] ?? 0);
?>

<div class="py-2">
    <h2 class="mb-4">Panel de Profesores</h2>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Mis materias asignadas</div>
                    <div class="fs-3 fw-bold"><?= count($materiasAsignadas) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Cursos en el sistema</div>
                    <div class="fs-3 fw-bold"><?= $totalCursos ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="text-muted small">Carga de calificaciones</div>
                        <div class="fw-semibold">Cierre de período (<?= $totalMaterias ?> materias)</div>
                    </div>
                    <a href="index.php?vista=cierre_periodo" class="btn btn-primary btn-sm mt-2">Ir a cierre de período</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light fw-semibold">Materias asignadas</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Materia</th>
                            <th>Estado</th>
                            <th>Sit. Revista</th>
                            <th>Toma de posesión</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($materiasAsignadas)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Todavía no tenés materias asignadas en <code>profesormateria</code>. Podés ingresar igualmente a <a href="index.php?vista=cierre_periodo">Cierre de período</a>.
                                </td>
                            </tr>
                        <?php else:
                            foreach ($materiasAsignadas as $m): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) $m['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($m['estadoActividad'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($m['situacionRevista'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($m['tomaPosesion'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <a href="index.php?vista=cierre_periodo&materia=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-primary">Cargar notas</a>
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