<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/srv/utilidades.php');
require_once(__DIR__ . '/administradores/funciones_administrador.php');

if (empty($_SESSION['EXTRA']['Logueado']) || empty($_SESSION['SESION']['USERNAME'])) {
    header('Location: ./login.php');
    exit();
}

$dniUsuario     = (int) $_SESSION['SESION']['USERNAME'];
$cargoActual    = (int) ($_SESSION['SESION']['CARGO_ACTUAL'] ?? 1);
$etiquetasRoles = adminEtiquetasRoles();
$rolActualTexto = $etiquetasRoles[(string) $cargoActual] ?? 'Usuario';
$esPersonalEsc  = in_array($cargoActual, [4, 5, 6, 7], true);

$alerta = null;

// Helper para verificar si existe fila por DNI en tabla auxiliar
$existeFilaDni = static function (mysqli $db, string $tabla, int $dni): bool {
    $st = $db->prepare("SELECT 1 FROM `{$tabla}` WHERE dni = ? LIMIT 1");
    if (!$st) {
        return false;
    }
    $st->bind_param('i', $dni);
    $st->execute();
    $ok = ($st->get_result()->num_rows > 0);
    $st->close();
    return $ok;
};

// Procesamiento de formularios POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'guardar_perfil') {
        $nombre            = trim((string) ($_POST['nombre'] ?? ''));
        $apellido          = trim((string) ($_POST['apellido'] ?? ''));
        $fechaNacRaw       = trim((string) ($_POST['fechaNacimiento'] ?? ''));
        $fechaNacimiento   = $fechaNacRaw !== '' ? $fechaNacRaw : null;
        $numTelefono       = trim((string) ($_POST['numTelefono'] ?? ''));
        $numCelular        = trim((string) ($_POST['numCelular'] ?? ''));
        $correo            = trim((string) ($_POST['correo'] ?? ''));
        $correoProfesional = trim((string) ($_POST['correoProfesional'] ?? ''));
        $calle             = trim((string) ($_POST['calle'] ?? ''));
        $altura            = trim((string) ($_POST['altura'] ?? ''));
        $piso              = trim((string) ($_POST['piso'] ?? ''));
        $municipio         = trim((string) ($_POST['municipio'] ?? ''));

        $errores = [];
        if ($nombre === '' || mb_strlen($nombre) > 30) {
            $errores[] = 'El nombre es obligatorio (máx. 30 caracteres).';
        }
        if ($apellido === '' || mb_strlen($apellido) > 30) {
            $errores[] = 'El apellido es obligatorio (máx. 30 caracteres).';
        }
        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo personal no tiene un formato válido.';
        }
        if ($correoProfesional !== '' && !filter_var($correoProfesional, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo profesional (ABC) no tiene un formato válido.';
        }

        // Procesar subida de foto de perfil si se seleccionó archivo
        $msgFoto = '';
        if (isset($_FILES['fotoPerfil']) && is_array($_FILES['fotoPerfil']) && ($_FILES['fotoPerfil']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $errCode = (int) $_FILES['fotoPerfil']['error'];
            if ($errCode !== UPLOAD_ERR_OK) {
                $errores[] = 'No se pudo subir la imagen seleccionada.';
            } elseif ((int) ($_FILES['fotoPerfil']['size'] ?? 0) > 5 * 1024 * 1024) {
                $errores[] = 'La foto de perfil no puede superar los 5 MB.';
            } else {
                $tmpName = (string) $_FILES['fotoPerfil']['tmp_name'];

                // Detectar MIME real con finfo (soporta AVIF/BMP/WEBP/PNG/JPG/GIF) y respaldo con getimagesize
                $mime = '';
                if (function_exists('finfo_open')) {
                    $finfo = @finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo !== false) {
                        $mime = (string) @finfo_file($finfo, $tmpName);
                        finfo_close($finfo);
                    }
                }
                if ($mime === '' || $mime === 'application/octet-stream') {
                    $imgInfo = @getimagesize($tmpName);
                    if ($imgInfo !== false && isset($imgInfo['mime'])) {
                        $mime = (string) $imgInfo['mime'];
                    }
                }

                $mapaMimeExt = [
                    'image/jpeg'      => 'jpg',
                    'image/pjpeg'     => 'jpg',
                    'image/png'       => 'png',
                    'image/webp'      => 'webp',
                    'image/gif'       => 'gif',
                    'image/avif'      => 'avif',
                    'image/bmp'       => 'bmp',
                    'image/x-ms-bmp'  => 'bmp',
                ];

                if (!isset($mapaMimeExt[$mime])) {
                    $errores[] = 'Formato de imagen no soportado. Usá JPG, JPEG, PNG, WEBP, GIF, AVIF o BMP.';
                } else {
                    $extFinal  = $mapaMimeExt[$mime];
                    $targetDir = __DIR__ . '/images/user_profiles/';
                    if (!is_dir($targetDir)) {
                        @mkdir($targetDir, 0775, true);
                    }

                    // Eliminar fotos previas del usuario con cualquier extensión para evitar duplicados
                    foreach (['webp', 'jpg', 'jpeg', 'png', 'gif', 'avif', 'bmp'] as $extVieja) {
                        $viejo = $targetDir . $dniUsuario . '_128px.' . $extVieja;
                        if (is_file($viejo)) {
                            @unlink($viejo);
                        }
                    }

                    // Intentar optimizar/recortar a WebP si GD está habilitado y soporta el formato
                    $guardadoConGd = false;
                    $srcImg        = null;
                    if (function_exists('imagewebp')) {
                        if (($mime === 'image/jpeg' || $mime === 'image/pjpeg') && function_exists('imagecreatefromjpeg')) {
                            $srcImg = @imagecreatefromjpeg($tmpName);
                        } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
                            $srcImg = @imagecreatefrompng($tmpName);
                        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
                            $srcImg = @imagecreatefromwebp($tmpName);
                        } elseif ($mime === 'image/gif' && function_exists('imagecreatefromgif')) {
                            $srcImg = @imagecreatefromgif($tmpName);
                        } elseif ($mime === 'image/avif' && function_exists('imagecreatefromavif')) {
                            $srcImg = @imagecreatefromavif($tmpName);
                        } elseif (($mime === 'image/bmp' || $mime === 'image/x-ms-bmp') && function_exists('imagecreatefrombmp')) {
                            $srcImg = @imagecreatefrombmp($tmpName);
                        }

                        if ($srcImg !== null && $srcImg !== false) {
                            $origW      = imagesx($srcImg);
                            $origH      = imagesy($srcImg);
                            $lado       = min($origW, $origH);
                            $srcX       = (int) floor(($origW - $lado) / 2);
                            $srcY       = (int) floor(($origH - $lado) / 2);
                            $dest       = imagecreatetruecolor(256, 256);
                            imagealphablending($dest, false);
                            imagesavealpha($dest, true);
                            imagecopyresampled($dest, $srcImg, 0, 0, $srcX, $srcY, 256, 256, $lado, $lado);
                            $targetWebp = $targetDir . $dniUsuario . '_128px.webp';
                            if (@imagewebp($dest, $targetWebp, 88)) {
                                $guardadoConGd = true;
                                $msgFoto       = ' Foto de perfil actualizada.';
                            }
                            imagedestroy($srcImg);
                            imagedestroy($dest);
                        }
                    }

                    // Si GD no está habilitado o no convirtió el formato, guardar directamente con su extensión real
                    if (!$guardadoConGd) {
                        $targetOriginal = $targetDir . $dniUsuario . '_128px.' . $extFinal;
                        if (move_uploaded_file($tmpName, $targetOriginal)) {
                            $msgFoto = ' Foto de perfil actualizada.';
                        } else {
                            $errores[] = 'No se pudo guardar la foto de perfil en el servidor.';
                        }
                    }
                }
            }
        }

        if (!empty($errores)) {
            $alerta = ['tipo' => 'danger', 'mensaje' => implode(' ', $errores)];
        } else {
            $telPar   = $numTelefono !== '' ? mb_substr($numTelefono, 0, 10) : null;
            $celPar   = $numCelular !== '' ? mb_substr($numCelular, 0, 10) : null;
            $corPar   = $correo !== '' ? mb_substr($correo, 0, 50) : null;
            $corPPar  = $correoProfesional !== '' ? mb_substr($correoProfesional, 0, 50) : null;
            $callePar = $calle !== '' ? mb_substr($calle, 0, 50) : null;
            $altPar   = $altura !== '' ? mb_substr($altura, 0, 50) : null;
            $pisoPar  = $piso !== '' ? mb_substr($piso, 0, 40) : null;
            $muniPar  = $municipio !== '' ? mb_substr($municipio, 0, 50) : null;

            $conexion->begin_transaction();
            try {
                $stmtP = $conexion->prepare('UPDATE personas SET nombre = ?, apellido = ?, fechaNacimiento = ? WHERE dni = ?');
                $stmtP->bind_param('sssi', $nombre, $apellido, $fechaNacimiento, $dniUsuario);
                $stmtP->execute();
                $stmtP->close();

                if ($existeFilaDni($conexion, 'infocontacto', $dniUsuario)) {
                    $stmtC = $conexion->prepare(
                        'UPDATE infocontacto SET numTelefono = ?, numCelular = ?, correo = ?, correoProfesional = ? WHERE dni = ?'
                    );
                    $stmtC->bind_param('ssssi', $telPar, $celPar, $corPar, $corPPar, $dniUsuario);
                } else {
                    $stmtC = $conexion->prepare(
                        'INSERT INTO infocontacto (dni, numTelefono, numCelular, correo, correoProfesional, baja, obsBaja)
                         VALUES (?, ?, ?, ?, ?, 0, NULL)'
                    );
                    $stmtC->bind_param('issss', $dniUsuario, $telPar, $celPar, $corPar, $corPPar);
                }
                $stmtC->execute();
                $stmtC->close();

                if ($existeFilaDni($conexion, 'infodomicilio', $dniUsuario)) {
                    $stmtD = $conexion->prepare(
                        'UPDATE infodomicilio SET calle = ?, altura = ?, piso = ?, municipio = ? WHERE dni = ?'
                    );
                    $stmtD->bind_param('ssssi', $callePar, $altPar, $pisoPar, $muniPar, $dniUsuario);
                } else {
                    $stmtD = $conexion->prepare(
                        'INSERT INTO infodomicilio (dni, calle, altura, piso, municipio, baja, obsBaja)
                         VALUES (?, ?, ?, ?, ?, 0, NULL)'
                    );
                    $stmtD->bind_param('issss', $dniUsuario, $callePar, $altPar, $pisoPar, $muniPar);
                }
                $stmtD->execute();
                $stmtD->close();

                $conexion->commit();

                // Refrescar sesión inmediatamente
                $_SESSION['ADICIONALES']['NOMBRE']   = $nombre;
                $_SESSION['ADICIONALES']['APELLIDO'] = $apellido;
                $_SESSION['ADICIONALES']['EDAD']     = $fechaNacimiento !== null ? calcularEdad($fechaNacimiento) : 'No configurada!';

                $alerta = ['tipo' => 'success', 'mensaje' => 'Tu perfil se actualizó correctamente.' . $msgFoto];
            } catch (Throwable $e) {
                $conexion->rollback();
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al guardar tu perfil: ' . $e->getMessage()];
            }
        }
    } elseif ($accion === 'cambiar_password') {
        $pwdActual = (string) ($_POST['pwd_actual'] ?? '');
        $pwdNueva  = (string) ($_POST['pwd_nueva'] ?? '');
        $pwdConf   = (string) ($_POST['pwd_confirmar'] ?? '');

        if ($pwdActual === '' || mb_strlen($pwdNueva) < 4 || $pwdNueva !== $pwdConf) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'Verificá tu contraseña actual y que la nueva (mín. 4 caracteres) coincida con la confirmación.'];
        } else {
            $stPwd = $conexion->prepare('SELECT password FROM personas WHERE dni = ? LIMIT 1');
            $stPwd->bind_param('i', $dniUsuario);
            $stPwd->execute();
            $filaPwd = $stPwd->get_result()->fetch_assoc();
            $stPwd->close();

            $hashGuardado = (string) ($filaPwd['password'] ?? '');
            $esValida     = password_verify($pwdActual, $hashGuardado) || hash_equals($hashGuardado, $pwdActual);

            if (!$esValida) {
                $alerta = ['tipo' => 'danger', 'mensaje' => 'La contraseña actual ingresada es incorrecta.'];
            } else {
                $nuevoHash = password_hash($pwdNueva, PASSWORD_DEFAULT);
                $stUpd     = $conexion->prepare('UPDATE personas SET password = ? WHERE dni = ?');
                $stUpd->bind_param('si', $nuevoHash, $dniUsuario);
                $stUpd->execute();
                $stUpd->close();
                $_SESSION['SESION']['PASSWORD'] = $nuevoHash;
                $alerta = ['tipo' => 'success', 'mensaje' => 'Tu contraseña se cambió correctamente.'];
            }
        }
    }
}

