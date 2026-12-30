<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_preceptor.php');

if (!precTieneAcceso()) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para preceptoría.</div>';
    return;
}

$conexion->query(
    "CREATE TABLE IF NOT EXISTS `actas` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `dniAlumno` INT(11) DEFAULT NULL,
        `dniPreceptor` INT(11) DEFAULT NULL,
        `fecha` DATE NOT NULL,
        `motivo` VARCHAR(100) NOT NULL,
        `descripcion` TEXT NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_actas_alumno` (`dniAlumno`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci"
);

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'crear_acta') {
        $dniAlumno    = (int) ($_POST['dniAlumno'] ?? 0);
        $dniPreceptor = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
        $fecha        = trim((string) ($_POST['fecha'] ?? date('Y-m-d')));
        $motivo       = trim((string) ($_POST['motivo'] ?? ''));
        $descripcion  = trim((string) ($_POST['descripcion'] ?? ''));

        if ($dniAlumno <= 0 || $motivo === '' || $descripcion === '') {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Complete alumno, motivo y descripción del acta.'];
        } else {
            $motivoParam = mb_substr($motivo, 0, 100);
            $stmt        = $conexion->prepare(
                'INSERT INTO actas (dniAlumno, dniPreceptor, fecha, motivo, descripcion) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('iisss', $dniAlumno, $dniPreceptor, $fecha, $motivoParam, $descripcion);
            if ($stmt->execute()) {
                $alerta = ['tipo' => 'success', 'mensaje' => 'Acta registrada correctamente.'];
            } else {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al registrar el acta.'];
            }
            $stmt->close();
        }
    } elseif ($accion === 'eliminar_acta') {
        $idActa = (int) ($_POST['id_acta'] ?? 0);
        if ($idActa > 0) {
            $stmtDel = $conexion->prepare('DELETE FROM actas WHERE id = ? LIMIT 1');
            if ($stmtDel) {
                $stmtDel->bind_param('i', $idActa);
                $stmtDel->execute();
                $ok = $stmtDel->affected_rows > 0;
                $stmtDel->close();
                $alerta = $ok
                    ? ['tipo' => 'success', 'mensaje' => "Acta #{$idActa} eliminada."]
                    : ['tipo' => 'warning', 'mensaje' => 'No se encontró el acta indicada.'];
            }
        }
    }
}

$filtroAlumno = isset($_GET['alumno']) ? (int) $_GET['alumno'] : 0;

$alumnos = $conexion->query(
    'SELECT a.dni, p.apellido, p.nombre FROM alumno a INNER JOIN personas p ON p.dni = a.dni ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$sqlActas = '
    SELECT ac.id, ac.dniAlumno, ac.fecha, ac.motivo, ac.descripcion,
           pa.apellido AS apeAlu, pa.nombre AS nomAlu,
           pp.apellido AS apePre, pp.nombre AS nomPre
    FROM actas ac
    LEFT JOIN personas pa ON pa.dni = ac.dniAlumno
    LEFT JOIN personas pp ON pp.dni = ac.dniPreceptor
';
if ($filtroAlumno > 0) {
    $sqlActas .= ' WHERE ac.dniAlumno = ' . $filtroAlumno;
}
$sqlActas .= ' ORDER BY ac.fecha DESC, ac.id DESC';
$actas = $conexion->query($sqlActas)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Actas Escolares</h2>
            <p class="text-muted small mb-0">Registro y consulta de actas disciplinarias y de seguimiento familiar.</p>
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
            <i class="bx bx-file-blank me-1"></i>Nueva acta
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?vista=actas&alumno=<?= $filtroAlumno ?>" class="row g-2">
                <input type="hidden" name="accion" value="crear_acta">
                <div class="col-md-4">
                    <label class="form-label small mb-1">Alumno *</label>
                    <select name="dniAlumno" class="form-select form-select-sm" required>
                        <option value="">Seleccionar alumno...</option>
                        <?php foreach ($alumnos as $a): ?>
                            <option value="<?= (int) $a['dni'] ?>" <?= ((int) $a['dni'] === $filtroAlumno) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['apellido'] . ', ' . $a['nombre'] . ' (' . $a['dni'] . ')', ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Fecha *</label>
                    <input type="date" name="fecha" class="form-control form-control-sm" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small mb-1">Motivo *</label>
                    <input type="text" name="motivo" class="form-control form-control-sm" maxlength="100" placeholder="Motivo del acta" required>
                </div>
                <div class="col-12">
                    <label class="form-label small mb-1">Descripción *</label>
                    <textarea name="descripcion" class="form-control form-control-sm" rows="2" placeholder="Detalle de lo sucedido y acuerdos..." required></textarea>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-save me-1"></i>Guardar acta</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <span class="fw-semibold">Historial de actas (<?= count($actas) ?>)</span>
            <form method="GET" action="index.php" class="d-flex gap-1">
                <input type="hidden" name="vista" value="actas">
                <select name="alumno" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0" <?= $filtroAlumno === 0 ? 'selected' : '' ?>>Todos los alumnos</option>
                    <?php foreach ($alumnos as $a): ?>
                        <option value="<?= (int) $a['dni'] ?>" <?= ((int) $a['dni'] === $filtroAlumno) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($a['apellido'] . ', ' . $a['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Alumno</th>
                        <th>Motivo</th>
                        <th>Descripción</th>
                        <th>Registrada por</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($actas)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay actas registradas.</td></tr>
                    <?php else:
                        foreach ($actas as $ac): ?>
                            <tr>
                                <td class="fw-semibold"><?= (int) $ac['id'] ?></td>
                                <td class="small text-nowrap"><?= htmlspecialchars((string) $ac['fecha'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="fw-medium"><?= htmlspecialchars(trim((string) ($ac['apeAlu'] ?? '') . ', ' . (string) ($ac['nomAlu'] ?? ''), ', ') ?: ('DNI ' . (int) $ac['dniAlumno']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars((string) $ac['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small"><?= nl2br(htmlspecialchars((string) $ac['descripcion'], ENT_QUOTES, 'UTF-8')) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars(trim((string) ($ac['apePre'] ?? '') . ', ' . (string) ($ac['nomPre'] ?? ''), ', ') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end">
                                    <form method="POST" action="index.php?vista=actas&alumno=<?= $filtroAlumno ?>" class="d-inline" onsubmit="return confirm('¿Eliminar el acta #<?= (int) $ac['id'] ?>?');">
                                        <input type="hidden" name="accion" value="eliminar_acta">
                                        <input type="hidden" name="id_acta" value="<?= (int) $ac['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2"><i class="bx bx-trash"></i></button>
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
