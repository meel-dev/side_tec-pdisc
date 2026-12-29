<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

if (!adminTieneAcceso([6, 7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para directivos y administradores.</div>';
    return;
}

$tabActiva = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'materias';
if (!in_array($tabActiva, ['materias', 'legajo', 'preceptores'], true)) {
    $tabActiva = 'materias';
}

$situacionesMapa = [
    1 => 'Titular',
    2 => 'Provisional',
    3 => 'Suplente',
];

$estadosTitulo = [
    1 => 'Completo / Habilitante',
    2 => 'En trámite',
    3 => 'En curso',
];

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    try {
        if ($accion === 'asignar_docente') {
            $tabActiva = 'materias';
            $dni       = (int) ($_POST['dni'] ?? 0);
            $idMateria = (int) ($_POST['idMateria'] ?? 0);
            $situacion = trim((string) ($_POST['situacionRevista'] ?? 'Titular'));
            $toma      = trim((string) ($_POST['tomaPosesion'] ?? ''));
            $puntaje   = (int) ($_POST['puntaje'] ?? 0);
            $estadoAct = ((int) ($_POST['estadoActividad'] ?? 1) === 1) ? 1 : 0;

            if ($dni <= 0 || $idMateria <= 0) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione un docente y una materia.'];
            } else {
                $tomaParam = $toma !== '' ? $toma : null;
                $sitParam  = mb_substr($situacion, 0, 40);

                $stmt = $conexion->prepare(
                    'INSERT INTO profesormateria (dni, idMateria, estadoActividad, puntaje, tomaPosesion, situacionRevista)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('iiiiss', $dni, $idMateria, $estadoAct, $puntaje, $tomaParam, $sitParam);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Materia asignada al docente correctamente.'];
            }
        } elseif ($accion === 'quitar_docente_materia') {
            $tabActiva = 'materias';
            $dni       = (int) ($_POST['dni'] ?? 0);
            $idMateria = (int) ($_POST['idMateria'] ?? 0);
            if ($dni > 0 && $idMateria > 0) {
                $stmt = $conexion->prepare('DELETE FROM profesormateria WHERE dni = ? AND idMateria = ? LIMIT 1');
                $stmt->bind_param('ii', $dni, $idMateria);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Asignación docente eliminada.'];
            }
        } elseif ($accion === 'guardar_legajo') {
            $tabActiva     = 'legajo';
            $dni           = (int) ($_POST['dni'] ?? 0);
            $fechaIngreso  = trim((string) ($_POST['fechaIngreso'] ?? ''));
            $tomaPosesion  = trim((string) ($_POST['tomaPosesion'] ?? ''));
            $situacionRev  = (int) ($_POST['situacionRevista'] ?? 1);
            $baja          = ((int) ($_POST['baja'] ?? 0) === 1) ? 1 : 0;
            $obsBaja       = trim((string) ($_POST['obsBaja'] ?? ''));

            if ($dni <= 0 || $tomaPosesion === '' || !isset($situacionesMapa[$situacionRev])) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione docente, situación de revista y fecha de toma de posesión.'];
            } else {
                $fechaIngParam = $fechaIngreso !== '' ? $fechaIngreso : null;
                $obsParam      = $obsBaja !== '' ? mb_substr($obsBaja, 0, 100) : null;

                $stmtChk = $conexion->prepare('SELECT 1 FROM profesores WHERE dni = ? LIMIT 1');
                $stmtChk->bind_param('i', $dni);
                $stmtChk->execute();
                $existe = $stmtChk->get_result()->num_rows > 0;
                $stmtChk->close();

                if ($existe) {
                    $stmt = $conexion->prepare(
                        'UPDATE profesores
                         SET fechaIngreso = ?, baja = ?, obsBaja = ?, situacionRevista = ?, tomaPosesion = ?
                         WHERE dni = ?'
                    );
                    $stmt->bind_param('sisisi', $fechaIngParam, $baja, $obsParam, $situacionRev, $tomaPosesion, $dni);
                } else {
                    $stmt = $conexion->prepare(
                        'INSERT INTO profesores (dni, fechaIngreso, baja, obsBaja, situacionRevista, tomaPosesion)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->bind_param('isisis', $dni, $fechaIngParam, $baja, $obsParam, $situacionRev, $tomaPosesion);
                }
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Legajo docente guardado correctamente.'];
            }
        } elseif ($accion === 'guardar_titulo') {
            $tabActiva   = 'legajo';
            $dni         = (int) ($_POST['dni'] ?? 0);
            $tipo        = trim((string) ($_POST['tipo'] ?? ''));
            $nombreTit   = trim((string) ($_POST['nombre'] ?? ''));
            $estadoTit   = (int) ($_POST['estado'] ?? 1);
            $fechaEgreso = trim((string) ($_POST['fechaEgreso'] ?? ''));

            if ($dni <= 0 || $tipo === '' || $nombreTit === '') {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Complete docente, código/tipo de título y nombre del título.'];
            } else {
                $tipoPar   = mb_substr($tipo, 0, 40);
                $nomPar    = mb_substr($nombreTit, 0, 40);
                $egresoPar = $fechaEgreso !== '' ? $fechaEgreso : null;

                $stmt = $conexion->prepare(
                    'INSERT INTO titulos (tipo, dni, nombre, estado, fechaEgreso) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('sisis', $tipoPar, $dni, $nomPar, $estadoTit, $egresoPar);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Título docente registrado correctamente.'];
            }
        } elseif ($accion === 'eliminar_titulo') {
            $tabActiva = 'legajo';
            $tipo      = trim((string) ($_POST['tipo'] ?? ''));
            if ($tipo !== '') {
                $stmt = $conexion->prepare('DELETE FROM titulos WHERE tipo = ? LIMIT 1');
                $stmt->bind_param('s', $tipo);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Título eliminado.'];
            }
        } elseif ($accion === 'asignar_preceptor') {
            $tabActiva = 'preceptores';
            $dniPre    = (int) ($_POST['dni'] ?? 0);
            $idCurso   = (int) ($_POST['idCurso'] ?? 0);

            if ($dniPre <= 0 || $idCurso <= 0) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Seleccione un preceptor y un curso.'];
            } else {
                $stmtChk = $conexion->prepare('SELECT 1 FROM preceptorcurso WHERE dni = ? AND idCurso = ? LIMIT 1');
                $stmtChk->bind_param('ii', $dniPre, $idCurso);
                $stmtChk->execute();
                $existe = $stmtChk->get_result()->num_rows > 0;
                $stmtChk->close();

                if ($existe) {
                    $alerta = ['tipo' => 'warning', 'mensaje' => 'Ese preceptor ya tiene asignado ese curso.'];
                } else {
                    $stmt = $conexion->prepare('INSERT INTO preceptorcurso (dni, idCurso) VALUES (?, ?)');
                    $stmt->bind_param('ii', $dniPre, $idCurso);
                    $stmt->execute();
                    $stmt->close();
                    $alerta = ['tipo' => 'success', 'mensaje' => 'Curso asignado al preceptor correctamente.'];
                }
            }
        } elseif ($accion === 'quitar_preceptor') {
            $tabActiva = 'preceptores';
            $dniPre    = (int) ($_POST['dni'] ?? 0);
            $idCurso   = (int) ($_POST['idCurso'] ?? 0);
            if ($dniPre > 0 && $idCurso > 0) {
                $stmt = $conexion->prepare('DELETE FROM preceptorcurso WHERE dni = ? AND idCurso = ? LIMIT 1');
                $stmt->bind_param('ii', $dniPre, $idCurso);
                $stmt->execute();
                $stmt->close();
                $alerta = ['tipo' => 'success', 'mensaje' => 'Asignación de preceptor eliminada.'];
            }
        }
    } catch (Throwable $e) {
        $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al procesar la solicitud: ' . $e->getMessage()];
    }
}

