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

$filtroCurso = isset($_GET['curso']) ? (int) $_GET['curso'] : 0;
$busqueda    = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$idsPropios  = array_map(static fn (array $c): int => (int) $c['id'], $cursos);

$sql = '
    SELECT a.dni,
           p.nombre,
           p.apellido,
           c.id AS idCurso,
           c.anio,
           c.division,
           c.orientacion,
           c.turno,
           MAX(ic.numTelefono) AS telAlu,
           MAX(ic.numCelular) AS celAlu,
           MAX(ic.correo) AS correoAlu,
           MAX(id.calle) AS calle,
           MAX(id.altura) AS altura,
           MAX(id.municipio) AS municipio,
           GROUP_CONCAT(
               DISTINCT CONCAT(
                   pr.apellido, ", ", pr.nombre,
                   IF(icr.numCelular IS NOT NULL AND icr.numCelular != "", CONCAT(" · Cel: ", icr.numCelular),
                      IF(icr.numTelefono IS NOT NULL AND icr.numTelefono != "", CONCAT(" · Tel: ", icr.numTelefono), "")
                   ),
                   IF(icr.correo IS NOT NULL AND icr.correo != "", CONCAT(" · ", icr.correo), "")
               )
               SEPARATOR " | "
           ) AS responsablesContacto,
           (SELECT COUNT(*) FROM asistencias asis WHERE asis.dni = a.dni AND asis.tipoAsistencia = "F") AS faltas
    FROM alumno a
    INNER JOIN personas p ON p.dni = a.dni
    INNER JOIN curso c ON c.id = a.idCurso
    LEFT JOIN infocontacto ic ON ic.dni = a.dni
    LEFT JOIN infodomicilio id ON id.dni = a.dni
    LEFT JOIN responsable r ON r.dniAlumno = a.dni
    LEFT JOIN personas pr ON pr.dni = r.dniResponsable
    LEFT JOIN infocontacto icr ON icr.dni = r.dniResponsable
    WHERE (a.baja IS NULL OR a.baja = 0)
      AND (p.baja IS NULL OR p.baja = 0)
';

$tipos  = '';
$params = [];

if ($filtroCurso > 0) {
    $sql     .= ' AND a.idCurso = ?';
    $tipos   .= 'i';
    $params[] = $filtroCurso;
} elseif (!$cursosInfo['esRespaldo'] && !empty($idsPropios)) {
    $placeholders = implode(',', array_fill(0, count($idsPropios), '?'));
    $sql         .= " AND a.idCurso IN ({$placeholders})";
    $tipos       .= str_repeat('i', count($idsPropios));
    $params       = array_merge($params, $idsPropios);
}

if ($busqueda !== '') {
    $like     = '%' . $busqueda . '%';
    $sql     .= ' AND (CAST(a.dni AS CHAR) LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ? OR pr.nombre LIKE ? OR pr.apellido LIKE ?)';
    $tipos   .= 'sssss';
    array_push($params, $like, $like, $like, $like, $like);
}

$sql .= ' GROUP BY a.dni, c.id ORDER BY c.anio ASC, c.division ASC, p.apellido ASC, p.nombre ASC';

$alumnos = [];
$stmt    = $conexion->prepare($sql);
if ($stmt) {
    if ($tipos !== '') {
        $stmt->bind_param($tipos, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        $alumnos = $res->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
}
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Alumnos y Contactos</h2>
            <p class="text-muted small mb-0">Nómina de estudiantes con datos de contacto, domicilio y tutores responsables.</p>
        </div>
        <a href="index.php?vista=inicio" class="btn btn-sm btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i>Volver
        </a>
    </div>

    <!-- Filtros -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="index.php" class="row g-2 align-items-center">
                <input type="hidden" name="vista" value="alumnos">

                <div class="col-md-5">
                    <select name="curso" class="form-select form-select-sm">
                        <option value="0" <?= $filtroCurso === 0 ? 'selected' : '' ?>>Todos mis cursos</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= ((int) $c['id'] === $filtroCurso) ? 'selected' : '' ?>>
                                <?= htmlspecialchars(precFormatearCurso($c), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-5">
                    <input
                        type="search"
                        name="q"
                        class="form-control form-control-sm"
                        placeholder="Buscar por DNI, alumno o responsable..."
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filtrar</button>
                    <?php if ($filtroCurso > 0 || $busqueda !== ''): ?>
                        <a href="index.php?vista=alumnos" class="btn btn-sm btn-outline-secondary" title="Limpiar">
                            <i class="bx bx-x"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla -->
    <div class="table-responsive card border-0 shadow-sm">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Alumno</th>
                    <th>Curso</th>
                    <th>Contacto del alumno</th>
                    <th>Padre / Tutor responsable</th>
                    <th class="text-center">Faltas</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($alumnos)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No se encontraron alumnos con los filtros aplicados.</td></tr>
                <?php else:
                    foreach ($alumnos as $al):
                        $dniA     = (int) $al['dni'];
                        $telShow  = $al['celAlu'] ?: ($al['telAlu'] ?: '');
                        $domParts = array_filter([
                            trim((string) ($al['calle'] ?? '') . ' ' . (string) ($al['altura'] ?? '')),
                            (string) ($al['municipio'] ?? ''),
                        ]);
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($al['apellido'] . ', ' . $al['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="small text-muted">DNI <?= $dniA ?></div>
                                <?php if (!empty($domParts)): ?>
                                    <div class="small text-muted"><i class="bx bx-map me-1"></i><?= htmlspecialchars(implode(', ', $domParts), ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge text-bg-light text-dark border">
                                    <?= htmlspecialchars($al['anio'] . '° ' . $al['division'] . '° ' . ($al['orientacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="small">
                                <div><?= !empty($al['correoAlu']) ? htmlspecialchars((string) $al['correoAlu'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">Sin correo</span>' ?></div>
                                <?php if ($telShow !== ''): ?>
                                    <div class="text-muted"><i class="bx bx-phone me-1"></i><?= htmlspecialchars((string) $telShow, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?= !empty($al['responsablesContacto'])
                                    ? htmlspecialchars((string) $al['responsablesContacto'], ENT_QUOTES, 'UTF-8')
                                    : '<span class="text-muted">Sin responsable vinculado</span>' ?>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= ((int) $al['faltas'] > 0) ? 'text-bg-danger' : 'text-bg-success' ?>">
                                    <?= (int) $al['faltas'] ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="index.php?vista=libro_matriz&curso=<?= (int) $al['idCurso'] ?>&alumno=<?= $dniA ?>" class="btn btn-sm btn-outline-primary" title="Ver Libro Matriz">
                                    <i class="bx bx-book-open me-1"></i>Libro Matriz
                                </a>
                            </td>
                        </tr>
                    <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>
</div>
