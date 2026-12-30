<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_preceptor.php');

if (!precTieneAcceso()) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para preceptoría.</div>';
    return;
}

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'crear_previa') {
        $dni         = (int) ($_POST['dni'] ?? 0);
        $idCurso     = (int) ($_POST['idCurso'] ?? 0);
        $idMateria   = (int) ($_POST['idMateria'] ?? 0);
        $notaRaw     = trim((string) ($_POST['notaActualizada'] ?? ''));
        $nota        = $notaRaw !== '' ? (float) $notaRaw : null;
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $fecha       = trim((string) ($_POST['fechaPrevia'] ?? date('Y-m-d')));

        if ($dni <= 0 || $idCurso <= 0 || $idMateria <= 0) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione alumno, curso y materia.'];
        } else {
            $descParam = $descripcion !== '' ? mb_substr($descripcion, 0, 50) : null;
            $baja      = 0;
            $stmt      = $conexion->prepare(
                'INSERT INTO previas (dni, idCurso, idMateria, notaActualizada, descripcion, fechaPrevia, baja, obsBaja)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NULL)'
            );
            $stmt->bind_param('iiidssi', $dni, $idCurso, $idMateria, $nota, $descParam, $fecha, $baja);
            if ($stmt->execute()) {
                $alerta = ['tipo' => 'success', 'mensaje' => 'Materia previa registrada correctamente.'];
            } else {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al registrar la materia previa.'];
            }
            $stmt->close();
        }
    } elseif ($accion === 'cerrar_previa') {
        $dni       = (int) ($_POST['dni'] ?? 0);
        $idCurso   = (int) ($_POST['idCurso'] ?? 0);
        $idMateria = (int) ($_POST['idMateria'] ?? 0);
        $notaFinal = (float) ($_POST['notaFinal'] ?? 7);

        if ($dni > 0 && $idCurso > 0 && $idMateria > 0) {
            $obs  = 'Aprobada / Saldada';
            $stmt = $conexion->prepare(
                'UPDATE previas
                 SET notaActualizada = ?, baja = 1, obsBaja = ?
                 WHERE dni = ? AND idCurso = ? AND idMateria = ? AND (baja IS NULL OR baja = 0)
                 LIMIT 1'
            );
            if ($stmt) {
                $stmt->bind_param('dsiii', $notaFinal, $obs, $dni, $idCurso, $idMateria);
                $stmt->execute();
                $ok = $stmt->affected_rows > 0;
                $stmt->close();
                $alerta = $ok
                    ? ['tipo' => 'success', 'mensaje' => 'Previa marcada como aprobada y cerrada.']
                    : ['tipo' => 'warning', 'mensaje' => 'No se pudo actualizar la previa seleccionada.'];
            }
        }
    }
}

$alumnos  = $conexion->query('SELECT a.dni, p.apellido, p.nombre FROM alumno a INNER JOIN personas p ON p.dni = a.dni WHERE (a.baja IS NULL OR a.baja = 0) ORDER BY p.apellido ASC, p.nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];
$cursos   = $conexion->query('SELECT id, anio, division, orientacion FROM curso ORDER BY anio ASC, division ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];
$materias = $conexion->query('SELECT id, nombre FROM materia ORDER BY nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];

$previas = $conexion->query(
    'SELECT pr.dni, pr.idCurso, pr.idMateria, pr.notaActualizada, pr.descripcion, pr.fechaPrevia, pr.baja,
            p.apellido, p.nombre, m.nombre AS nombreMateria,
            c.anio, c.division, c.orientacion
     FROM previas pr
     LEFT JOIN personas p ON p.dni = pr.dni
     LEFT JOIN materia m ON m.id = pr.idMateria
     LEFT JOIN curso c ON c.id = pr.idCurso
     WHERE pr.baja IS NULL OR pr.baja = 0
     ORDER BY pr.fechaPrevia DESC, p.apellido ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Materias Previas</h2>
            <p class="text-muted small mb-0">Registro, seguimiento y cierre de materias adeudadas (<code>previas</code>).</p>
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

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-dark text-white fw-semibold py-2">
            <i class="bx bx-plus-circle me-1"></i>Registrar materia previa
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?vista=previas" class="row g-2 align-items-end">
                <input type="hidden" name="accion" value="crear_previa">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Alumno *</label>
                    <select name="dni" class="form-select form-select-sm" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($alumnos as $a): ?>
                            <option value="<?= (int) $a['dni'] ?>"><?= htmlspecialchars($a['apellido'] . ', ' . $a['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Curso origen *</label>
                    <select name="idCurso" class="form-select form-select-sm" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '°', ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Materia *</label>
                    <select name="idMateria" class="form-select form-select-sm" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($materias as $m): ?>
                            <option value="<?= (int) $m['id'] ?>"><?= htmlspecialchars((string) $m['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Observación / Mesa</label>
                    <input type="text" name="descripcion" class="form-control form-control-sm" maxlength="50" placeholder="Ej. Mesa Febrero">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-save me-1"></i>Registrar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive card border-0 shadow-sm">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Alumno</th>
                    <th>Curso</th>
                    <th>Materia</th>
                    <th>Observación</th>
                    <th>Fecha</th>
                    <th class="text-end">Cerrar / Aprobar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($previas)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No hay materias previas activas.</td></tr>
                <?php else:
                    foreach ($previas as $pr): ?>
                        <tr>
                            <td class="fw-medium"><?= htmlspecialchars(trim((string) ($pr['apellido'] ?? '') . ', ' . (string) ($pr['nombre'] ?? ''), ', ') ?: ('DNI ' . (int) $pr['dni']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small"><?= htmlspecialchars(($pr['anio'] ?? '-') . '° ' . ($pr['division'] ?? '-') . '°', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($pr['nombreMateria'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small text-muted"><?= htmlspecialchars((string) ($pr['descripcion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small text-nowrap"><?= htmlspecialchars((string) ($pr['fechaPrevia'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end text-nowrap">
                                <form method="POST" action="index.php?vista=previas" class="d-inline-flex align-items-center gap-1" onsubmit="return confirm('¿Marcar esta previa como aprobada?');">
                                    <input type="hidden" name="accion" value="cerrar_previa">
                                    <input type="hidden" name="dni" value="<?= (int) $pr['dni'] ?>">
                                    <input type="hidden" name="idCurso" value="<?= (int) $pr['idCurso'] ?>">
                                    <input type="hidden" name="idMateria" value="<?= (int) $pr['idMateria'] ?>">
                                    <input type="number" name="notaFinal" class="form-control form-control-sm text-center" style="width: 68px;" min="7" max="10" step="0.5" value="7" title="Nota de aprobación">
                                    <button type="submit" class="btn btn-sm btn-success" title="Marcar como aprobada">
                                        <i class="bx bx-check"></i> Aprobada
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
