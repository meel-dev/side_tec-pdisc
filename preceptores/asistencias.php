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
$tiposAsis    = precTiposAsistencia();

$idCursoSel = isset($_GET['curso']) ? (int) $_GET['curso'] : (!empty($cursos) ? (int) $cursos[0]['id'] : 0);
$fechaSel   = isset($_GET['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['fecha'])
    ? (string) $_GET['fecha']
    : date('Y-m-d');

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_asistencias') {
    $idCursoPost = (int) ($_POST['idCurso'] ?? 0);
    $fechaPost   = trim((string) ($_POST['fecha'] ?? date('Y-m-d')));
    $marcas      = isset($_POST['asistencia']) && is_array($_POST['asistencia']) ? $_POST['asistencia'] : [];

    if ($idCursoPost > 0) {
        $idCursoSel = $idCursoPost;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaPost)) {
        $fechaSel = $fechaPost;
    }

    if ($idCursoSel <= 0 || empty($marcas)) {
        $alerta = ['tipo' => 'warning', 'mensaje' => 'No se recibieron asistencias para guardar.'];
    } else {
        $guardadas = 0;
        $conexion->begin_transaction();
        try {
            $stmtDel = $conexion->prepare('DELETE FROM asistencias WHERE dni = ? AND idCurso = ? AND fechaAsistencia = ?');
            $stmtIns = $conexion->prepare('INSERT INTO asistencias (dni, idCurso, tipoAsistencia, fechaAsistencia) VALUES (?, ?, ?, ?)');

            foreach ($marcas as $dniKey => $tipoRaw) {
                $dniAlu = (int) $dniKey;
                $tipo   = strtoupper(trim((string) $tipoRaw));
                if ($dniAlu <= 0 || !isset($tiposAsis[$tipo])) {
                    continue;
                }
                $stmtDel->bind_param('iis', $dniAlu, $idCursoSel, $fechaSel);
                $stmtDel->execute();

                $stmtIns->bind_param('iiss', $dniAlu, $idCursoSel, $tipo, $fechaSel);
                $stmtIns->execute();
                $guardadas++;
            }

            $stmtDel->close();
            $stmtIns->close();
            $conexion->commit();

            $alerta = ['tipo' => 'success', 'mensaje' => "Parte de asistencia guardado para {$guardadas} alumno(s) ({$fechaSel})."];
        } catch (Throwable $e) {
            $conexion->rollback();
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al guardar asistencias: ' . $e->getMessage()];
        }
    }
}

// Alumnos del curso seleccionado
$alumnosCurso = [];
if ($idCursoSel > 0) {
    $stmtAl = $conexion->prepare(
        'SELECT a.dni, p.apellido, p.nombre
         FROM alumno a
         INNER JOIN personas p ON p.dni = a.dni
         WHERE a.idCurso = ? AND (a.baja IS NULL OR a.baja = 0) AND (p.baja IS NULL OR p.baja = 0)
         ORDER BY p.apellido ASC, p.nombre ASC'
    );
    if ($stmtAl) {
        $stmtAl->bind_param('i', $idCursoSel);
        $stmtAl->execute();
        $alumnosCurso = $stmtAl->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtAl->close();
    }
}

// Asistencias ya registradas en esa fecha y curso
$asistenciasFecha = [];
$resumenAcumulado = [];
if ($idCursoSel > 0) {
    $stmtF = $conexion->prepare(
        'SELECT dni, tipoAsistencia FROM asistencias WHERE idCurso = ? AND fechaAsistencia = ?'
    );
    if ($stmtF) {
        $stmtF->bind_param('is', $idCursoSel, $fechaSel);
        $stmtF->execute();
        $resF = $stmtF->get_result();
        while ($ff = $resF->fetch_assoc()) {
            $asistenciasFecha[(int) $ff['dni']] = strtoupper(trim((string) $ff['tipoAsistencia']));
        }
        $stmtF->close();
    }

    $stmtAcum = $conexion->prepare(
        'SELECT dni,
                SUM(CASE WHEN tipoAsistencia = "P" THEN 1 ELSE 0 END) AS p,
                SUM(CASE WHEN tipoAsistencia = "T" THEN 1 ELSE 0 END) AS t,
                SUM(CASE WHEN tipoAsistencia = "F" THEN 1 ELSE 0 END) AS f,
                SUM(CASE WHEN tipoAsistencia = "J" THEN 1 ELSE 0 END) AS j
         FROM asistencias
         WHERE idCurso = ?
         GROUP BY dni'
    );
    if ($stmtAcum) {
        $stmtAcum->bind_param('i', $idCursoSel);
        $stmtAcum->execute();
        $resAc = $stmtAcum->get_result();
        while ($fa = $resAc->fetch_assoc()) {
            $resumenAcumulado[(int) $fa['dni']] = [
                'P' => (int) $fa['p'],
                'T' => (int) $fa['t'],
                'F' => (int) $fa['f'],
                'J' => (int) $fa['j'],
            ];
        }
        $stmtAcum->close();
    }
}