// Cargar datos actuales completos del usuario
$perfil = null;
$stPerf = $conexion->prepare(
    'SELECT p.dni, p.nombre, p.apellido, p.fechaNacimiento,
            COALESCE(MAX(pf.cargos), "1") AS cargos,
            MAX(ic.numTelefono) AS numTelefono,
            MAX(ic.numCelular) AS numCelular,
            MAX(ic.correo) AS correo,
            MAX(ic.correoProfesional) AS correoProfesional,
            MAX(id.calle) AS calle,
            MAX(id.altura) AS altura,
            MAX(id.piso) AS piso,
            MAX(id.municipio) AS municipio,
            MAX(CONCAT(c.anio, "° ", c.division, "° ", c.orientacion, " (", c.turno, ")")) AS cursoAlumno
     FROM personas p
     LEFT JOIN perfil pf ON pf.dni = p.dni
     LEFT JOIN infocontacto ic ON ic.dni = p.dni
     LEFT JOIN infodomicilio id ON id.dni = p.dni
     LEFT JOIN alumno a ON a.dni = p.dni
     LEFT JOIN curso c ON c.id = a.idCurso
     WHERE p.dni = ?
     GROUP BY p.dni
     LIMIT 1'
);
if ($stPerf) {
    $stPerf->bind_param('i', $dniUsuario);
    $stPerf->execute();
    $perfil = $stPerf->get_result()->fetch_assoc() ?: null;
    $stPerf->close();
}