// Listas auxiliares
$docentes = $conexion->query(
    'SELECT DISTINCT p.dni, p.nombre, p.apellido
     FROM personas p
     INNER JOIN perfil pf ON pf.dni = p.dni
     WHERE CONCAT(";", pf.cargos, ";") LIKE "%;5;%" AND (p.baja IS NULL OR p.baja = 0)
     ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$preceptores = $conexion->query(
    'SELECT DISTINCT p.dni, p.nombre, p.apellido
     FROM personas p
     INNER JOIN perfil pf ON pf.dni = p.dni
     WHERE CONCAT(";", pf.cargos, ";") LIKE "%;4;%" AND (p.baja IS NULL OR p.baja = 0)
     ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$materias = $conexion->query('SELECT id, nombre FROM materia ORDER BY nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];
$cursos   = $conexion->query('SELECT id, anio, division, orientacion, turno FROM curso ORDER BY anio ASC, division ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];

// Datos de las 3 pestañas
$planta = $conexion->query(
    'SELECT pm.dni, pm.idMateria, pm.estadoActividad, pm.puntaje, pm.tomaPosesion, pm.situacionRevista,
            p.nombre, p.apellido, m.nombre AS nombreMateria
     FROM profesormateria pm
     INNER JOIN personas p ON p.dni = pm.dni
     INNER JOIN materia m ON m.id = pm.idMateria
     ORDER BY p.apellido ASC, p.nombre ASC, m.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$legajos = $conexion->query(
    'SELECT pr.dni, pr.fechaIngreso, pr.baja, pr.obsBaja, pr.situacionRevista, pr.tomaPosesion,
            p.nombre, p.apellido
     FROM profesores pr
     INNER JOIN personas p ON p.dni = pr.dni
     ORDER BY p.apellido ASC, p.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$titulos = $conexion->query(
    'SELECT t.tipo, t.dni, t.nombre, t.estado, t.fechaEgreso,
            p.apellido, p.nombre AS nomDocente
     FROM titulos t
     LEFT JOIN personas p ON p.dni = t.dni
     ORDER BY p.apellido ASC, t.nombre ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];

$preceptorCursos = $conexion->query(
    'SELECT pc.dni, pc.idCurso,
            p.apellido, p.nombre,
            c.anio, c.division, c.orientacion, c.turno,
            (SELECT COUNT(*) FROM alumno a WHERE a.idCurso = c.id AND (a.baja IS NULL OR a.baja = 0)) AS cantAlumnos
     FROM preceptorcurso pc
     INNER JOIN personas p ON p.dni = pc.dni
     INNER JOIN curso c ON c.id = pc.idCurso
     ORDER BY c.anio ASC, c.division ASC, p.apellido ASC'
)?->fetch_all(MYSQLI_ASSOC) ?? [];
?>

<div class="pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Planta Docente y Preceptores</h2>
            <p class="text-muted small mb-0">Asignación de materias, legajo docente, títulos habilitantes y cursos a cargo de preceptores.</p>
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

    <!-- Pestañas de navegación -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'materias' ? 'active fw-semibold' : '' ?>" href="index.php?vista=planta_docente&tab=materias">
                <i class="bx bx-book-bookmark me-1"></i>Materias de Profesores <span class="badge text-bg-secondary ms-1"><?= count($planta) ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'legajo' ? 'active fw-semibold' : '' ?>" href="index.php?vista=planta_docente&tab=legajo">
                <i class="bx bx-id-card me-1"></i>Legajo y Títulos <span class="badge text-bg-secondary ms-1"><?= count($legajos) + count($titulos) ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === 'preceptores' ? 'active fw-semibold' : '' ?>" href="index.php?vista=planta_docente&tab=preceptores">
                <i class="bx bx-user-voice me-1"></i>Preceptores por Curso <span class="badge text-bg-secondary ms-1"><?= count($preceptorCursos) ?></span>
            </a>
        </li>
    </ul>

    <?php if ($tabActiva === 'materias'): ?>
        <!-- TAB 1: profesormateria -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-dark text-white fw-semibold py-2">
                <i class="bx bx-plus-circle me-1"></i>Asignar materia a profesor (<code>profesormateria</code>)
            </div>
            <div class="card-body">
                <form method="POST" action="index.php?vista=planta_docente&tab=materias" class="row g-2 align-items-end">
                    <input type="hidden" name="accion" value="asignar_docente">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Profesor *</label>
                        <select name="dni" class="form-select form-select-sm" required>
                            <option value="">Seleccionar docente...</option>
                            <?php foreach ($docentes as $d): ?>
                                <option value="<?= (int) $d['dni'] ?>"><?= htmlspecialchars($d['apellido'] . ', ' . $d['nombre'] . ' (' . $d['dni'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Materia *</label>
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
                    <div class="col-md-1">
                        <label class="form-label small mb-1">Puntaje</label>
                        <input type="number" name="puntaje" class="form-control form-control-sm" min="0" value="0">
                    </div>
                    <div class="col-md-1 d-grid">
                        <button type="submit" class="btn btn-sm btn-primary">Asignar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive card border-0 shadow-sm">
            <table class="table table-striped table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Docente</th>
                        <th>DNI</th>
                        <th>Materia</th>
                        <th>Sit. Revista</th>
                        <th>Toma posesión</th>
                        <th class="text-center">Puntaje</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($planta)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">Sin asignaciones cargadas en <code>profesormateria</code>.</td></tr>
                    <?php else:
                        foreach ($planta as $p): ?>
                            <tr>
                                <td class="fw-medium"><?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small text-muted"><?= (int) $p['dni'] ?></td>
                                <td><?= htmlspecialchars((string) $p['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge text-bg-light text-dark border"><?= htmlspecialchars((string) ($p['situacionRevista'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="small"><?= htmlspecialchars((string) ($p['tomaPosesion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center small"><?= (int) ($p['puntaje'] ?? 0) ?></td>
                                <td class="text-end">
                                    <form method="POST" action="index.php?vista=planta_docente&tab=materias" class="d-inline" onsubmit="return confirm('¿Quitar esta asignación docente?');">
                                        <input type="hidden" name="accion" value="quitar_docente_materia">
                                        <input type="hidden" name="dni" value="<?= (int) $p['dni'] ?>">
                                        <input type="hidden" name="idMateria" value="<?= (int) $p['idMateria'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bx bx-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tabActiva === 'legajo'): ?>
        <!-- TAB 2: profesores + titulos -->
        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-dark text-white fw-semibold py-2">
                        <i class="bx bx-id-card me-1"></i>Legajo docente (<code>profesores</code>)
                    </div>
                    <div class="card-body">
                        <form method="POST" action="index.php?vista=planta_docente&tab=legajo" class="row g-2">
                            <input type="hidden" name="accion" value="guardar_legajo">
                            <div class="col-12">
                                <label class="form-label small mb-1">Profesor *</label>
                                <select name="dni" class="form-select form-select-sm" required>
                                    <option value="">Seleccionar docente...</option>
                                    <?php foreach ($docentes as $d): ?>
                                        <option value="<?= (int) $d['dni'] ?>"><?= htmlspecialchars($d['apellido'] . ', ' . $d['nombre'] . ' (' . $d['dni'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Situación de revista *</label>
                                <select name="situacionRevista" class="form-select form-select-sm" required>
                                    <?php foreach ($situacionesMapa as $codS => $nomS): ?>
                                        <option value="<?= (int) $codS ?>"><?= htmlspecialchars($nomS, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Fecha de ingreso</label>
                                <input type="date" name="fechaIngreso" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-1">Toma de posesión *</label>
                                <input type="date" name="tomaPosesion" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 d-grid mt-2">
                                <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-save me-1"></i>Guardar / Actualizar legajo</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-primary text-white fw-semibold py-2">
                        <i class="bx bx-award me-1"></i>Cargar título docente (<code>titulos</code>)
                    </div>
                    <div class="card-body">
                        <form method="POST" action="index.php?vista=planta_docente&tab=legajo" class="row g-2">
                            <input type="hidden" name="accion" value="guardar_titulo">
                            <div class="col-12">
                                <label class="form-label small mb-1">Profesor *</label>
                                <select name="dni" class="form-select form-select-sm" required>
                                    <option value="">Seleccionar docente...</option>
                                    <?php foreach ($docentes as $d): ?>
                                        <option value="<?= (int) $d['dni'] ?>"><?= htmlspecialchars($d['apellido'] . ', ' . $d['nombre'] . ' (' . $d['dni'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small mb-1">Tipo / Código de título *</label>
                                <input type="text" name="tipo" class="form-control form-control-sm" maxlength="40" placeholder="Ej. Prof. Informática" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small mb-1">Nombre / Institución *</label>
                                <input type="text" name="nombre" class="form-control form-control-sm" maxlength="40" placeholder="Ej. ISFD N°34" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Estado</label>
                                <select name="estado" class="form-select form-select-sm">
                                    <?php foreach ($estadosTitulo as $codE => $nomE): ?>
                                        <option value="<?= (int) $codE ?>"><?= htmlspecialchars($nomE, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Fecha de egreso</label>
                                <input type="date" name="fechaEgreso" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 d-grid mt-2">
                                <button type="submit" class="btn btn-sm btn-primary"><i class="bx bx-save me-1"></i>Registrar título</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom fw-semibold py-2">Legajos cargados (<?= count($legajos) ?>)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Docente</th>
                                    <th>Sit. Revista</th>
                                    <th>Ingreso</th>
                                    <th>Toma posesión</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($legajos)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Sin legajos cargados en <code>profesores</code>.</td></tr>
                                <?php else:
                                    foreach ($legajos as $l): ?>
                                        <tr>
                                            <td class="fw-medium"><?= htmlspecialchars($l['apellido'] . ', ' . $l['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="badge text-bg-info"><?= htmlspecialchars($situacionesMapa[(int) $l['situacionRevista']] ?? (string) $l['situacionRevista'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td class="small"><?= htmlspecialchars((string) ($l['fechaIngreso'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="small"><?= htmlspecialchars((string) ($l['tomaPosesion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom fw-semibold py-2">Títulos registrados (<?= count($titulos) ?>)</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Docente</th>
                                    <th>Título</th>
                                    <th>Estado</th>
                                    <th class="text-end">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($titulos)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">Sin títulos cargados en <code>titulos</code>.</td></tr>
                                <?php else:
                                    foreach ($titulos as $t): ?>
                                        <tr>
                                            <td class="small"><?= htmlspecialchars(trim((string) ($t['apellido'] ?? '') . ', ' . (string) ($t['nomDocente'] ?? ''), ', ') ?: ('DNI ' . (int) $t['dni']), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="small">
                                                <div class="fw-semibold"><?= htmlspecialchars((string) $t['tipo'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-muted"><?= htmlspecialchars((string) ($t['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td class="small"><?= htmlspecialchars($estadosTitulo[(int) ($t['estado'] ?? 1)] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="text-end">
                                                <form method="POST" action="index.php?vista=planta_docente&tab=legajo" class="d-inline" onsubmit="return confirm('¿Eliminar este título?');">
                                                    <input type="hidden" name="accion" value="eliminar_titulo">
                                                    <input type="hidden" name="tipo" value="<?= htmlspecialchars((string) $t['tipo'], ENT_QUOTES, 'UTF-8') ?>">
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
        </div>

    <?php else: ?>
        <!-- TAB 3: preceptorcurso -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-dark text-white fw-semibold py-2">
                <i class="bx bx-user-voice me-1"></i>Asignar curso a preceptor (<code>preceptorcurso</code>)
            </div>
            <div class="card-body">
                <form method="POST" action="index.php?vista=planta_docente&tab=preceptores" class="row g-2 align-items-end">
                    <input type="hidden" name="accion" value="asignar_preceptor">
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Preceptor *</label>
                        <select name="dni" class="form-select form-select-sm" required>
                            <option value="">Seleccionar preceptor...</option>
                            <?php foreach ($preceptores as $pr): ?>
                                <option value="<?= (int) $pr['dni'] ?>"><?= htmlspecialchars($pr['apellido'] . ', ' . $pr['nombre'] . ' (' . $pr['dni'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Curso *</label>
                        <select name="idCurso" class="form-select form-select-sm" required>
                            <option value="">Seleccionar curso...</option>
                            <?php foreach ($cursos as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['anio'] . '° ' . $c['division'] . '° ' . $c['orientacion'] . ' (' . $c['turno'] . ')', ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-sm btn-primary">Asignar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive card border-0 shadow-sm">
            <table class="table table-striped table-hover mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Preceptor</th>
                        <th>DNI</th>
                        <th>Curso asignado</th>
                        <th>Turno</th>
                        <th class="text-center">Alumnos activos</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($preceptorCursos)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No hay cursos asignados a preceptores.</td></tr>
                    <?php else:
                        foreach ($preceptorCursos as $pc): ?>
                            <tr>
                                <td class="fw-medium"><?= htmlspecialchars($pc['apellido'] . ', ' . $pc['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small text-muted"><?= (int) $pc['dni'] ?></td>
                                <td><span class="badge text-bg-primary"><?= htmlspecialchars($pc['anio'] . '° ' . $pc['division'] . '° ' . $pc['orientacion'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="small text-muted"><?= htmlspecialchars((string) $pc['turno'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-center fw-semibold"><?= (int) $pc['cantAlumnos'] ?></td>
                                <td class="text-end">
                                    <form method="POST" action="index.php?vista=planta_docente&tab=preceptores" class="d-inline" onsubmit="return confirm('¿Quitar este curso del preceptor?');">
                                        <input type="hidden" name="accion" value="quitar_preceptor">
                                        <input type="hidden" name="dni" value="<?= (int) $pc['dni'] ?>">
                                        <input type="hidden" name="idCurso" value="<?= (int) $pc['idCurso'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bx bx-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