$yaCargadaFecha = !empty($asistenciasFecha);
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Control Diario de Asistencias</h2>
            <p class="text-muted small mb-0">Seleccioná curso y fecha para registrar o actualizar el parte diario (<code>P</code>, <code>T</code>, <code>F</code>, <code>J</code>).</p>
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

    <!-- Selector de curso y fecha -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="vista" value="asistencias">
                <div class="col-md-6">
                    <label for="as_curso" class="form-label small fw-semibold mb-1">Curso</label>
                    <select id="as_curso" name="curso" class="form-select form-select-sm" required>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === $idCursoSel) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(precFormatearCurso($c), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="as_fecha" class="form-label small fw-semibold mb-1">Fecha</label>
                    <input type="date" id="as_fecha" name="fecha" class="form-control form-control-sm" value="<?= htmlspecialchars($fechaSel, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-search me-1"></i>Cargar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Parte diario -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <div>
                <span class="fw-semibold"><i class="bx bx-calendar-check me-1"></i>Parte del <?= htmlspecialchars($fechaSel, ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($yaCargadaFecha): ?>
                    <span class="badge text-bg-success ms-2">Ya cargado (editable)</span>
                <?php else: ?>
                    <span class="badge text-bg-warning ms-2">Sin registrar aún</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($alumnosCurso)): ?>
                <button type="button" class="btn btn-sm btn-outline-light" id="btnTodosPresentes">
                    <i class="bx bx-check-double me-1"></i>Marcar todos Presentes
                </button>
            <?php endif; ?>
        </div>

        <div class="card-body p-0">
            <?php if (empty($alumnosCurso)): ?>
                <div class="text-center text-muted py-4">No hay alumnos activos en el curso seleccionado.</div>
            <?php else: ?>
                <form method="POST" action="index.php?vista=asistencias&curso=<?= $idCursoSel ?>&fecha=<?= urlencode($fechaSel) ?>">
                    <input type="hidden" name="accion" value="guardar_asistencias">
                    <input type="hidden" name="idCurso" value="<?= $idCursoSel ?>">
                    <input type="hidden" name="fecha" value="<?= htmlspecialchars($fechaSel, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Alumno</th>
                                    <th class="text-center">Asistencia del día</th>
                                    <th class="text-center">Acumulado del curso</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alumnosCurso as $al):
                                    $dniA   = (int) $al['dni'];
                                    $estado = $asistenciasFecha[$dniA] ?? 'P';
                                    $acum   = $resumenAcumulado[$dniA] ?? ['P' => 0, 'T' => 0, 'F' => 0, 'J' => 0];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-medium"><?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="small text-muted">DNI <?= $dniA ?></div>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm" role="group">
                                                <?php foreach ($tiposAsis as $cod => $meta):
                                                    $codStr = (string) $cod;
                                                    $radId  = 'as_' . $dniA . '_' . $codStr;
                                                    ?>
                                                    <input
                                                        type="radio"
                                                        class="btn-check js-radio-asis"
                                                        name="asistencia[<?= $dniA ?>]"
                                                        id="<?= htmlspecialchars($radId, ENT_QUOTES, 'UTF-8') ?>"
                                                        value="<?= htmlspecialchars($codStr, ENT_QUOTES, 'UTF-8') ?>"
                                                        <?= $estado === $codStr ? 'checked' : '' ?>
                                                    >
                                                    <label class="btn <?= htmlspecialchars($meta['btn'], ENT_QUOTES, 'UTF-8') ?>" for="<?= htmlspecialchars($radId, ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($meta['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <?= htmlspecialchars($codStr, ENT_QUOTES, 'UTF-8') ?>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td class="text-center small text-nowrap">
                                            <span class="badge text-bg-success"><?= $acum['P'] ?>P</span>
                                            <span class="badge text-bg-warning"><?= $acum['T'] ?>T</span>
                                            <span class="badge text-bg-danger"><?= $acum['F'] ?>F</span>
                                            <span class="badge text-bg-info"><?= $acum['J'] ?>J</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                        <span class="small text-muted">P = Presente · T = Tarde · F = Falta · J = Justificada</span>
                        <button type="submit" class="btn btn-primary btn-sm px-4">
                            <i class="bx bx-save me-1"></i>Guardar asistencia
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    const btnTodos = document.getElementById('btnTodosPresentes');
    if (btnTodos) {
        btnTodos.addEventListener('click', () => {
            document.querySelectorAll('.js-radio-asis[value="P"]').forEach((r) => {
                r.checked = true;
            });
        });
    }
})();
</script>
