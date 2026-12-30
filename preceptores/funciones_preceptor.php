<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

/**
 * Verifica acceso para Preceptor (4), Directivo (6) o Administrador (7).
 */
function precTieneAcceso(): bool
{
    return adminTieneAcceso([4, 6, 7]);
}

/**
 * Tipos de asistencia válidos en `asistencias`.
 *
 * @return array<string, array{nombre: string, badge: string, btn: string}>
 */
function precTiposAsistencia(): array
{
    return [
        'P' => ['nombre' => 'Presente',    'badge' => 'text-bg-success', 'btn' => 'btn-outline-success'],
        'T' => ['nombre' => 'Tarde',       'badge' => 'text-bg-warning', 'btn' => 'btn-outline-warning'],
        'F' => ['nombre' => 'Falta',       'badge' => 'text-bg-danger',  'btn' => 'btn-outline-danger'],
        'J' => ['nombre' => 'Justificada', 'badge' => 'text-bg-info',    'btn' => 'btn-outline-info'],
    ];
}

/**
 * Formatea un curso como "1° 1° Basico (Mañana)".
 *
 * @param array<string, mixed> $curso
 */
function precFormatearCurso(array $curso): string
{
    $anio = (string) ($curso['anio'] ?? '-');
    $div  = (string) ($curso['division'] ?? '-');
    $ori  = trim((string) ($curso['orientacion'] ?? ''));
    $tur  = trim((string) ($curso['turno'] ?? ''));

    $texto = "{$anio}° {$div}°";
    if ($ori !== '') {
        $texto .= " {$ori}";
    }
    if ($tur !== '') {
        $texto .= " ({$tur})";
    }
    return $texto;
}

/**
 * Obtiene los cursos asignados al preceptor en `preceptorcurso` (o todos los cursos como respaldo).
 *
 * @return array{cursos: array<int, array<string, mixed>>, esRespaldo: bool}
 */
function precObtenerCursos(mysqli $db, int $dniPreceptor): array
{
    $stmt = $db->prepare(
        'SELECT c.id, c.anio, c.division, c.orientacion, c.turno,
                (SELECT COUNT(*) FROM alumno a WHERE a.idCurso = c.id AND (a.baja IS NULL OR a.baja = 0)) AS cantAlumnos,
                (SELECT COUNT(*) FROM asistencias asis WHERE asis.idCurso = c.id AND asis.fechaAsistencia = CURRENT_DATE) AS asisHoy
         FROM preceptorcurso pc
         INNER JOIN curso c ON c.id = pc.idCurso
         WHERE pc.dni = ?
         ORDER BY c.anio ASC, c.division ASC'
    );
    $propios = [];
    if ($stmt) {
        $stmt->bind_param('i', $dniPreceptor);
        $stmt->execute();
        $propios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    if (!empty($propios)) {
        return ['cursos' => $propios, 'esRespaldo' => false];
    }

    $todos = $db->query(
        'SELECT c.id, c.anio, c.division, c.orientacion, c.turno,
                (SELECT COUNT(*) FROM alumno a WHERE a.idCurso = c.id AND (a.baja IS NULL OR a.baja = 0)) AS cantAlumnos,
                (SELECT COUNT(*) FROM asistencias asis WHERE asis.idCurso = c.id AND asis.fechaAsistencia = CURRENT_DATE) AS asisHoy
         FROM curso c
         ORDER BY c.anio ASC, c.division ASC'
    )?->fetch_all(MYSQLI_ASSOC) ?? [];

    return ['cursos' => $todos, 'esRespaldo' => true];
}
