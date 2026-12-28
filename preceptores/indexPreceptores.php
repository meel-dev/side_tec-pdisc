<?php
require_once(__DIR__ . '/../srv/utilidades.php');

$dniPreceptor = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);

// Cursos asignados al preceptor
$stmtCursos = $conexion->prepare(
    'SELECT c.id, c.anio, c.division, c.orientacion,
            (SELECT COUNT(*) FROM alumno a WHERE a.idCurso = c.id AND (a.baja IS NULL OR a.baja = 0)) AS cantAlumnos
     FROM preceptorcurso pc
     INNER JOIN curso c ON c.id = pc.idCurso
     WHERE pc.dni = ?
     ORDER BY c.anio ASC, c.division ASC'
);
$stmtCursos->bind_param('i', $dniPreceptor);
$stmtCursos->execute();
$cursosAsignados = $stmtCursos->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtCursos->close();
?>

<div class="py-2">
    <h2 class="mb-4">Panel de Preceptoría</h2>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title"><i class="bx bx-calendar-check me-1"></i> Asistencias</h5>
                    <p class="card-text text-muted small">Registrá y verificá la asistencia diaria por curso.</p>
                    <a href="index.php?vista=asistencias" class="btn btn-primary btn-sm">Cargar asistencias</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title"><i class="bx bx-book-open me-1"></i> Libro matriz</h5>
                    <p class="card-text text-muted small">Consultá el historial académico y trayectorias.</p>
                    <a href="index.php?vista=libro_matriz" class="btn btn-primary btn-sm">Abrir libro matriz</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title"><i class="bx bx-file me-1"></i> Actas y listados</h5>
                    <p class="card-text text-muted small">Gestioná actas escolares y nóminas de alumnos.</p>
                    <div class="d-flex gap-2">
                        <a href="index.php?vista=actas" class="btn btn-outline-primary btn-sm">Cargar actas</a>
                        <a href="index.php?vista=alumnos" class="btn btn-outline-secondary btn-sm">Ver alumnos</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light fw-semibold">Mis cursos asignados</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Curso</th>
                            <th>Orientación</th>
                            <th>Alumnos activos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cursosAsignados)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Todavía no tenés cursos asignados en <code>preceptorcurso</code>.</td></tr>
                        <?php else:
                            foreach ($cursosAsignados as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) $c['anio'] . '° ' . (string) $c['division'] . '°', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($c['orientacion'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $c['cantAlumnos'] ?></td>
                                    <td>
                                        <a href="index.php?vista=asistencias&curso=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-primary">Asistencias</a>
                                        <a href="index.php?vista=alumnos&curso=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-secondary">Alumnos</a>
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