$nombreVal   = (string) ($perfil['nombre'] ?? '');
$apellidoVal = (string) ($perfil['apellido'] ?? '');
$fechaNacVal = (string) ($perfil['fechaNacimiento'] ?? '');
$telVal      = (string) ($perfil['numTelefono'] ?? '');
$celVal      = (string) ($perfil['numCelular'] ?? '');
$correoVal   = (string) ($perfil['correo'] ?? '');
$correoAbc   = (string) ($perfil['correoProfesional'] ?? '');
$calleVal    = (string) ($perfil['calle'] ?? '');
$alturaVal   = (string) ($perfil['altura'] ?? '');
$pisoVal     = (string) ($perfil['piso'] ?? '');
$muniVal     = (string) ($perfil['municipio'] ?? '');
$cargosVal   = (string) ($perfil['cargos'] ?? (string) $cargoActual);
$cursoVal    = (string) ($perfil['cursoAlumno'] ?? '');

$edadTexto = $fechaNacVal !== '' ? calcularEdad($fechaNacVal) : '';

// Evaluar campos obligatorios/recomendados faltantes para resaltarlos en rojo
$camposEvaluados = [
    'fechaNacimiento' => ['label' => 'Fecha de nacimiento', 'falta' => ($fechaNacVal === '')],
    'numCelular'      => ['label' => 'Celular',             'falta' => ($celVal === '')],
    'correo'          => ['label' => 'Correo personal',     'falta' => ($correoVal === '')],
    'calle'           => ['label' => 'Calle',               'falta' => ($calleVal === '')],
    'altura'          => ['label' => 'Altura',              'falta' => ($alturaVal === '')],
    'municipio'       => ['label' => 'Localidad/Municipio', 'falta' => ($muniVal === '')],
];
if ($esPersonalEsc) {
    $camposEvaluados['correoProfesional'] = ['label' => 'Correo profesional (ABC)', 'falta' => ($correoAbc === '')];
}

