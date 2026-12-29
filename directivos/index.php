<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

if (!adminTieneAcceso([6, 7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para directivos y administradores.</div>';
    return;
}

$esAdmin        = ((int) ($_SESSION['SESION']['CARGO_ACTUAL'] ?? 0) === 7);
$vistaBase      = $esAdmin ? 'personas' : 'inicio';
$etiquetasRoles = adminEtiquetasRoles();
$alerta         = null;
$abrirForm      = isset($_GET['nuevo']);
$dniEditar      = isset($_GET['editar']) ? (int) $_GET['editar'] : 0;
$postFallido    = null;

/**
 * Helper interno para actualizar o insertar un registro por DNI en tablas auxiliares
 * (compatible con triggers `crear_info_contacto` y `crear_info_domicilio`).
 */
$existeRegistroPorDni = static function (mysqli $db, string $tabla, int $dni): bool {
    $stmt = $db->prepare("SELECT 1 FROM `{$tabla}` WHERE dni = ? LIMIT 1");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $dni);
    $stmt->execute();
    $res    = $stmt->get_result();
    $existe = ($res && $res->num_rows > 0);
    $stmt->close();
    return $existe;
};

// Procesamiento de formularios POST (crear, editar, toggle_baja)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'crear' || $accion === 'editar') {
        $dni               = (int) ($_POST['dni'] ?? 0);
        $nombre            = trim((string) ($_POST['nombre'] ?? ''));
        $apellido          = trim((string) ($_POST['apellido'] ?? ''));
        $passwordPlano     = (string) ($_POST['password'] ?? '');
        $fechaNacRaw       = trim((string) ($_POST['fechaNacimiento'] ?? ''));
        $fechaNacimiento   = $fechaNacRaw !== '' ? $fechaNacRaw : null;
        $cargosInput       = isset($_POST['cargos']) && is_array($_POST['cargos']) ? $_POST['cargos'] : ['1'];
        $idCurso           = (int) ($_POST['idCurso'] ?? 0);
        $numTelefono       = trim((string) ($_POST['numTelefono'] ?? ''));
        $numCelular        = trim((string) ($_POST['numCelular'] ?? ''));
        $correo            = trim((string) ($_POST['correo'] ?? ''));
        $correoProfesional = trim((string) ($_POST['correoProfesional'] ?? ''));
        $calle             = trim((string) ($_POST['calle'] ?? ''));
        $altura            = trim((string) ($_POST['altura'] ?? ''));
        $piso              = trim((string) ($_POST['piso'] ?? ''));
        $municipio         = trim((string) ($_POST['municipio'] ?? ''));
        $baja              = ((int) ($_POST['baja'] ?? 0) === 1) ? 1 : 0;
        $obsBaja           = trim((string) ($_POST['obsBaja'] ?? ''));

        // Validaciones básicas
        $errores = [];
        if ($dni < 1000000 || $dni > 999999999) {
            $errores[] = 'El DNI debe ser un número válido (al menos 7 dígitos).';
        }
        if ($nombre === '' || mb_strlen($nombre) > 30) {
            $errores[] = 'El nombre es obligatorio (máx. 30 caracteres).';
        }
        if ($apellido === '' || mb_strlen($apellido) > 30) {
            $errores[] = 'El apellido es obligatorio (máx. 30 caracteres).';
        }
        if ($accion === 'crear' && mb_strlen($passwordPlano) < 4) {
            $errores[] = 'La contraseña es obligatoria y debe tener al menos 4 caracteres.';
        }
        if ($accion === 'editar' && $passwordPlano !== '' && mb_strlen($passwordPlano) < 4) {
            $errores[] = 'La nueva contraseña debe tener al menos 4 caracteres.';
        }
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo personal no tiene un formato válido.';
        }
        if ($correoProfesional !== '' && !filter_var($correoProfesional, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo profesional no tiene un formato válido.';
        }
        if ($baja === 1 && $obsBaja === '') {
            $errores[] = 'Si el estado es Baja, debe indicar una observación.';
        }

        if (!empty($errores)) {
            $alerta      = ['tipo' => 'danger', 'mensaje' => implode(' ', $errores)];
            $abrirForm   = true;
            $postFallido = [
                'dni'               => (string) ($_POST['dni'] ?? ''),
                'nombre'            => $nombre,
                'apellido'          => $apellido,
                'fechaNacimiento'   => $fechaNacRaw,
                'cargos'            => array_map('strval', $cargosInput),
                'idCurso'           => (string) ($idCurso > 0 ? $idCurso : ''),
                'numTelefono'       => $numTelefono,
                'numCelular'        => $numCelular,
                'correo'            => $correo,
                'correoProfesional' => $correoProfesional,
                'calle'             => $calle,
                'altura'            => $altura,
                'piso'              => $piso,
                'municipio'         => $municipio,
                'baja'              => $baja,
                'obsBaja'           => $obsBaja,
            ];
            if ($accion === 'editar') {
                $dniEditar = $dni;
            }
        } else {
            // Normalizar longitudes según esquema de BD
            $numTelefonoParam       = $numTelefono !== '' ? mb_substr($numTelefono, 0, 10) : null;
            $numCelularParam        = $numCelular !== '' ? mb_substr($numCelular, 0, 10) : null;
            $correoParam            = $correo !== '' ? mb_substr($correo, 0, 50) : null;
            $correoProfesionalParam = $correoProfesional !== '' ? mb_substr($correoProfesional, 0, 50) : null;
            $calleParam             = $calle !== '' ? mb_substr($calle, 0, 50) : null;
            $alturaParam            = $altura !== '' ? mb_substr($altura, 0, 50) : null;
            $pisoParam              = $piso !== '' ? mb_substr($piso, 0, 40) : null;
            $municipioParam         = $municipio !== '' ? mb_substr($municipio, 0, 50) : null;
            $obsBajaParam           = $obsBaja !== '' ? mb_substr($obsBaja, 0, 100) : null;

            $cargosStr = adminNormalizarCargos($cargosInput, $esAdmin);

            // Si un directivo edita a alguien que ya tenía rol 7, preservar el rol 7
            if ($accion === 'editar' && !$esAdmin) {
                $stmtChk = $conexion->prepare('SELECT cargos FROM perfil WHERE dni = ? LIMIT 1');
                if ($stmtChk) {
                    $stmtChk->bind_param('i', $dni);
                    $stmtChk->execute();
                    $filaCargo = $stmtChk->get_result()->fetch_assoc();
                    $stmtChk->close();
                    if ($filaCargo && in_array('7', array_map('trim', explode(';', (string) $filaCargo['cargos'])), true)) {
                        $cargosStr = adminNormalizarCargos(array_merge($cargosInput, ['7']), true);
                    }
                }
            }

            $esAlumno = in_array('3', explode(';', $cargosStr), true);

            $conexion->begin_transaction();
            try {
                if ($accion === 'crear') {
                    if ($existeRegistroPorDni($conexion, 'personas', $dni)) {
                        throw new RuntimeException("Ya existe una persona registrada con el DNI {$dni}.");
                    }

                    $passwordHash = password_hash($passwordPlano, PASSWORD_DEFAULT);
                    $stmtIns      = $conexion->prepare(
                        'INSERT INTO personas (dni, nombre, apellido, password, fechaNacimiento, baja, obsBaja)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmtIns->bind_param('issssis', $dni, $nombre, $apellido, $passwordHash, $fechaNacimiento, $baja, $obsBajaParam);
                    $stmtIns->execute();
                    $stmtIns->close();
                } else {
                    if (!$existeRegistroPorDni($conexion, 'personas', $dni)) {
                        throw new RuntimeException("No se encontró ninguna persona con el DNI {$dni}.");
                    }

                    if ($passwordPlano !== '') {
                        $passwordHash = password_hash($passwordPlano, PASSWORD_DEFAULT);
                        $stmtUpd      = $conexion->prepare(
                            'UPDATE personas
                             SET nombre = ?, apellido = ?, password = ?, fechaNacimiento = ?, baja = ?, obsBaja = ?
                             WHERE dni = ?'
                        );
                        $stmtUpd->bind_param('ssssisi', $nombre, $apellido, $passwordHash, $fechaNacimiento, $baja, $obsBajaParam, $dni);
                    } else {
                        $stmtUpd = $conexion->prepare(
                            'UPDATE personas
                             SET nombre = ?, apellido = ?, fechaNacimiento = ?, baja = ?, obsBaja = ?
                             WHERE dni = ?'
                        );
                        $stmtUpd->bind_param('sssisi', $nombre, $apellido, $fechaNacimiento, $baja, $obsBajaParam, $dni);
                    }
                    $stmtUpd->execute();
                    $stmtUpd->close();
                }

                // Actualizar perfil de forma limpia (evita duplicados en `perfil`)
                $stmtDelPerf = $conexion->prepare('DELETE FROM perfil WHERE dni = ?');
                $stmtDelPerf->bind_param('i', $dni);
                $stmtDelPerf->execute();
                $stmtDelPerf->close();

                $stmtInsPerf = $conexion->prepare('INSERT INTO perfil (dni, cargos) VALUES (?, ?)');
                $stmtInsPerf->bind_param('is', $dni, $cargosStr);
                $stmtInsPerf->execute();
                $stmtInsPerf->close();

                // Upsert en `infocontacto`
                if ($existeRegistroPorDni($conexion, 'infocontacto', $dni)) {
                    $stmtCont = $conexion->prepare(
                        'UPDATE infocontacto
                         SET numTelefono = ?, numCelular = ?, correo = ?, correoProfesional = ?, baja = ?, obsBaja = ?
                         WHERE dni = ?'
                    );
                    $stmtCont->bind_param('ssssisi', $numTelefonoParam, $numCelularParam, $correoParam, $correoProfesionalParam, $baja, $obsBajaParam, $dni);
                } else {
                    $stmtCont = $conexion->prepare(
                        'INSERT INTO infocontacto (dni, numTelefono, numCelular, correo, correoProfesional, baja, obsBaja)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmtCont->bind_param('issssis', $dni, $numTelefonoParam, $numCelularParam, $correoParam, $correoProfesionalParam, $baja, $obsBajaParam);
                }
                $stmtCont->execute();
                $stmtCont->close();

                // Upsert en `infodomicilio`
                if ($existeRegistroPorDni($conexion, 'infodomicilio', $dni)) {
                    $stmtDom = $conexion->prepare(
                        'UPDATE infodomicilio
                         SET calle = ?, altura = ?, piso = ?, municipio = ?, baja = ?, obsBaja = ?
                         WHERE dni = ?'
                    );
                    $stmtDom->bind_param('ssssisi', $calleParam, $alturaParam, $pisoParam, $municipioParam, $baja, $obsBajaParam, $dni);
                } else {
                    $stmtDom = $conexion->prepare(
                        'INSERT INTO infodomicilio (dni, calle, altura, piso, municipio, baja, obsBaja)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmtDom->bind_param('issssis', $dni, $calleParam, $alturaParam, $pisoParam, $municipioParam, $baja, $obsBajaParam);
                }
                $stmtDom->execute();
                $stmtDom->close();

                // Si tiene cargo Alumno (3) y se seleccionó curso, actualizar/insertar en `alumno`
                if ($esAlumno && $idCurso > 0) {
                    if ($existeRegistroPorDni($conexion, 'alumno', $dni)) {
                        $stmtAlu = $conexion->prepare(
                            'UPDATE alumno SET idCurso = ?, baja = ?, obsBaja = ? WHERE dni = ?'
                        );
                        $stmtAlu->bind_param('iisi', $idCurso, $baja, $obsBajaParam, $dni);
                    } else {
                        $stmtAlu = $conexion->prepare(
                            'INSERT INTO alumno (dni, idCurso, baja, obsBaja) VALUES (?, ?, ?, ?)'
                        );
                        $stmtAlu->bind_param('iiis', $dni, $idCurso, $baja, $obsBajaParam);
                    }
                    $stmtAlu->execute();
                    $stmtAlu->close();
                } elseif ($existeRegistroPorDni($conexion, 'alumno', $dni)) {
                    $stmtAluBaja = $conexion->prepare('UPDATE alumno SET baja = ?, obsBaja = ? WHERE dni = ?');
                    $stmtAluBaja->bind_param('isi', $baja, $obsBajaParam, $dni);
                    $stmtAluBaja->execute();
                    $stmtAluBaja->close();
                }

                $conexion->commit();
                $alerta = [
                    'tipo'    => 'success',
                    'mensaje' => $accion === 'crear'
                        ? "Persona (DNI {$dni}) registrada correctamente."
                        : "Datos de la persona (DNI {$dni}) actualizados correctamente.",
                ];
                $dniEditar = 0;
                $abrirForm = false;
            } catch (Throwable $e) {
                $conexion->rollback();
                $alerta      = ['tipo' => 'danger', 'mensaje' => 'Error al guardar: ' . $e->getMessage()];
                $abrirForm   = true;
                $postFallido = [
                    'dni'               => (string) ($_POST['dni'] ?? ''),
                    'nombre'            => $nombre,
                    'apellido'          => $apellido,
                    'fechaNacimiento'   => $fechaNacRaw,
                    'cargos'            => array_map('strval', $cargosInput),
                    'idCurso'           => (string) ($idCurso > 0 ? $idCurso : ''),
                    'numTelefono'       => $numTelefono,
                    'numCelular'        => $numCelular,
                    'correo'            => $correo,
                    'correoProfesional' => $correoProfesional,
                    'calle'             => $calle,
                    'altura'            => $altura,
                    'piso'              => $piso,
                    'municipio'         => $municipio,
                    'baja'              => $baja,
                    'obsBaja'           => $obsBaja,
                ];
                if ($accion === 'editar') {
                    $dniEditar = $dni;
                }
            }
        }
    } elseif ($accion === 'toggle_baja') {
        $dni      = (int) ($_POST['dni'] ?? 0);
        $nuevaBaj = ((int) ($_POST['nueva_baja'] ?? 0) === 1) ? 1 : 0;
        $obs      = trim((string) ($_POST['obsBaja'] ?? ''));
        $obsParam = $obs !== '' ? mb_substr($obs, 0, 100) : null;

        if ($dni > 0) {
            $conexion->begin_transaction();
            try {
                foreach (['personas', 'infocontacto', 'infodomicilio', 'alumno'] as $tablaBaja) {
                    $stmtB = $conexion->prepare("UPDATE `{$tablaBaja}` SET baja = ?, obsBaja = ? WHERE dni = ?");
                    if ($stmtB) {
                        $stmtB->bind_param('isi', $nuevaBaj, $obsParam, $dni);
                        $stmtB->execute();
                        $stmtB->close();
                    }
                }
                $conexion->commit();
                $alerta = [
                    'tipo'    => 'success',
                    'mensaje' => $nuevaBaj === 1
                        ? "La persona con DNI {$dni} fue dada de baja."
                        : "La persona con DNI {$dni} fue reactivada.",
                ];
            } catch (Throwable $e) {
                $conexion->rollback();
                $alerta = ['tipo' => 'danger', 'mensaje' => 'No se pudo cambiar el estado: ' . $e->getMessage()];
            }
        }
    }
}

// Cargar persona para edición si corresponde
$personaForm = [
    'dni'               => '',
    'nombre'            => '',
    'apellido'          => '',
    'fechaNacimiento'   => '',
    'cargos'            => ['1'],
    'idCurso'           => '',
    'numTelefono'       => '',
    'numCelular'        => '',
    'correo'            => '',
    'correoProfesional' => '',
    'calle'             => '',
    'altura'            => '',
    'piso'              => '',
    'municipio'         => '',
    'baja'              => 0,
    'obsBaja'           => '',
];
$modoEdicion = false;

if ($dniEditar > 0) {
    $stmtEd = $conexion->prepare(
        'SELECT p.dni, p.nombre, p.apellido, p.fechaNacimiento, p.baja, p.obsBaja,
                COALESCE(pf.cargos, "1") AS cargos,
                ic.numTelefono, ic.numCelular, ic.correo, ic.correoProfesional,
                id.calle, id.altura, id.piso, id.municipio,
                a.idCurso
         FROM personas p
         LEFT JOIN perfil pf ON pf.dni = p.dni
         LEFT JOIN infocontacto ic ON ic.dni = p.dni
         LEFT JOIN infodomicilio id ON id.dni = p.dni
         LEFT JOIN alumno a ON a.dni = p.dni
         WHERE p.dni = ?
         LIMIT 1'
    );
    if ($stmtEd) {
        $stmtEd->bind_param('i', $dniEditar);
        $stmtEd->execute();
        $datosEd = $stmtEd->get_result()->fetch_assoc();
        $stmtEd->close();

        if ($datosEd) {
            $modoEdicion = true;
            $abrirForm   = true;
            $personaForm = [
                'dni'               => (string) $datosEd['dni'],
                'nombre'            => (string) ($datosEd['nombre'] ?? ''),
                'apellido'          => (string) ($datosEd['apellido'] ?? ''),
                'fechaNacimiento'   => (string) ($datosEd['fechaNacimiento'] ?? ''),
                'cargos'            => array_filter(array_map('trim', explode(';', (string) $datosEd['cargos']))),
                'idCurso'           => (string) ($datosEd['idCurso'] ?? ''),
                'numTelefono'       => (string) ($datosEd['numTelefono'] ?? ''),
                'numCelular'        => (string) ($datosEd['numCelular'] ?? ''),
                'correo'            => (string) ($datosEd['correo'] ?? ''),
                'correoProfesional' => (string) ($datosEd['correoProfesional'] ?? ''),
                'calle'             => (string) ($datosEd['calle'] ?? ''),
                'altura'            => (string) ($datosEd['altura'] ?? ''),
                'piso'              => (string) ($datosEd['piso'] ?? ''),
                'municipio'         => (string) ($datosEd['municipio'] ?? ''),
                'baja'              => (int) ($datosEd['baja'] ?? 0),
                'obsBaja'           => (string) ($datosEd['obsBaja'] ?? ''),
            ];
        }
    }
}

if ($postFallido !== null) {
    $personaForm = $postFallido;
}

// Cargar cursos disponibles desde la BD
$resCursos = $conexion->query('SELECT id, anio, division, orientacion, turno FROM curso ORDER BY anio ASC, division ASC, id ASC');
$cursos    = $resCursos ? $resCursos->fetch_all(MYSQLI_ASSOC) : [];

// Filtros del listado
$filtroRol    = isset($_GET['rol']) ? trim((string) $_GET['rol']) : 'todos';
$filtroEstado = isset($_GET['estado']) ? trim((string) $_GET['estado']) : 'todos';
$busqueda     = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

$sqlListado = '
    SELECT p.dni,
           p.nombre,
           p.apellido,
           p.fechaNacimiento,
           p.baja,
           p.obsBaja,
           COALESCE(MAX(pf.cargos), "1") AS cargos,
           MAX(ic.numTelefono) AS numTelefono,
           MAX(ic.numCelular) AS numCelular,
           MAX(ic.correo) AS correo,
           MAX(ic.correoProfesional) AS correoProfesional,
           MAX(id.calle) AS calle,
           MAX(id.altura) AS altura,
           MAX(id.municipio) AS municipio,
           MAX(a.idCurso) AS idCurso,
           MAX(CONCAT(c.anio, "° ", c.division, "° ", c.orientacion)) AS cursoTexto
    FROM personas p
    LEFT JOIN perfil pf ON pf.dni = p.dni
    LEFT JOIN infocontacto ic ON ic.dni = p.dni
    LEFT JOIN infodomicilio id ON id.dni = p.dni
    LEFT JOIN alumno a ON a.dni = p.dni
    LEFT JOIN curso c ON c.id = a.idCurso
    WHERE 1 = 1
';

$tiposListado  = '';
$paramsListado = [];

if ($filtroRol !== 'todos' && isset($etiquetasRoles[$filtroRol])) {
    $sqlListado     .= ' AND CONCAT(";", COALESCE(pf.cargos, "1"), ";") LIKE ?';
    $tiposListado   .= 's';
    $paramsListado[] = '%;' . $filtroRol . ';%';
}

if ($filtroEstado === 'activos') {
    $sqlListado .= ' AND (p.baja IS NULL OR p.baja = 0)';
} elseif ($filtroEstado === 'baja') {
    $sqlListado .= ' AND p.baja = 1';
}

if ($busqueda !== '') {
    $like           = '%' . $busqueda . '%';
    $sqlListado    .= ' AND (CAST(p.dni AS CHAR) LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ? OR ic.correo LIKE ? OR ic.correoProfesional LIKE ?)';
    $tiposListado  .= 'sssss';
    array_push($paramsListado, $like, $like, $like, $like, $like);
}

$sqlListado .= ' GROUP BY p.dni ORDER BY p.apellido ASC, p.nombre ASC';

$personasListado = [];
$stmtListado     = $conexion->prepare($sqlListado);
if ($stmtListado) {
    if ($tiposListado !== '') {
        $stmtListado->bind_param($tiposListado, ...$paramsListado);
    }
    $stmtListado->execute();
    $resListado = $stmtListado->get_result();
    if ($resListado) {
        $personasListado = $resListado->fetch_all(MYSQLI_ASSOC);
    }
    $stmtListado->close();
}

$urlFiltros = 'index.php?vista=' . urlencode($vistaBase) . '&rol=' . urlencode($filtroRol) . '&estado=' . urlencode($filtroEstado) . '&q=' . urlencode($busqueda);
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0">Gestión de Personas</h2>
            <p class="text-muted small mb-0">Alta, modificación, asignación de cargos y baja lógica de usuarios del sistema.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($modoEdicion): ?>
                <a href="index.php?vista=<?= htmlspecialchars($vistaBase, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-x me-1"></i>Cancelar edición
                </a>
            <?php else: ?>
                <button
                    class="btn btn-sm btn-primary"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#collapseFormPersona"
                    aria-expanded="<?= $abrirForm ? 'true' : 'false' ?>"
                    aria-controls="collapseFormPersona"
                >
                    <i class="bx bx-user-plus me-1"></i>Nueva persona
                </button>
            <?php endif; ?>
            <?php if ($esAdmin): ?>
                <a href="index.php?vista=inicio" class="btn btn-sm btn-outline-secondary">
                    <i class="bx bx-arrow-back me-1"></i>Volver al panel
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($alerta !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alerta['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <!-- Formulario de Alta / Modificación -->
    <div class="collapse <?= $abrirForm ? 'show' : '' ?> mb-4" id="collapseFormPersona">
        <div class="card shadow-sm border-primary-subtle">
            <div class="card-header bg-light fw-semibold d-flex justify-content-between align-items-center">
                <span>
                    <i class="bx <?= $modoEdicion ? 'bx-edit' : 'bx-user-plus' ?> me-1"></i>
                    <?= $modoEdicion ? 'Modificar persona (DNI ' . htmlspecialchars($personaForm['dni'], ENT_QUOTES, 'UTF-8') . ')' : 'Registrar nueva persona' ?>
                </span>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= htmlspecialchars($urlFiltros, ENT_QUOTES, 'UTF-8') ?>" class="row g-3">
                    <input type="hidden" name="accion" value="<?= $modoEdicion ? 'editar' : 'crear' ?>">

                    <!-- Datos personales -->
                    <div class="col-12">
                        <h6 class="text-muted border-bottom pb-1 mb-0">Datos personales y acceso</h6>
                    </div>

                    <div class="col-md-3">
                        <label for="per_dni" class="form-label">DNI *</label>
                        <input
                            type="number"
                            id="per_dni"
                            name="dni"
                            class="form-control"
                            min="1000000"
                            max="999999999"
                            value="<?= htmlspecialchars($personaForm['dni'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= $modoEdicion ? 'readonly' : 'required' ?>
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="per_nombre" class="form-label">Nombre *</label>
                        <input
                            type="text"
                            id="per_nombre"
                            name="nombre"
                            class="form-control"
                            maxlength="30"
                            value="<?= htmlspecialchars($personaForm['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="per_apellido" class="form-label">Apellido *</label>
                        <input
                            type="text"
                            id="per_apellido"
                            name="apellido"
                            class="form-control"
                            maxlength="30"
                            value="<?= htmlspecialchars($personaForm['apellido'], ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="per_fechaNac" class="form-label">Fecha de nacimiento</label>
                        <input
                            type="date"
                            id="per_fechaNac"
                            name="fechaNacimiento"
                            class="form-control"
                            value="<?= htmlspecialchars($personaForm['fechaNacimiento'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="per_password" class="form-label">
                            Contraseña <?= $modoEdicion ? '(dejar vacío para mantener)' : '*' ?>
                        </label>
                        <input
                            type="password"
                            id="per_password"
                            name="password"
                            class="form-control"
                            minlength="4"
                            maxlength="64"
                            placeholder="<?= $modoEdicion ? 'Sin cambios' : 'Mínimo 4 caracteres' ?>"
                            <?= $modoEdicion ? '' : 'required' ?>
                        >
                    </div>

                    <!-- Cargos y curso -->
                    <div class="col-md-8">
                        <label class="form-label d-block">Cargos / Perfiles *</label>
                        <div class="d-flex flex-wrap gap-3 pt-1">
                            <?php foreach ($etiquetasRoles as $codRol => $nombreRol):
                                $codRolStr   = (string) $codRol;
                                $checked     = in_array($codRolStr, $personaForm['cargos'], true);
                                $soloAdminOk = ($codRolStr !== '7' || $esAdmin);
                                ?>
                                <div class="form-check">
                                    <input
                                        class="form-check-input js-cargo-check"
                                        type="checkbox"
                                        name="cargos[]"
                                        value="<?= htmlspecialchars($codRolStr, ENT_QUOTES, 'UTF-8') ?>"
                                        id="cargo_<?= htmlspecialchars($codRolStr, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $checked ? 'checked' : '' ?>
                                        <?= $soloAdminOk ? '' : 'disabled' ?>
                                    >
                                    <label class="form-check-label" for="cargo_<?= htmlspecialchars($codRolStr, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($nombreRol, ENT_QUOTES, 'UTF-8') ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-md-4" id="bloqueCursoAlumno">
                        <label for="per_curso" class="form-label">Curso (solo si es Alumno)</label>
                        <select id="per_curso" name="idCurso" class="form-select">
                            <option value="">Sin curso asignado</option>
                            <?php foreach ($cursos as $c):
                                $descCurso = $c['anio'] . '° ' . $c['division'] . '° ' . $c['orientacion'] . ' (' . $c['turno'] . ')';
                                ?>
                                <option value="<?= (int) $c['id'] ?>" <?= ((string) $c['id'] === (string) $personaForm['idCurso']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($descCurso, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Contacto -->
                    <div class="col-12 mt-3">
                        <h6 class="text-muted border-bottom pb-1 mb-0">Información de contacto</h6>
                    </div>

                    <div class="col-md-3">
                        <label for="per_tel" class="form-label">Teléfono fijo</label>
                        <input
                            type="text"
                            id="per_tel"
                            name="numTelefono"
                            class="form-control"
                            maxlength="10"
                            value="<?= htmlspecialchars($personaForm['numTelefono'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="per_cel" class="form-label">Celular</label>
                        <input
                            type="text"
                            id="per_cel"
                            name="numCelular"
                            class="form-control"
                            maxlength="10"
                            value="<?= htmlspecialchars($personaForm['numCelular'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="per_correo" class="form-label">Correo personal</label>
                        <input
                            type="email"
                            id="per_correo"
                            name="correo"
                            class="form-control"
                            maxlength="50"
                            value="<?= htmlspecialchars($personaForm['correo'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="per_correoProf" class="form-label">Correo profesional (ABC)</label>
                        <input
                            type="email"
                            id="per_correoProf"
                            name="correoProfesional"
                            class="form-control"
                            maxlength="50"
                            value="<?= htmlspecialchars($personaForm['correoProfesional'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <!-- Domicilio -->
                    <div class="col-12 mt-3">
                        <h6 class="text-muted border-bottom pb-1 mb-0">Domicilio</h6>
                    </div>

                    <div class="col-md-4">
                        <label for="per_calle" class="form-label">Calle</label>
                        <input
                            type="text"
                            id="per_calle"
                            name="calle"
                            class="form-control"
                            maxlength="50"
                            value="<?= htmlspecialchars($personaForm['calle'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-2">
                        <label for="per_altura" class="form-label">Altura</label>
                        <input
                            type="text"
                            id="per_altura"
                            name="altura"
                            class="form-control"
                            maxlength="50"
                            value="<?= htmlspecialchars($personaForm['altura'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-2">
                        <label for="per_piso" class="form-label">Piso / Depto</label>
                        <input
                            type="text"
                            id="per_piso"
                            name="piso"
                            class="form-control"
                            maxlength="40"
                            value="<?= htmlspecialchars($personaForm['piso'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="per_municipio" class="form-label">Localidad / Municipio</label>
                        <input
                            type="text"
                            id="per_municipio"
                            name="municipio"
                            class="form-control"
                            maxlength="50"
                            value="<?= htmlspecialchars($personaForm['municipio'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <!-- Estado -->
                    <div class="col-12 mt-3">
                        <h6 class="text-muted border-bottom pb-1 mb-0">Estado en el sistema</h6>
                    </div>

                    <div class="col-md-3">
                        <label for="per_baja" class="form-label">Estado</label>
                        <select id="per_baja" name="baja" class="form-select">
                            <option value="0" <?= $personaForm['baja'] === 0 ? 'selected' : '' ?>>Activo</option>
                            <option value="1" <?= $personaForm['baja'] === 1 ? 'selected' : '' ?>>Baja</option>
                        </select>
                    </div>

                    <div class="col-md-9">
                        <label for="per_obsBaja" class="form-label">Observaciones de baja</label>
                        <input
                            type="text"
                            id="per_obsBaja"
                            name="obsBaja"
                            class="form-control"
                            maxlength="100"
                            placeholder="Motivo de baja (obligatorio si el estado es Baja)"
                            value="<?= htmlspecialchars($personaForm['obsBaja'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                        <a href="index.php?vista=<?= htmlspecialchars($vistaBase, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm">Cancelar</a>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bx bx-save me-1"></i><?= $modoEdicion ? 'Guardar cambios' : 'Registrar persona' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Filtros y búsqueda -->
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="index.php" class="row g-2 align-items-center">
                <input type="hidden" name="vista" value="<?= htmlspecialchars($vistaBase, ENT_QUOTES, 'UTF-8') ?>">

                <div class="col-md-3">
                    <select name="rol" class="form-select form-select-sm" aria-label="Filtrar por cargo">
                        <option value="todos" <?= $filtroRol === 'todos' ? 'selected' : '' ?>>Todos los cargos</option>
                        <?php foreach ($etiquetasRoles as $cod => $nombreRol):
                            $codStr = (string) $cod;
                            ?>
                            <option value="<?= htmlspecialchars($codStr, ENT_QUOTES, 'UTF-8') ?>" <?= $filtroRol === $codStr ? 'selected' : '' ?>>
                                <?= htmlspecialchars($nombreRol, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <select name="estado" class="form-select form-select-sm" aria-label="Filtrar por estado">
                        <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos los estados</option>
                        <option value="activos" <?= $filtroEstado === 'activos' ? 'selected' : '' ?>>Activos</option>
                        <option value="baja" <?= $filtroEstado === 'baja' ? 'selected' : '' ?>>De baja</option>
                    </select>
                </div>

                <div class="col-md-5">
                    <input
                        type="search"
                        name="q"
                        class="form-control form-control-sm"
                        placeholder="Buscar por DNI, nombre, apellido o correo..."
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filtrar</button>
                    <?php if ($filtroRol !== 'todos' || $filtroEstado !== 'todos' || $busqueda !== ''): ?>
                        <a href="index.php?vista=<?= htmlspecialchars($vistaBase, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-secondary" title="Limpiar filtros">
                            <i class="bx bx-x"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de personas -->
    <div class="table-responsive card shadow-sm">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th scope="col">DNI</th>
                    <th scope="col">Apellido y Nombre</th>
                    <th scope="col">Cargos</th>
                    <th scope="col">Curso</th>
                    <th scope="col">Contacto</th>
                    <th scope="col">Domicilio</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($personasListado)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No se encontraron personas con los filtros aplicados.
                        </td>
                    </tr>
                <?php else:
                    foreach ($personasListado as $row):
                        $dniRow      = (int) $row['dni'];
                        $estaDeBaja  = !empty($row['baja']);
                        $correoShow  = $row['correoProfesional'] ?: ($row['correo'] ?: '');
                        $telShow     = $row['numCelular'] ?: ($row['numTelefono'] ?: '');
                        $domPartes   = array_filter([
                            trim((string) ($row['calle'] ?? '') . ' ' . (string) ($row['altura'] ?? '')),
                            (string) ($row['municipio'] ?? ''),
                        ]);
                        $domTexto = !empty($domPartes) ? implode(', ', $domPartes) : '—';
                        ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?= $dniRow ?></td>
                            <td>
                                <div><?= htmlspecialchars(trim((string) $row['apellido'] . ', ' . (string) $row['nombre'], ', '), ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($row['fechaNacimiento'])): ?>
                                    <div class="small text-muted">Nac.: <?= htmlspecialchars((string) $row['fechaNacimiento'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php foreach (explode(';', (string) $row['cargos']) as $codC):
                                    $codC = trim($codC);
                                    if ($codC === '') {
                                        continue;
                                    }
                                    $etq = $etiquetasRoles[$codC] ?? "Rol {$codC}";
                                    $cls = $codC === '1' ? 'text-bg-warning' : ($codC === '7' ? 'text-bg-dark' : 'text-bg-secondary');
                                    ?>
                                    <span class="badge <?= $cls ?> me-1"><?= htmlspecialchars($etq, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td class="small"><?= htmlspecialchars((string) ($row['cursoTexto'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small">
                                <div><?= $correoShow !== '' ? htmlspecialchars((string) $correoShow, ENT_QUOTES, 'UTF-8') : '<span class="text-muted">Sin correo</span>' ?></div>
                                <?php if ($telShow !== ''): ?>
                                    <div class="text-muted"><?= htmlspecialchars((string) $telShow, ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= htmlspecialchars($domTexto, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge <?= $estaDeBaja ? 'text-bg-danger' : 'text-bg-success' ?>">
                                    <?= $estaDeBaja ? 'Baja' : 'Activo' ?>
                                </span>
                                <?php if ($estaDeBaja && !empty($row['obsBaja'])): ?>
                                    <div class="small text-muted mt-1"><?= htmlspecialchars((string) $row['obsBaja'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a
                                    href="<?= htmlspecialchars($urlFiltros . '&editar=' . $dniRow, ENT_QUOTES, 'UTF-8') ?>"
                                    class="btn btn-sm btn-warning"
                                    title="Editar persona"
                                >
                                    <i class="fa-solid fa-user-pen"></i>
                                </a>

                                <form
                                    method="POST"
                                    action="<?= htmlspecialchars($urlFiltros, ENT_QUOTES, 'UTF-8') ?>"
                                    class="d-inline"
                                    onsubmit="return confirm('<?= $estaDeBaja ? '¿Reactivar' : '¿Dar de baja' ?> a la persona con DNI <?= $dniRow ?>?');"
                                >
                                    <input type="hidden" name="accion" value="toggle_baja">
                                    <input type="hidden" name="dni" value="<?= $dniRow ?>">
                                    <input type="hidden" name="nueva_baja" value="<?= $estaDeBaja ? '0' : '1' ?>">
                                    <input type="hidden" name="obsBaja" value="<?= $estaDeBaja ? '' : 'Baja administrativa' ?>">
                                    <button
                                        type="submit"
                                        class="btn btn-sm <?= $estaDeBaja ? 'btn-success' : 'btn-danger' ?>"
                                        title="<?= $estaDeBaja ? 'Reactivar persona' : 'Dar de baja' ?>"
                                    >
                                        <i class="fa-solid <?= $estaDeBaja ? 'fa-user-check' : 'fa-user-slash' ?>"></i>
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

<script>
(function () {
    const checkAlumno = document.getElementById('cargo_3');
    const bloqueCurso = document.getElementById('bloqueCursoAlumno');
    const selectCurso = document.getElementById('per_curso');

    function actualizarCurso() {
        if (!checkAlumno || !bloqueCurso || !selectCurso) return;
        const esAlumno = checkAlumno.checked;
        bloqueCurso.style.opacity = esAlumno ? '1' : '0.55';
        selectCurso.disabled = !esAlumno;
    }

    if (checkAlumno) {
        checkAlumno.addEventListener('change', actualizarCurso);
        actualizarCurso();
    }
})();
</script>
