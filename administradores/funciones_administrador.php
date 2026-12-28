<?php
declare(strict_types=1);

require_once(__DIR__ . '/../srv/utilidades.php');

/**
 * Mapa de códigos de cargo a etiquetas legibles.
 *
 * @return array<string, string> 
 */
function adminEtiquetasRoles(): array
{
    return [
        '1' => 'Invitado',
        '2' => 'Padre',
        '3' => 'Alumno',
        '4' => 'Preceptor',
        '5' => 'Profesor',
        '6' => 'Directivo',
        '7' => 'Administrador',
    ];
}

/**
 * Mapa de estados de una petición en `solicituddirectivo`.
 *
 * @return array<int, array{texto: string, badge: string}>
 */
function adminEstadosPeticion(): array
{
    return [
        0 => ['texto' => 'Pendiente', 'badge' => 'text-bg-warning'],
        1 => ['texto' => 'Aprobada',  'badge' => 'text-bg-success'],
        2 => ['texto' => 'Ejecutada', 'badge' => 'text-bg-info'],
        3 => ['texto' => 'Rechazada', 'badge' => 'text-bg-danger'],
    ];
}

/**
 * Mapa de tipos de solicitud.
 *
 * @return array<int, string>
 */
function adminTiposPeticion(): array
{
    return [
        1 => 'Cambio de notas',
        2 => 'Cambio de cargo / perfil',
        3 => 'Solicitud administrativa',
    ];
}

/**
 * Verifica si el usuario en sesión tiene alguno de los cargos permitidos.
 *
 * @param int[] $cargosPermitidos
 */
function adminTieneAcceso(array $cargosPermitidos = [7]): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['EXTRA']['Logueado'])) {
        return false;
    }

    $cargoActual = (int) ($_SESSION['SESION']['CARGO_ACTUAL'] ?? 0);
    return in_array($cargoActual, $cargosPermitidos, true);
}

/**
 * Convierte una cadena de cargos (ej. "7;5") en texto legible ("Administrador + Profesor").
 */
function adminFormatearCargos(?string $cargos): string
{
    $etiquetas = adminEtiquetasRoles();
    $nombres   = [];

    foreach (explode(';', (string) $cargos) as $cod) {
        $cod = trim($cod);
        if ($cod === '') {
            continue;
        }
        $nombres[] = $etiquetas[$cod] ?? "Rol {$cod}";
    }

    return empty($nombres) ? 'Sin rol' : implode(' + ', $nombres);
}

/**
 * Normaliza un array de códigos de cargos válidos en formato "7;5".
 *
 * @param array<int|string> $codigos
 */
function adminNormalizarCargos(array $codigos, bool $permitirAdmin = true): string
{
    $etiquetas = adminEtiquetasRoles();
    $validos   = [];

    foreach ($codigos as $cod) {
        $codStr = trim((string) $cod);
        if (!isset($etiquetas[$codStr])) {
            continue;
        }
        if (!$permitirAdmin && $codStr === '7') {
            continue;
        }
        $validos[$codStr] = $codStr;
    }

    if (empty($validos)) {
        return '1';
    }

    // Orden descendente para mantener convención existente (ej. "7;5")
    krsort($validos, SORT_NUMERIC);
    return implode(';', array_values($validos));
}

/**
 * Asegura la existencia de la tabla `solicituddirectivo` compatible con
 * `profesores/periodo/cierre_periodo.php` y `profesores/periodo/guardar_notas.php`.
 */