$faltantes = [];
foreach ($camposEvaluados as $k => $infoC) {
    if ($infoC['falta']) {
        $faltantes[$k] = $infoC['label'];
    }
}
$totalEval       = count($camposEvaluados);
$completos       = $totalEval - count($faltantes);
$pctCompletitud  = $totalEval > 0 ? (int) round(($completos / $totalEval) * 100) : 100;

$fotoUrl = obtenerUrlFotoPerfil($dniUsuario);

$multicargo = !empty($_SESSION['EXTRA']['MULTICARGO']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIDE: Mi Perfil</title>
    <link rel="shortcut icon" href="./images/favicon.png" type="image/x-icon">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://kit.fontawesome.com/bf0ded4bf5.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="./css/styles.css">
    <style>
        .perfil-hero {
            background: linear-gradient(135deg, #1e293b 0%, #1d4ed8 60%, #0ea5e9 100%);
            border-radius: 16px;
        }
        .perfil-avatar-wrap {
            position: relative;
            width: 112px;
            height: 112px;
        }
        .perfil-avatar-img {
            width: 112px;
            height: 112px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(255, 255, 255, 0.85);
            background: #ffffff;
        }
        .perfil-avatar-btn {
            position: absolute;
            right: 0;
            bottom: 0;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .campo-faltante {
            border-color: #dc3545 !important;
            background-color: #fff5f5;
        }
    </style>
</head>
<body>
    <?php require('./sidebar.php'); ?>

    <main class="container">
        <div class="pb-4">
            <!-- Encabezado de perfil -->
            <div class="card border-0 shadow-sm text-white perfil-hero mb-4">
                <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="perfil-avatar-wrap">
                            <img
                                id="previewFotoPerfil"
                                src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                onerror="this.onerror=null; this.src='./images/user_profiles/default.jpg';"
                                alt="Foto de perfil"
                                class="perfil-avatar-img shadow"
                            >
                            <label for="inputFotoPerfil" class="btn btn-warning btn-sm perfil-avatar-btn shadow" title="Cambiar foto de perfil">
                                <i class="bx bx-camera fs-6"></i>
                            </label>
                        </div>
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="badge text-bg-light text-primary fw-semibold">
                                    <i class="bx bx-badge-check me-1"></i><?= htmlspecialchars($rolActualTexto, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if ($multicargo): ?>
                                    <a href="./srv/cambiar_cargo.php" class="badge text-bg-warning text-decoration-none">
                                        <i class="bx bx-transfer-alt me-1"></i>Cambiar cargo
                                    </a>
                                <?php endif; ?>
                            </div>
                            <h2 class="mb-0 text-start fw-bold"><?= htmlspecialchars(trim($nombreVal . ' ' . $apellidoVal), ENT_QUOTES, 'UTF-8') ?></h2>
                            <div class="small opacity-75">
                                DNI <?= $dniUsuario ?>
                                <?php if ($edadTexto !== ''): ?>
                                    · <?= htmlspecialchars($edadTexto, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                                <?php if ($cursoVal !== ''): ?>
                                    · <?= htmlspecialchars($cursoVal, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </div>
                            <div class="small opacity-75 mt-1">
                                Cargos asignados: <strong><?= htmlspecialchars(adminFormatearCargos($cargosVal), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="text-end" style="min-width: 210px;">
                        <div class="small mb-1 d-flex justify-content-between">
                            <span>Perfil completo</span>
                            <strong><?= $pctCompletitud ?>%</strong>
                        </div>
                        <div class="progress bg-white bg-opacity-25 mb-2" style="height: 8px;">
                            <div class="progress-bar <?= $pctCompletitud === 100 ? 'bg-success' : 'bg-warning' ?>" style="width: <?= $pctCompletitud ?>%;"></div>
                        </div>
                        <a href="index.php?vista=inicio" class="btn btn-light btn-sm fw-semibold">
                            <i class="bx bx-arrow-back me-1"></i>Volver al panel
                        </a>
                    </div>
                </div>
            </div>

            <?php if ($alerta !== null): ?>
                <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($alerta['mensaje'], ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($faltantes)): ?>
                <div class="alert alert-danger border-danger d-flex align-items-start gap-2 shadow-sm mb-4" role="alert">
                    <i class="bx bx-error-circle fs-4 mt-1"></i>
                    <div>
                        <strong>Tu perfil está incompleto:</strong> faltan completar <strong><?= count($faltantes) ?></strong> dato(s) marcados en rojo:
                        <span class="fw-semibold"><?= htmlspecialchars(implode(', ', array_values($faltantes)), ENT_QUOTES, 'UTF-8') ?></span>.
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Formulario principal de datos personales, contacto, domicilio y foto -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-3 fw-semibold">
                            <i class="bx bx-user-circle me-1 text-primary"></i>Mi información personal
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" action="perfil.php" enctype="multipart/form-data" class="row g-3">
                                <input type="hidden" name="accion" value="guardar_perfil">
                                <input type="file" name="fotoPerfil" id="inputFotoPerfil" accept="image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp,.jpg,.jpeg,.png,.webp,.gif,.avif,.bmp" class="d-none">

                                <div class="col-12">
                                    <div class="p-3 bg-light rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div class="small">
                                            <strong>Foto de perfil:</strong>
                                            <span id="nombreArchivoFoto" class="text-muted">Tocá el botón de cámara o "Elegir foto" (JPG, JPEG, PNG, WEBP, GIF, AVIF o BMP, máx. 5 MB).</span>
                                        </div>
                                        <label for="inputFotoPerfil" class="btn btn-sm btn-outline-primary mb-0">
                                            <i class="bx bx-upload me-1"></i>Elegir foto
                                        </label>
                                    </div>
                                </div>

                                <!-- Datos personales -->
                                <div class="col-12 mt-2">
                                    <h6 class="text-muted border-bottom pb-1 mb-0">Datos personales</h6>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">DNI</label>
                                    <input type="text" class="form-control bg-light" value="<?= $dniUsuario ?>" readonly>
                                </div>

                                <div class="col-md-4">
                                    <label for="prf_nombre" class="form-label small fw-semibold">Nombre *</label>
                                    <input type="text" id="prf_nombre" name="nombre" class="form-control" maxlength="30" value="<?= htmlspecialchars($nombreVal, ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>

                                <div class="col-md-4">
                                    <label for="prf_apellido" class="form-label small fw-semibold">Apellido *</label>
                                    <input type="text" id="prf_apellido" name="apellido" class="form-control" maxlength="30" value="<?= htmlspecialchars($apellidoVal, ENT_QUOTES, 'UTF-8') ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label for="prf_fechaNac" class="form-label small fw-semibold d-flex justify-content-between">
                                        <span>Fecha de nacimiento</span>
                                        <?php if (isset($faltantes['fechaNacimiento'])): ?>
                                            <span class="text-danger fw-bold">Falta completar</span>
                                        <?php endif; ?>
                                    </label>
                                    <input
                                        type="date"
                                        id="prf_fechaNac"
                                        name="fechaNacimiento"
                                        class="form-control <?= isset($faltantes['fechaNacimiento']) ? 'campo-faltante is-invalid' : '' ?>"
                                        value="<?= htmlspecialchars($fechaNacVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Edad calculada</label>
                                    <input
                                        type="text"
                                        class="form-control bg-light <?= $edadTexto === '' ? 'text-danger fw-semibold' : '' ?>"
                                        value="<?= $edadTexto !== '' ? htmlspecialchars($edadTexto, ENT_QUOTES, 'UTF-8') : 'Sin fecha de nacimiento' ?>"
                                        readonly
                                    >
                                </div>

                                <!-- Contacto -->
                                <div class="col-12 mt-3">
                                    <h6 class="text-muted border-bottom pb-1 mb-0">Información de contacto</h6>
                                </div>

                                <div class="col-md-6">
                                    <label for="prf_cel" class="form-label small fw-semibold d-flex justify-content-between">
                                        <span>Celular</span>
                                        <?php if (isset($faltantes['numCelular'])): ?>
                                            <span class="text-danger fw-bold">Falta completar</span>
                                        <?php endif; ?>
                                    </label>
                                    <input
                                        type="text"
                                        id="prf_cel"
                                        name="numCelular"
                                        class="form-control <?= isset($faltantes['numCelular']) ? 'campo-faltante is-invalid' : '' ?>"
                                        maxlength="10"
                                        placeholder="Ej. 1130058710"
                                        value="<?= htmlspecialchars($celVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label for="prf_tel" class="form-label small fw-semibold">Teléfono fijo (opcional)</label>
                                    <input
                                        type="text"
                                        id="prf_tel"
                                        name="numTelefono"
                                        class="form-control"
                                        maxlength="10"
                                        placeholder="Ej. 44510000"
                                        value="<?= htmlspecialchars($telVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label for="prf_correo" class="form-label small fw-semibold d-flex justify-content-between">
                                        <span>Correo personal</span>
                                        <?php if (isset($faltantes['correo'])): ?>
                                            <span class="text-danger fw-bold">Falta completar</span>
                                        <?php endif; ?>
                                    </label>
                                    <input
                                        type="email"
                                        id="prf_correo"
                                        name="correo"
                                        class="form-control <?= isset($faltantes['correo']) ? 'campo-faltante is-invalid' : '' ?>"
                                        maxlength="50"
                                        placeholder="correo@ejemplo.com"
                                        value="<?= htmlspecialchars($correoVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label for="prf_correoProf" class="form-label small fw-semibold d-flex justify-content-between">
                                        <span>Correo profesional (ABC)<?= $esPersonalEsc ? '' : ' (opcional)' ?></span>
                                        <?php if (isset($faltantes['correoProfesional'])): ?>
                                            <span class="text-danger fw-bold">Falta completar</span>
                                        <?php endif; ?>
                                    </label>
                                    <input
                                        type="email"
                                        id="prf_correoProf"
                                        name="correoProfesional"
                                        class="form-control <?= isset($faltantes['correoProfesional']) ? 'campo-faltante is-invalid' : '' ?>"
                                        maxlength="50"
                                        placeholder="nombre@abc.gob.ar"
                                        value="<?= htmlspecialchars($correoAbc, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <!-- Domicilio -->
                                <div class="col-12 mt-3">
                                    <h6 class="text-muted border-bottom pb-1 mb-0">Domicilio</h6>
                                </div>

                                <div class="col-md-5">
                                    <label for="prf_calle" class="form-label small fw-semibold d-flex justify-content-between">
                                        <span>Calle</span>
                                        <?php if (isset($faltantes['calle'])): ?>
                                            <span class="text-danger fw-bold">Falta completar</span>
                                        <?php endif; ?>
                                    </label>
                                    <input
                                        type="text"
                                        id="prf_calle"
                                        name="calle"
                                        class="form-control <?= isset($faltantes['calle']) ? 'campo-faltante is-invalid' : '' ?>"
                                        maxlength="50"
                                        placeholder="Nombre de la calle"
                                        value="<?= htmlspecialchars($calleVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-md-3">
                                    <label for="prf_altura" class="form-label small fw-semibold d-flex justify-content-between">
                                        <span>Altura</span>
                                        <?php if (isset($faltantes['altura'])): ?>
                                            <span class="text-danger fw-bold">Falta</span>
                                        <?php endif; ?>
                                    </label>
                                    <input
                                        type="text"
                                        id="prf_altura"
                                        name="altura"
                                        class="form-control <?= isset($faltantes['altura']) ? 'campo-faltante is-invalid' : '' ?>"
                                        maxlength="50"
                                        placeholder="Ej. 1234"
                                        value="<?= htmlspecialchars($alturaVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-md-4">
                                    <label for="prf_piso" class="form-label small fw-semibold">Piso / Depto (opcional)</label>
                                    <input
                                        type="text"
                                        id="prf_piso"
                                        name="piso"
                                        class="form-control"
                                        maxlength="40"
                                        placeholder="Ej. 2° B"
                                        value="<?= htmlspecialchars($pisoVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-12">
                                    <label for="prf_muni" class="form-label small fw-semibold d-flex justify-content-between">
                                        <span>Localidad / Municipio</span>
                                        <?php if (isset($faltantes['municipio'])): ?>
                                            <span class="text-danger fw-bold">Falta completar</span>
                                        <?php endif; ?>
                                    </label>
                                    <input
                                        type="text"
                                        id="prf_muni"
                                        name="municipio"
                                        class="form-control <?= isset($faltantes['municipio']) ? 'campo-faltante is-invalid' : '' ?>"
                                        maxlength="50"
                                        placeholder="Ej. San Miguel"
                                        value="<?= htmlspecialchars($muniVal, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>

                                <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                                    <a href="index.php?vista=inicio" class="btn btn-outline-secondary btn-sm">Cancelar</a>
                                    <button type="submit" class="btn btn-primary btn-sm px-4">
                                        <i class="bx bx-save me-1"></i>Guardar cambios
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Columna lateral: Resumen de cuenta + Seguridad (cambio de contraseña) -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom py-3 fw-semibold">
                            <i class="bx bx-id-card me-1 text-primary"></i>Resumen de cuenta
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush small">
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted">Rol activo</span>
                                    <span class="badge text-bg-primary"><?= htmlspecialchars($rolActualTexto, ENT_QUOTES, 'UTF-8') ?></span>
                                </li>
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted">Todos mis cargos</span>
                                    <span class="fw-semibold text-end"><?= htmlspecialchars(adminFormatearCargos($cargosVal), ENT_QUOTES, 'UTF-8') ?></span>
                                </li>
                                <?php if ($cursoVal !== ''): ?>
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span class="text-muted">Curso actual</span>
                                        <span class="fw-semibold text-end"><?= htmlspecialchars($cursoVal, ENT_QUOTES, 'UTF-8') ?></span>
                                    </li>
                                <?php endif; ?>
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span class="text-muted">Estado del perfil</span>
                                    <?php if (empty($faltantes)): ?>
                                        <span class="badge text-bg-success">Completo</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-danger"><?= count($faltantes) ?> pendiente(s)</span>
                                    <?php endif; ?>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-3 fw-semibold">
                            <i class="bx bx-lock-alt me-1 text-warning"></i>Cambiar contraseña
                        </div>
                        <div class="card-body">
                            <form method="POST" action="perfil.php" class="row g-2">
                                <input type="hidden" name="accion" value="cambiar_password">
                                <div class="col-12">
                                    <label for="pwd_actual" class="form-label small mb-1">Contraseña actual</label>
                                    <input type="password" id="pwd_actual" name="pwd_actual" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-12">
                                    <label for="pwd_nueva" class="form-label small mb-1">Nueva contraseña (mín. 4 caracteres)</label>
                                    <input type="password" id="pwd_nueva" name="pwd_nueva" class="form-control form-control-sm" minlength="4" maxlength="64" required>
                                </div>
                                <div class="col-12">
                                    <label for="pwd_confirmar" class="form-label small mb-1">Confirmar nueva contraseña</label>
                                    <input type="password" id="pwd_confirmar" name="pwd_confirmar" class="form-control form-control-sm" minlength="4" maxlength="64" required>
                                </div>
                                <div class="col-12 d-grid mt-2">
                                    <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                                        <i class="bx bx-key me-1"></i>Actualizar contraseña
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require('./footer.php'); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="./js/scripts.js"></script>
    <script>
    (function () {
        const inputFoto = document.getElementById('inputFotoPerfil');
        const preview = document.getElementById('previewFotoPerfil');
        const nombreTxt = document.getElementById('nombreArchivoFoto');

        if (inputFoto) {
            inputFoto.addEventListener('change', () => {
                const file = inputFoto.files && inputFoto.files[0];
                if (!file) return;
                if (nombreTxt) {
                    nombreTxt.textContent = 'Seleccionado: ' + file.name + ' (guardá los cambios para aplicarla)';
                    nombreTxt.classList.remove('text-muted');
                    nombreTxt.classList.add('text-primary', 'fw-semibold');
                }
                if (preview) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        if (e.target && typeof e.target.result === 'string') {
                            preview.src = e.target.result;
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    })();
    </script>
</body>
</html>
