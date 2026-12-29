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
 * Categorías visuales para el portal de noticias institucionales.
 *
 * @return array<string, array{icono: string, badge: string, gradiente: string}>
 */
function adminCategoriasNoticias(): array
{
    return [
        'Institucional' => [
            'icono'     => 'bx-buildings',
            'badge'     => 'text-bg-primary',
            'gradiente' => 'linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%)',
        ],
        'Académico' => [
            'icono'     => 'bx-book-open',
            'badge'     => 'text-bg-success',
            'gradiente' => 'linear-gradient(135deg, #047857 0%, #10b981 100%)',
        ],
        'Talleres y Proyectos' => [
            'icono'     => 'bx-cog',
            'badge'     => 'text-bg-info',
            'gradiente' => 'linear-gradient(135deg, #0e7490 0%, #06b6d4 100%)',
        ],
        'Eventos' => [
            'icono'     => 'bx-calendar-star',
            'badge'     => 'text-bg-warning',
            'gradiente' => 'linear-gradient(135deg, #b45309 0%, #f59e0b 100%)',
        ],
        'Urgente' => [
            'icono'     => 'bx-error-circle',
            'badge'     => 'text-bg-danger',
            'gradiente' => 'linear-gradient(135deg, #b91c1c 0%, #ef4444 100%)',
        ],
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

    krsort($validos, SORT_NUMERIC);
    return implode(';', array_values($validos));
}

/**
 * Resetea la contraseña de una persona usando password_hash().
 *
 * @return array{ok: bool, mensaje: string, tipo: string}
 */
function adminResetearPassword(mysqli $db, int $dni, string $nuevaPassword): array
{
    if ($dni <= 0) {
        return ['ok' => false, 'mensaje' => 'DNI inválido.', 'tipo' => 'danger'];
    }
    if (mb_strlen($nuevaPassword) < 4) {
        return ['ok' => false, 'mensaje' => 'La nueva contraseña debe tener al menos 4 caracteres.', 'tipo' => 'danger'];
    }

    $hash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
    $stmt = $db->prepare('UPDATE personas SET password = ? WHERE dni = ?');
    if (!$stmt) {
        return ['ok' => false, 'mensaje' => 'No se pudo preparar el cambio de contraseña.', 'tipo' => 'danger'];
    }

    $stmt->bind_param('si', $hash, $dni);
    $ok        = $stmt->execute();
    $afectadas = $stmt->affected_rows;
    $stmt->close();

    if (!$ok) {
        return ['ok' => false, 'mensaje' => 'Ocurrió un error al actualizar la contraseña.', 'tipo' => 'danger'];
    }
    if ($afectadas === 0) {
        return ['ok' => false, 'mensaje' => "No se encontró el usuario con DNI {$dni}.", 'tipo' => 'warning'];
    }

    return ['ok' => true, 'mensaje' => "Contraseña actualizada correctamente para el usuario DNI {$dni}.", 'tipo' => 'success'];
}

/**
 * Asegura la existencia de la tabla `solicituddirectivo`.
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

    $resCol = $db->query("SHOW COLUMNS FROM `solicituddirectivo` LIKE 'observacion'");
    if ($resCol && $resCol->num_rows === 0) {
        $db->query("ALTER TABLE `solicituddirectivo` ADD COLUMN `observacion` VARCHAR(255) DEFAULT NULL");
    }

    return true;
}

/**
 * Asegura la existencia de la tabla `noticias` y carga comunicados de ejemplo si está vacía.
 */
function adminAsegurarTablaNoticias(mysqli $db): bool
{
    $sql = "
        CREATE TABLE IF NOT EXISTS `noticias` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `titulo` VARCHAR(140) NOT NULL,
            `copete` VARCHAR(260) NOT NULL,
            `contenido` TEXT NOT NULL,
            `categoria` VARCHAR(40) NOT NULL DEFAULT 'Institucional',
            `imagen_url` VARCHAR(255) DEFAULT NULL,
            `destacada` TINYINT(1) NOT NULL DEFAULT 0,
            `publicada` TINYINT(1) NOT NULL DEFAULT 1,
            `autor_dni` INT(11) DEFAULT NULL,
            `fecha_publicacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_noticias_publicada` (`publicada`),
            KEY `idx_noticias_destacada` (`destacada`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci
    ";

    if (!$db->query($sql)) {
        return false;
    }

    $resCount = $db->query('SELECT COUNT(*) AS total FROM `noticias`');
    $total    = $resCount ? (int) ($resCount->fetch_assoc()['total'] ?? 0) : 0;

    if ($total === 0) {
        $ejemplos = [
            [
                'titulo'     => 'Expo Técnica 2026: Presentación de proyectos de Informática y Construcciones',
                'copete'     => 'El próximo viernes abrimos las puertas de la E.E.S.T. N°2 para que familias y vecinos recorran los stands de robótica, software y maquetas.',
                'contenido'  => "La comunidad educativa de la E.E.S.T. N°2 \"República Argentina\" invita a estudiantes, familias, egresados y vecinos a participar de una nueva edición de la Expo Técnica anual.\n\nDurante toda la jornada, los cursos del Ciclo Básico y del Ciclo Superior de las tecnicaturas en Informática y Maestro Mayor de Obras expondrán sus proyectos integradores: estaciones meteorológicas con Arduino, sistemas web de gestión escolar, prototipos de viviendas sustentables y demostraciones en vivo en los talleres.\n\nEl ingreso será libre y gratuito de 9:00 a 17:00 hs por el acceso principal.",
                'categoria'  => 'Talleres y Proyectos',
                'imagen_url' => './images/ui/background_escuela.jpg',
                'destacada'  => 1,
                'publicada'  => 1,
                'dias_atras' => 0,
            ],
            [
                'titulo'     => 'Calendario de cierre del cuatrimestre y mesas de intensificación',
                'copete'     => 'Se encuentran publicadas las fechas clave para entrega de informes valorativos, cierre de planillas docentes y período de acompañamiento.',
                'contenido'  => "Dirección y Secretaría informan el cronograma oficial para el cierre del período lectivo:\n\n• Carga de notas y planillas docentes: hasta el viernes 14.\n• Entrega de boletines digitales a través de SIDE: lunes 17.\n• Período de intensificación y acompañamiento para trayectorias con TEP/TED: del 18 al 28.\n\nAnte cualquier necesidad de rectificación de calificaciones cerradas, los docentes deberán enviar una petición desde el módulo de Cierre de Período.",
                'categoria'  => 'Académico',
                'imagen_url' => null,
                'destacada'  => 0,
                'publicada'  => 1,
                'dias_atras' => 2,
            ],
            [
                'titulo'     => 'Inscripción abierta para Olimpiadas Provinciales de Programación y Electromecánica',
                'copete'     => 'Estudiantes de 4° a 7° año ya pueden postular sus equipos junto a un docente tutor para representar a la escuela.',
                'contenido'  => "Ya está abierta la convocatoria para conformar los equipos que representarán a nuestra institución en las Olimpiadas Provinciales de Educación Técnico Profesional.\n\nPueden inscribirse duplas o tríos de 4°, 5°, 6° y 7° año en las categorías Desarrollo de Software, Redes y Diseño Constructivo. Los talleres de preparación se dictarán los martes y jueves en contraturno en el Laboratorio 2.\n\nConsultá con tu preceptor o profesor de taller para completar la ficha de inscripción antes de fin de mes.",
                'categoria'  => 'Eventos',
                'imagen_url' => null,
                'destacada'  => 0,
                'publicada'  => 1,
                'dias_atras' => 4,
            ],
            [
                'titulo'     => 'Renovación del Laboratorio de Informática y actualización de red escolar',
                'copete'     => 'Se incorporaron 15 nuevas estaciones de trabajo y conectividad de alta velocidad para las prácticas profesionalizantes.',
                'contenido'  => "Gracias al trabajo conjunto de la Asociación Cooperadora y el equipo directivo, finalizó la puesta en valor del Laboratorio de Informática N°1.\n\nSe instalaron 15 equipos nuevos, un servidor local para prácticas de bases de datos y cableado estructurado actualizado. Recordamos a todos los cursos respetar el reglamento de uso del laboratorio para cuidar el equipamiento.",
                'categoria'  => 'Institucional',
                'imagen_url' => null,
                'destacada'  => 0,
                'publicada'  => 1,
                'dias_atras' => 7,
            ],
            [
                'titulo'     => 'Aviso importante: Jornada institucional sin dictado de clases',
                'copete'     => 'El próximo miércoles se realizará la Jornada de Reflexión Institucional para todo el personal docente y directivo.',
                'contenido'  => "Se comunica a las familias y estudiantes que el próximo miércoles no habrá dictado de clases en ninguno de los turnos (Mañana, Tarde y Vespertino) debido a la realización de la Jornada Institucional prevista en el calendario escolar oficial.\n\nLas actividades se retomarán con total normalidad el jueves en los horarios habituales.",
                'categoria'  => 'Urgente',
                'imagen_url' => null,
                'destacada'  => 0,
                'publicada'  => 1,
                'dias_atras' => 10,
            ],
        ];

        $stmt = $db->prepare(
            'INSERT INTO noticias (titulo, copete, contenido, categoria, imagen_url, destacada, publicada, autor_dni, fecha_publicacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, NULL, DATE_SUB(NOW(), INTERVAL ? DAY))'
        );
        if ($stmt) {
            foreach ($ejemplos as $ej) {
                $stmt->bind_param(
                    'sssssiii',
                    $ej['titulo'],
                    $ej['copete'],
                    $ej['contenido'],
                    $ej['categoria'],
                    $ej['imagen_url'],
                    $ej['destacada'],
                    $ej['publicada'],
                    $ej['dias_atras']
                );
                $stmt->execute();
            }
            $stmt->close();
        }
    }

    return true;
}

/**
 * Lista noticias con filtros opcionales.
 *
 * @return array<int, array<string, mixed>>
 */
function adminListarNoticias(mysqli $db, bool $soloPublicadas = false, string $categoria = 'todas', string $busqueda = ''): array
{
    adminAsegurarTablaNoticias($db);

    $sql = '
        SELECT n.id, n.titulo, n.copete, n.contenido, n.categoria, n.imagen_url,
               n.destacada, n.publicada, n.autor_dni, n.fecha_publicacion,
               p.nombre AS autorNombre, p.apellido AS autorApellido
        FROM noticias n
        LEFT JOIN personas p ON p.dni = n.autor_dni
        WHERE 1 = 1
    ';

    $tipos  = '';
    $params = [];

    if ($soloPublicadas) {
        $sql .= ' AND n.publicada = 1';
    }

    $categoriasValidas = adminCategoriasNoticias();
    if ($categoria !== 'todas' && isset($categoriasValidas[$categoria])) {
        $sql     .= ' AND n.categoria = ?';
        $tipos   .= 's';
        $params[] = $categoria;
    }

    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $like     = '%' . $busqueda . '%';
        $sql     .= ' AND (n.titulo LIKE ? OR n.copete LIKE ? OR n.contenido LIKE ?)';
        $tipos   .= 'sss';
        array_push($params, $like, $like, $like);
    }

    $sql .= ' ORDER BY n.destacada DESC, n.fecha_publicacion DESC, n.id DESC';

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
 * Obtiene una noticia por ID.
 *
 * @return array<string, mixed>|null
 */
function adminObtenerNoticia(mysqli $db, int $id): ?array
{
    adminAsegurarTablaNoticias($db);

    if ($id <= 0) {
        return null;
    }

    $stmt = $db->prepare('SELECT * FROM noticias WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $fila ?: null;
}

/**
 * Crea o actualiza una noticia en `noticias`.
 *
 * @param array<string, mixed> $datos
 * @return array{ok: bool, mensaje: string, tipo: string}
 */
function adminGuardarNoticia(mysqli $db, array $datos, int $autorDni, int $idEditar = 0): array
{
    adminAsegurarTablaNoticias($db);

    $titulo    = trim((string) ($datos['titulo'] ?? ''));
    $copete    = trim((string) ($datos['copete'] ?? ''));
    $contenido = trim((string) ($datos['contenido'] ?? ''));
    $categoria = trim((string) ($datos['categoria'] ?? 'Institucional'));
    $imagenUrl = trim((string) ($datos['imagen_url'] ?? ''));
    $destacada = !empty($datos['destacada']) ? 1 : 0;
    $publicada = !empty($datos['publicada']) ? 1 : 0;

    $categoriasValidas = adminCategoriasNoticias();
    if (!isset($categoriasValidas[$categoria])) {
        $categoria = 'Institucional';
    }

    if ($titulo === '' || $copete === '' || $contenido === '') {
        return ['ok' => false, 'mensaje' => 'Título, copete y contenido son obligatorios.', 'tipo' => 'danger'];
    }

    $titulo    = mb_substr($titulo, 0, 140);
    $copete    = mb_substr($copete, 0, 260);
    $imagenPar = $imagenUrl !== '' ? mb_substr($imagenUrl, 0, 255) : null;
    $autorPar  = $autorDni > 0 ? $autorDni : null;

    if ($destacada === 1) {
        // Solo una noticia destacada principal a la vez
        $db->query('UPDATE noticias SET destacada = 0');
    }

    if ($idEditar > 0) {
        $stmt = $db->prepare(
            'UPDATE noticias
             SET titulo = ?, copete = ?, contenido = ?, categoria = ?, imagen_url = ?, destacada = ?, publicada = ?
             WHERE id = ?'
        );
        if (!$stmt) {
            return ['ok' => false, 'mensaje' => 'Error al preparar la actualización de la noticia.', 'tipo' => 'danger'];
        }
        $stmt->bind_param('sssssiii', $titulo, $copete, $contenido, $categoria, $imagenPar, $destacada, $publicada, $idEditar);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok
            ? ['ok' => true, 'mensaje' => 'Noticia actualizada correctamente.', 'tipo' => 'success']
            : ['ok' => false, 'mensaje' => 'No se pudo actualizar la noticia.', 'tipo' => 'danger'];
    }

    $stmt = $db->prepare(
        'INSERT INTO noticias (titulo, copete, contenido, categoria, imagen_url, destacada, publicada, autor_dni, fecha_publicacion)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    );
    if (!$stmt) {
        return ['ok' => false, 'mensaje' => 'Error al preparar la publicación de la noticia.', 'tipo' => 'danger'];
    }
    $stmt->bind_param('sssssiii', $titulo, $copete, $contenido, $categoria, $imagenPar, $destacada, $publicada, $autorPar);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok
        ? ['ok' => true, 'mensaje' => 'Noticia publicada correctamente.', 'tipo' => 'success']
        : ['ok' => false, 'mensaje' => 'No se pudo guardar la noticia.', 'tipo' => 'danger'];
}

/**
 * Alterna los campos `publicada` o `destacada` de una noticia.
 *
 * @return array{ok: bool, mensaje: string, tipo: string}
 */
function adminCambiarEstadoNoticia(mysqli $db, int $id, string $campo, int $valor): array
{
    adminAsegurarTablaNoticias($db);

    if ($id <= 0 || !in_array($campo, ['publicada', 'destacada'], true)) {
        return ['ok' => false, 'mensaje' => 'Acción inválida sobre la noticia.', 'tipo' => 'danger'];
    }

    $valor = $valor === 1 ? 1 : 0;

    if ($campo === 'destacada' && $valor === 1) {
        $db->query('UPDATE noticias SET destacada = 0');
    }

    $stmt = $db->prepare("UPDATE noticias SET `{$campo}` = ? WHERE id = ?");
    if (!$stmt) {
        return ['ok' => false, 'mensaje' => 'Error al actualizar el estado de la noticia.', 'tipo' => 'danger'];
    }
    $stmt->bind_param('ii', $valor, $id);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        return ['ok' => false, 'mensaje' => 'No se pudo actualizar la noticia.', 'tipo' => 'danger'];
    }

    if ($campo === 'publicada') {
        $msg = $valor === 1 ? 'Noticia publicada en el portal.' : 'Noticia pasada a borrador.';
    } else {
        $msg = $valor === 1 ? 'Noticia fijada como destacada principal.' : 'Noticia quitada de destacadas.';
    }

    return ['ok' => true, 'mensaje' => $msg, 'tipo' => 'success'];
}

/**
 * Elimina una noticia por ID.
 *
 * @return array{ok: bool, mensaje: string, tipo: string}
 */
function adminEliminarNoticia(mysqli $db, int $id): array
{
    adminAsegurarTablaNoticias($db);

    if ($id <= 0) {
        return ['ok' => false, 'mensaje' => 'ID de noticia inválido.', 'tipo' => 'danger'];
    }

    $stmt = $db->prepare('DELETE FROM noticias WHERE id = ?');
    if (!$stmt) {
        return ['ok' => false, 'mensaje' => 'No se pudo preparar la eliminación.', 'tipo' => 'danger'];
    }
    $stmt->bind_param('i', $id);
    $ok        = $stmt->execute();
    $afectadas = $stmt->affected_rows;
    $stmt->close();

    return ($ok && $afectadas > 0)
        ? ['ok' => true, 'mensaje' => 'Noticia eliminada correctamente.', 'tipo' => 'success']
        : ['ok' => false, 'mensaje' => 'No se encontró la noticia indicada.', 'tipo' => 'warning'];
}

/**
 * Cuenta registros de una tabla de la lista blanca permitida.
 */
function adminContarTabla(mysqli $db, string $tabla): int
{
    $permitidas = ['personas', 'alumno', 'curso', 'materia', 'notas', 'asistencias', 'solicituddirectivo', 'noticias'];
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
    adminAsegurarTablaNoticias($db);

    $resCargos = $db->query(
        'SELECT cargos, COUNT(DISTINCT dni) AS cantidad
         FROM perfil
         WHERE dni IS NOT NULL
         GROUP BY cargos
         ORDER BY cantidad DESC'
    );
    $distribucion = $resCargos ? $resCargos->fetch_all(MYSQLI_ASSOC) : [];

    $resActivas = $db->query('SELECT COUNT(*) AS total FROM personas WHERE baja IS NULL OR baja = 0');
    $personasActivas = $resActivas ? (int) ($resActivas->fetch_assoc()['total'] ?? 0) : 0;

    $resBajas = $db->query('SELECT COUNT(*) AS total FROM personas WHERE baja = 1');
    $personasBaja = $resBajas ? (int) ($resBajas->fetch_assoc()['total'] ?? 0) : 0;

    $resInvitados = $db->query(
        "SELECT COUNT(DISTINCT p.dni) AS total
         FROM personas p
         INNER JOIN perfil pf ON pf.dni = p.dni
         WHERE TRIM(pf.cargos) = '1' AND (p.baja IS NULL OR p.baja = 0)"
    );
    $invitadosPendientes = $resInvitados ? (int) ($resInvitados->fetch_assoc()['total'] ?? 0) : 0;

    $resAsis = $db->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN tipoAsistencia = 'P' THEN 1 ELSE 0 END) AS presentes
         FROM asistencias"
    );
    $filaAsis          = $resAsis ? $resAsis->fetch_assoc() : null;
    $totalAsistencias  = (int) ($filaAsis['total'] ?? 0);
    $presentes         = (int) ($filaAsis['presentes'] ?? 0);
    $tasaPresencialidad = $totalAsistencias > 0 ? round(($presentes / $totalAsistencias) * 100, 1) : 0.0;

    $resOrient = $db->query(
        'SELECT COALESCE(c.orientacion, "Sin asignar") AS orientacion, COUNT(a.dni) AS cantidad
         FROM alumno a
         LEFT JOIN curso c ON c.id = a.idCurso
         WHERE a.baja IS NULL OR a.baja = 0
         GROUP BY c.orientacion
         ORDER BY cantidad DESC'
    );
    $matriculaPorOrientacion = $resOrient ? $resOrient->fetch_all(MYSQLI_ASSOC) : [];

    $peticionesPorEstado = adminContarPeticionesPorEstado($db);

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

    $resNotPub = $db->query('SELECT COUNT(*) AS total FROM noticias WHERE publicada = 1');
    $noticiasPublicadas = $resNotPub ? (int) ($resNotPub->fetch_assoc()['total'] ?? 0) : 0;

    $resNotBor = $db->query('SELECT COUNT(*) AS total FROM noticias WHERE publicada = 0');
    $noticiasBorrador = $resNotBor ? (int) ($resNotBor->fetch_assoc()['total'] ?? 0) : 0;

    $resUltNot = $db->query(
        'SELECT id, titulo, categoria, destacada, publicada, fecha_publicacion
         FROM noticias
         ORDER BY destacada DESC, fecha_publicacion DESC
         LIMIT 4'
    );
    $ultimasNoticias = $resUltNot ? $resUltNot->fetch_all(MYSQLI_ASSOC) : [];

    return [
        'personas'                => adminContarTabla($db, 'personas'),
        'personasActivas'         => $personasActivas,
        'personasBaja'            => $personasBaja,
        'alumnos'                 => adminContarTabla($db, 'alumno'),
        'cursos'                  => adminContarTabla($db, 'curso'),
        'materias'                => adminContarTabla($db, 'materia'),
        'notas'                   => adminContarTabla($db, 'notas'),
        'asistencias'             => $totalAsistencias,
        'tasaPresencialidad'      => $tasaPresencialidad,
        'invitadosPendientes'     => $invitadosPendientes,
        'peticionesPendientes'    => $peticionesPorEstado[0],
        'peticionesPorEstado'     => $peticionesPorEstado,
        'noticiasPublicadas'      => $noticiasPublicadas,
        'noticiasBorrador'        => $noticiasBorrador,
        'distribucion'            => $distribucion,
        'matriculaPorOrientacion' => $matriculaPorOrientacion,
        'ultimasPeticiones'       => $ultimasPeticiones,
        'ultimasNoticias'         => $ultimasNoticias,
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
    $ok        = $stmt->execute();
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

    $idMatParam    = ($idMateria !== null && $idMateria > 0) ? $idMateria : null;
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
