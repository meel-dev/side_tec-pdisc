<?php
require_once(__DIR__ . '/../srv/utilidades.php');

$idAlumno = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
$materiaSeleccionada = isset($_POST['materia']) ? (string) $_POST['materia'] : 'todas';

// Mes y año para el calendario de asistencias
$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : (int) date('n');
$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : (int) date('Y');
if ($mes < 1 || $mes > 12) {
    $mes = (int) date('n');
}
if ($ano < 2000 || $ano > 2100) {
    $ano = (int) date('Y');
}

$meses = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
];
$nombreMes = $meses[$mes];

$mesAnterior  = $mes === 1 ? 12 : $mes - 1;
$anoAnterior  = $mes === 1 ? $ano - 1 : $ano;
$mesSiguiente = $mes === 12 ? 1 : $mes + 1;
$anoSiguiente = $mes === 12 ? $ano + 1 : $ano;

// Abrir el acordeón correspondiente si el usuario interactuó con filtros o calendario
$abrirNotasPorMateria = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['materia']));
$abrirAsistencias     = isset($_GET['mes']) || isset($_GET['ano']);
?>

<style>
    .alumno-calendar { background: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08); padding: 16px; max-width: 720px; margin: 0 auto; }
    .alumno-calendar table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    .alumno-calendar th, .alumno-calendar td { border: 1px solid #dee2e6; padding: 10px; text-align: center; vertical-align: middle; }
    .alumno-calendar th { background-color: #f8f9fa; font-weight: 600; }
    .alumno-calendar .asistencia { background-color: #d1e7dd; color: #0f5132; font-weight: 600; }
    .alumno-calendar .falta { background-color: #f8d7da; color: #842029; font-weight: 600; }
    .alumno-calendar .tarde { background-color: #fff3cd; color: #664d03; font-weight: 600; }
</style>

<div class="py-2">
    <h2 class="mb-4">Información del alumno</h2>

    <div class="accordion accordion-flush border rounded" id="accordionAlumno">

        <!-- 1. BOLETÍN -->
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingBoletin">
                <button class="accordion-button <?= ($abrirNotasPorMateria || $abrirAsistencias) ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseBoletin" aria-expanded="<?= ($abrirNotasPorMateria || $abrirAsistencias) ? 'false' : 'true' ?>" aria-controls="collapseBoletin">
                    Boletín
                </button>
            </h2>
            <div id="collapseBoletin" class="accordion-collapse collapse <?= ($abrirNotasPorMateria || $abrirAsistencias) ? '' : 'show' ?>" aria-labelledby="headingBoletin" data-bs-parent="#accordionAlumno">
                <div class="accordion-body">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">Materia</th>
                                    <th scope="col">1° Informe de avance</th>
                                    <th scope="col">1° Cuatrimestre</th>
                                    <th scope="col">2° Informe de avance</th>
                                    <th scope="col">2° Cuatrimestre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $materiasBoletin = [];
                                $stmtBoletin = $conexion->prepare(
                                    'SELECT m.id, m.nombre, n.calificacion, n.tipoCalificacion
                                     FROM materia m
                                     INNER JOIN notas n ON m.id = n.idMateria
                                     WHERE n.dni = ?
                                     ORDER BY m.nombre ASC'
                                );
                                $stmtBoletin->bind_param('i', $idAlumno);
                                $stmtBoletin->execute();
                                $resBoletin = $stmtBoletin->get_result();

                                while ($row = $resBoletin->fetch_assoc()) {
                                    $mid = (int) $row['id'];
                                    if (!isset($materiasBoletin[$mid])) {
                                        $materiasBoletin[$mid] = [
                                            'nombre'          => $row['nombre'],
                                            'primer_avance'   => 'Sin nota',
                                            'primer_informe'  => 'Sin nota',
                                            'segundo_avance'  => 'Sin nota',
                                            'segundo_informe' => 'Sin nota',
                                        ];
                                    }
                                    switch ((int) $row['tipoCalificacion']) {
                                        case 6: $materiasBoletin[$mid]['primer_avance']   = $row['calificacion']; break;
                                        case 7: $materiasBoletin[$mid]['primer_informe']  = $row['calificacion']; break;
                                        case 8: $materiasBoletin[$mid]['segundo_avance']  = $row['calificacion']; break;
                                        case 9: $materiasBoletin[$mid]['segundo_informe'] = $row['calificacion']; break;
                                    }
                                }
                                $stmtBoletin->close();

                                if (empty($materiasBoletin)): ?>
                                    <tr><td colspan="5" class="text-center text-muted">No se encontraron calificaciones cargadas.</td></tr>
                                <?php else:
                                    foreach ($materiasBoletin as $mat): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) $mat['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $mat['primer_avance'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $mat['primer_informe'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $mat['segundo_avance'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $mat['segundo_informe'], ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. NOTAS POR MATERIA -->
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingNotasMateria">
                <button class="accordion-button <?= $abrirNotasPorMateria ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNotasMateria" aria-expanded="<?= $abrirNotasPorMateria ? 'true' : 'false' ?>" aria-controls="collapseNotasMateria">
                    Notas por materia
                </button>
            </h2>
            <div id="collapseNotasMateria" class="accordion-collapse collapse <?= $abrirNotasPorMateria ? 'show' : '' ?>" aria-labelledby="headingNotasMateria" data-bs-parent="#accordionAlumno">
                <div class="accordion-body">
                    <form method="POST" action="index.php?vista=inicio" class="row g-2 align-items-end mb-3">
                        <div class="col-md-8">
                            <label for="materiaSelect" class="form-label">Seleccioná una materia:</label>
                            <select id="materiaSelect" name="materia" class="form-select" required>
                                <option value="todas" <?= $materiaSeleccionada === 'todas' ? 'selected' : '' ?>>Todas las materias</option>
                                <?php
                                $resMat = $conexion->query('SELECT id, nombre FROM materia ORDER BY nombre ASC');
                                if ($resMat && $resMat->num_rows > 0):
                                    while ($rowMat = $resMat->fetch_assoc()):
                                        $selected = ((string) $rowMat['id'] === $materiaSeleccionada) ? 'selected' : '';
                                        ?>
                                        <option value="<?= (int) $rowMat['id'] ?>" <?= $selected ?>>
                                            <?= htmlspecialchars((string) $rowMat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endwhile;
                                endif; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn-notas w-100">Mostrar notas</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">Materia</th>
                                    <th scope="col">Nota</th>
                                    <th scope="col">Tipo de nota</th>
                                    <th scope="col">Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($materiaSeleccionada !== 'todas' && ctype_digit($materiaSeleccionada)) {
                                    $idMatFiltro = (int) $materiaSeleccionada;
                                    $stmtNotas = $conexion->prepare(
                                        'SELECT m.nombre, n.calificacion, n.fechaCalificacion, n.tipoCalificacion
                                         FROM materia m
                                         INNER JOIN notas n ON m.id = n.idMateria
                                         WHERE n.dni = ? AND n.idMateria = ? AND n.tipoCalificacion <= 4
                                         ORDER BY n.fechaCalificacion DESC'
                                    );
                                    $stmtNotas->bind_param('ii', $idAlumno, $idMatFiltro);
                                } else {
                                    $stmtNotas = $conexion->prepare(
                                        'SELECT m.nombre, n.calificacion, n.fechaCalificacion, n.tipoCalificacion
                                         FROM materia m
                                         INNER JOIN notas n ON m.id = n.idMateria
                                         WHERE n.dni = ? AND n.tipoCalificacion <= 4
                                         ORDER BY n.fechaCalificacion DESC'
                                    );
                                    $stmtNotas->bind_param('i', $idAlumno);
                                }

                                $stmtNotas->execute();
                                $resNotas = $stmtNotas->get_result();

                                $tiposNota = [
                                    1 => 'Trabajo Práctico',
                                    2 => 'Examen',
                                    3 => 'Nota Concepto',
                                    4 => 'Nota Asistencia',
                                ];

                                if ($resNotas->num_rows > 0):
                                    while ($row = $resNotas->fetch_assoc()):
                                        $tipoTexto = $tiposNota[(int) $row['tipoCalificacion']] ?? 'Otro';
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) $row['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $row['calificacion'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $row['fechaCalificacion'], ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endwhile;
                                else: ?>
                                    <tr><td colspan="4" class="text-center text-muted">No hay notas cargadas para el filtro seleccionado.</td></tr>
                                <?php endif;
                                $stmtNotas->close(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. ASISTENCIAS -->
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingAsistencias">
                <button class="accordion-button <?= $abrirAsistencias ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAsistencias" aria-expanded="<?= $abrirAsistencias ? 'true' : 'false' ?>" aria-controls="collapseAsistencias">
                    Asistencias
                </button>
            </h2>
            <div id="collapseAsistencias" class="accordion-collapse collapse <?= $abrirAsistencias ? 'show' : '' ?>" aria-labelledby="headingAsistencias" data-bs-parent="#accordionAlumno">
                <div class="accordion-body">
                    <?php
                    $stmtCal = $conexion->prepare(
                        'SELECT DAY(fechaAsistencia) AS dia, idCurso, tipoAsistencia
                         FROM asistencias
                         WHERE MONTH(fechaAsistencia) = ? AND YEAR(fechaAsistencia) = ? AND dni = ?'
                    );
                    $stmtCal->bind_param('iii', $mes, $ano, $idAlumno);
                    $stmtCal->execute();
                    $resCal = $stmtCal->get_result();

                    $eventos = [];
                    while ($row = $resCal->fetch_assoc()) {
                        $eventos[(int) $row['dia']] = [
                            'idCurso'        => $row['idCurso'],
                            'tipoAsistencia' => (int) $row['tipoAsistencia'],
                        ];
                    }
                    $stmtCal->close();

                    $primerTimestamp = strtotime(sprintf('%04d-%02d-01', $ano, $mes));
                    $diasMes         = (int) date('t', $primerTimestamp);
                    $primerDia       = (int) date('N', $primerTimestamp);
                    ?>

                    <div class="alumno-calendar">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <a class="btn btn-outline-secondary btn-sm" href="index.php?vista=inicio&mes=<?= $mesAnterior ?>&ano=<?= $anoAnterior ?>">← Mes anterior</a>
                            <h5 class="mb-0"><?= htmlspecialchars($nombreMes . ' ' . $ano, ENT_QUOTES, 'UTF-8') ?></h5>
                            <a class="btn btn-outline-secondary btn-sm" href="index.php?vista=inicio&mes=<?= $mesSiguiente ?>&ano=<?= $anoSiguiente ?>">Mes siguiente →</a>
                        </div>

                        <table>
                            <thead>
                                <tr>
                                    <th>Lun</th><th>Mar</th><th>Mié</th><th>Jue</th><th>Vie</th><th>Sáb</th><th>Dom</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <?php
                                    for ($i = 1; $i < $primerDia; $i++) {
                                        echo '<td></td>';
                                    }
                                    for ($dia = 1; $dia <= $diasMes; $dia++) {
                                        $clase = '';
                                        if (isset($eventos[$dia])) {
                                            $tipoA = $eventos[$dia]['tipoAsistencia'];
                                            $clase = $tipoA === 1 ? 'asistencia' : ($tipoA === 2 ? 'falta' : 'tarde');
                                        }
                                        echo '<td class="' . $clase . '">' . $dia;
                                        if (isset($eventos[$dia])) {
                                            echo '<br><small>Curso ' . htmlspecialchars((string) $eventos[$dia]['idCurso'], ENT_QUOTES, 'UTF-8') . '</small>';
                                        }
                                        echo '</td>';

                                        if (($dia + $primerDia - 1) % 7 === 0 && $dia < $diasMes) {
                                            echo '</tr><tr>';
                                        }
                                    }
                                    $resto = ($diasMes + $primerDia - 1) % 7;
                                    if ($resto !== 0) {
                                        for ($i = $resto; $i < 7; $i++) {
                                            echo '<td></td>';
                                        }
                                    }
                                    ?>
                                </tr>
                            </tbody>
                        </table>

                        <div class="d-flex gap-3 justify-content-center mt-3 small">
                            <span class="badge text-bg-success">Presente</span>
                            <span class="badge text-bg-danger">Ausente</span>
                            <span class="badge text-bg-warning">Tarde / Media falta</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. PREVIAS -->
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingPrevias">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePrevias" aria-expanded="false" aria-controls="collapsePrevias">
                    Previas
                </button>
            </h2>
            <div id="collapsePrevias" class="accordion-collapse collapse" aria-labelledby="headingPrevias" data-bs-parent="#accordionAlumno">
                <div class="accordion-body">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">DNI</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">Año</th>
                                    <th scope="col">División</th>
                                    <th scope="col">Orientación</th>
                                    <th scope="col">Materia</th>
                                    <th scope="col">Nota</th>
                                    <th scope="col">Fecha de previa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmtPrevias = $conexion->prepare(
                                    'SELECT p.dni, p.nombre, c.anio, c.division, c.orientacion,
                                            m.nombre AS nombre_materia, pr.notaActualizada, pr.fechaPrevia
                                     FROM previas pr
                                     INNER JOIN personas p ON p.dni = pr.dni
                                     INNER JOIN materia m ON m.id = pr.idMateria
                                     LEFT JOIN curso c ON c.id = pr.idCurso
                                     WHERE pr.dni = ? AND (pr.notaActualizada IS NULL OR pr.notaActualizada <= 4)'
                                );
                                $stmtPrevias->bind_param('i', $idAlumno);
                                $stmtPrevias->execute();
                                $resPrevias = $stmtPrevias->get_result();

                                if ($resPrevias->num_rows > 0):
                                    while ($row = $resPrevias->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) $row['dni'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $row['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($row['anio'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($row['division'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($row['orientacion'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) $row['nombre_materia'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($row['notaActualizada'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($row['fechaPrevia'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endwhile;
                                else: ?>
                                    <tr><td colspan="8" class="text-center text-muted">No tenés materias previas pendientes.</td></tr>
                                <?php endif;
                                $stmtPrevias->close(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>