function adminAsegurarTablaSolicitudes(mysqli $db): bool
{
    $sql = "
        CREATE TABLE IF NOT EXISTS `solicituddirectivo` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `dni` INT(11) DEFAULT NULL,
            `idMateria` INT(11) DEFAULT NULL,
            `tipoSolicitud` INT(11) NOT NULL DEFAULT 1,
            `contenido` TEXT DEFAULT NULL,
            `estado` INT(11) NOT NULL DEFAULT 0 COMMENT '0=Pendiente, 1=Aprobada, 2=Ejecutada, 3=Rechazada',
            `fechaSolicitud` DATE DEFAULT NULL,
            `fechaResolucion` DATE DEFAULT NULL,
            `observacion` VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_solicitud_dni` (`dni`),
            KEY `idx_solicitud_materia` (`idMateria`),
            KEY `idx_solicitud_estado` (`estado`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci
    ";

    if (!$db->query($sql)) {
        return false;
    }

    // Si la tabla ya existía sin la columna `observacion`, agregarla de forma segura
    $resCol = $db->query("SHOW COLUMNS FROM `solicituddirectivo` LIKE 'observacion'");
    if ($resCol && $resCol->num_rows === 0) {
        $db->query("ALTER TABLE `solicituddirectivo` ADD COLUMN `observacion` VARCHAR(255) DEFAULT NULL");
    }

    return true;
}

/**
 * Cuenta registros de una tabla de la lista blanca permitida.
 */
function adminContarTabla(mysqli $db, string $tabla): int
{
    $permitidas = ['personas', 'alumno', 'curso', 'materia', 'notas', 'asistencias', 'solicituddirectivo'];
    if (!in_array($tabla, $permitidas, true)) {
        return 0;
    }

    $res = $db->query("SELECT COUNT(*) AS total FROM `{$tabla}`");
    return $res ? (int) ($res->fetch_assoc()['total'] ?? 0) : 0;
}

/**
 * Obtiene el resumen general de métricas para el panel de administración.
 *
 * @return array<string, mixed>
 */
function adminObtenerResumen(mysqli $db): array
{
    adminAsegurarTablaSolicitudes($db);

    $resCargos = $db->query(
        'SELECT cargos, COUNT(DISTINCT dni) AS cantidad
         FROM perfil
         WHERE dni IS NOT NULL
         GROUP BY cargos
         ORDER BY cantidad DESC'
    );
    $distribucion = $resCargos ? $resCargos->fetch_all(MYSQLI_ASSOC) : [];

    $resInvitados = $db->query(
        "SELECT COUNT(DISTINCT p.dni) AS total
         FROM personas p
         INNER JOIN perfil pf ON pf.dni = p.dni
         WHERE TRIM(pf.cargos) = '1' AND (p.baja IS NULL OR p.baja = 0)"
    );
    $invitadosPendientes = $resInvitados ? (int) ($resInvitados->fetch_assoc()['total'] ?? 0) : 0;

    $resPendientes = $db->query('SELECT COUNT(*) AS total FROM solicituddirectivo WHERE estado = 0');
    $peticionesPendientes = $resPendientes ? (int) ($resPendientes->fetch_assoc()['total'] ?? 0) : 0;

    $resUltimas = $db->query(
        'SELECT s.id, s.dni, s.tipoSolicitud, s.contenido, s.estado, s.fechaSolicitud,
                p.nombre, p.apellido, m.nombre AS nombreMateria
         FROM solicituddirectivo s
         LEFT JOIN personas p ON p.dni = s.dni
         LEFT JOIN materia m ON m.id = s.idMateria
         WHERE s.estado = 0
         ORDER BY s.fechaSolicitud DESC, s.id DESC
         LIMIT 5'
    );
    $ultimasPeticiones = $resUltimas ? $resUltimas->fetch_all(MYSQLI_ASSOC) : [];

    return [
        'personas'             => adminContarTabla($db, 'personas'),
        'alumnos'              => adminContarTabla($db, 'alumno'),
        'cursos'               => adminContarTabla($db, 'curso'),
        'materias'             => adminContarTabla($db, 'materia'),
        'notas'                => adminContarTabla($db, 'notas'),
        'asistencias'          => adminContarTabla($db, 'asistencias'),
        'invitadosPendientes'  => $invitadosPendientes,
        'peticionesPendientes' => $peticionesPendientes,
        'distribucion'         => $distribucion,
        'ultimasPeticiones'    => $ultimasPeticiones,
    ];
}

/**
 * Obtiene contadores de peticiones agrupados por estado.
 *
 * @return array<int, int>
 */
function adminContarPeticionesPorEstado(mysqli $db): array
{
    adminAsegurarTablaSolicitudes($db);

    $contadores = [0 => 0, 1 => 0, 2 => 0, 3 => 0];
    $res = $db->query('SELECT estado, COUNT(*) AS total FROM solicituddirectivo GROUP BY estado');
    if ($res) {
        while ($fila = $res->fetch_assoc()) {
            $estado = (int) $fila['estado'];
            if (array_key_exists($estado, $contadores)) {
                $contadores[$estado] = (int) $fila['total'];
            }
        }
    }

    return $contadores;
}

/**
 * Lista peticiones con filtros opcionales de estado y búsqueda.
 *
 * @return array<int, array<string, mixed>>
 */
function adminListarPeticiones(mysqli $db, string $filtroEstado = 'todas', string $busqueda = ''): array
{
    adminAsegurarTablaSolicitudes($db);

    $sql = '
        SELECT s.id,
               s.dni,
               s.idMateria,
               s.tipoSolicitud,
               s.contenido,
               s.estado,
               s.fechaSolicitud,
               s.fechaResolucion,
               s.observacion,
               p.nombre,
               p.apellido,
               m.nombre AS nombreMateria
        FROM solicituddirectivo s
        LEFT JOIN personas p ON p.dni = s.dni
        LEFT JOIN materia m ON m.id = s.idMateria
        WHERE 1 = 1
    ';

    $tipos  = '';
    $params = [];

    if ($filtroEstado !== 'todas' && in_array($filtroEstado, ['0', '1', '2', '3'], true)) {
        $sql     .= ' AND s.estado = ?';
        $tipos   .= 'i';
        $params[] = (int) $filtroEstado;
    }

    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $like     = '%' . $busqueda . '%';
        $sql     .= ' AND (CAST(s.dni AS CHAR) LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ? OR m.nombre LIKE ? OR s.contenido LIKE ?)';
        $tipos   .= 'sssss';
        array_push($params, $like, $like, $like, $like, $like);
    }

    $sql .= ' ORDER BY CASE WHEN s.estado = 0 THEN 0 ELSE 1 END ASC, s.fechaSolicitud DESC, s.id DESC';

    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return [];
    }

    if ($tipos !== '') {
        $stmt->bind_param($tipos, ...$params);
    }

    $stmt->execute();
    $res   = $stmt->get_result();
    $filas = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $filas;
}

/**
 * Actualiza el estado de una petición existente.
 *
 * @return array{ok: bool, mensaje: string, tipo: string}
 */
function adminActualizarEstadoPeticion(mysqli $db, int $idPeticion, int $nuevoEstado, string $observacion = ''): array
{
    adminAsegurarTablaSolicitudes($db);

    $estadosValidos = adminEstadosPeticion();
    if ($idPeticion <= 0 || !isset($estadosValidos[$nuevoEstado])) {
        return ['ok' => false, 'mensaje' => 'Datos de petición inválidos.', 'tipo' => 'danger'];
    }

    $observacion = trim($observacion);
    if (mb_strlen($observacion) > 255) {
        $observacion = mb_substr($observacion, 0, 255);
    }

    if ($nuevoEstado === 0) {
        $stmt = $db->prepare(
            'UPDATE solicituddirectivo
             SET estado = ?, fechaResolucion = NULL, observacion = ?
             WHERE id = ?'
        );
    } else {
        $stmt = $db->prepare(
            'UPDATE solicituddirectivo
             SET estado = ?, fechaResolucion = CURRENT_DATE, observacion = ?
             WHERE id = ?'
        );
    }

    if (!$stmt) {
        return ['ok' => false, 'mensaje' => 'No se pudo preparar la actualización de la petición.', 'tipo' => 'danger'];
    }

    $obsParam = $observacion !== '' ? $observacion : null;
    $stmt->bind_param('isi', $nuevoEstado, $obsParam, $idPeticion);
    $ok       = $stmt->execute();
    $afectadas = $stmt->affected_rows;
    $stmt->close();

    if (!$ok) {
        return ['ok' => false, 'mensaje' => 'Ocurrió un error al actualizar la petición.', 'tipo' => 'danger'];
    }

    if ($afectadas === 0) {
        return ['ok' => false, 'mensaje' => 'No se encontró la petición o ya tenía ese estado.', 'tipo' => 'warning'];
    }

    $textoEstado = strtolower($estadosValidos[$nuevoEstado]['texto']);
    return ['ok' => true, 'mensaje' => "La petición #{$idPeticion} fue marcada como {$textoEstado}.", 'tipo' => 'success'];
}

/**
 * Registra una nueva petición en `solicituddirectivo`.
 *
 * @return array{ok: bool, mensaje: string, tipo: string}
 */
function adminCrearPeticion(mysqli $db, int $dni, ?int $idMateria, int $tipoSolicitud, string $contenido): array
{
    adminAsegurarTablaSolicitudes($db);

    $tiposValidos = adminTiposPeticion();
    $contenido    = trim($contenido);

    if ($dni <= 0) {
        return ['ok' => false, 'mensaje' => 'Debe seleccionar un solicitante válido.', 'tipo' => 'danger'];
    }
    if (!isset($tiposValidos[$tipoSolicitud])) {
        return ['ok' => false, 'mensaje' => 'El tipo de solicitud seleccionado no es válido.', 'tipo' => 'danger'];
    }
    if ($contenido === '') {
        return ['ok' => false, 'mensaje' => 'Debe ingresar el detalle de la petición.', 'tipo' => 'danger'];
    }

    $idMatParam = ($idMateria !== null && $idMateria > 0) ? $idMateria : null;
    $estadoInicial = 0;

    $stmt = $db->prepare(
        'INSERT INTO solicituddirectivo (dni, idMateria, tipoSolicitud, contenido, estado, fechaSolicitud)
         VALUES (?, ?, ?, ?, ?, CURRENT_DATE)'
    );
    if (!$stmt) {
        return ['ok' => false, 'mensaje' => 'No se pudo preparar el alta de la petición.', 'tipo' => 'danger'];
    }

    $stmt->bind_param('iiisi', $dni, $idMatParam, $tipoSolicitud, $contenido, $estadoInicial);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        return ['ok' => false, 'mensaje' => 'Error al registrar la petición.', 'tipo' => 'danger'];
    }

    return ['ok' => true, 'mensaje' => 'Petición registrada correctamente.', 'tipo' => 'success'];
}

/**
 * Elimina una petición por su ID.
 *
 * @return array{ok: bool, mensaje: string, tipo: string}
 */
function adminEliminarPeticion(mysqli $db, int $idPeticion): array
{
    adminAsegurarTablaSolicitudes($db);

    if ($idPeticion <= 0) {
        return ['ok' => false, 'mensaje' => 'ID de petición inválido.', 'tipo' => 'danger'];
    }

    $stmt = $db->prepare('DELETE FROM solicituddirectivo WHERE id = ?');
    if (!$stmt) {
        return ['ok' => false, 'mensaje' => 'No se pudo preparar la eliminación.', 'tipo' => 'danger'];
    }

    $stmt->bind_param('i', $idPeticion);
    $ok        = $stmt->execute();
    $afectadas = $stmt->affected_rows;
    $stmt->close();

    if (!$ok || $afectadas === 0) {
        return ['ok' => false, 'mensaje' => 'No se pudo eliminar la petición indicada.', 'tipo' => 'warning'];
    }

    return ['ok' => true, 'mensaje' => "La petición #{$idPeticion} fue eliminada.", 'tipo' => 'success'];
}
