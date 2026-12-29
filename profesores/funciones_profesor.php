<?php
declare(strict_types=1);

require_once(__DIR__ . '/../administradores/funciones_administrador.php');

/**
 * Tipos de evaluaciones parciales (1 a 4).
 *
 * @return array<int, array{nombre: string, corto: string, badge: string}>
 */
function profTiposEvaluacion(): array
{
    return [
        1 => ['nombre' => 'Trabajo Práctico', 'corto' => 'TP',         'badge' => 'text-bg-primary'],
        2 => ['nombre' => 'Examen',           'corto' => 'Examen',     'badge' => 'text-bg-danger'],
        3 => ['nombre' => 'Concepto',         'corto' => 'Concepto',   'badge' => 'text-bg-info'],
        4 => ['nombre' => 'Asistencia',       'corto' => 'Asistencia', 'badge' => 'text-bg-success'],
    ];
}

/**
 * Tipos de notas de cierre de período que alimentan el boletín del alumno (6 a 9).
 *
 * @return array<int, array{nombre: string, corto: string}>
 */
function profTiposPeriodo(): array
{
    return [
        6 => ['nombre' => '1° Informe de avance', 'corto' => '1° Informe'],
        7 => ['nombre' => '1° Cuatrimestre',      'corto' => '1° Cuatri.'],
        8 => ['nombre' => '2° Informe de avance', 'corto' => '2° Informe'],
        9 => ['nombre' => '2° Cuatrimestre',      'corto' => '2° Cuatri.'],
    ];
}

/**
 * Calcula la valoración pedagógica (TEA / TEP / TED) a partir de la nota numérica.
 *
 * @return array{sigla: string, badge: string}
 */
function profValoracionPedagogica(?float $nota): array
{
    if ($nota === null) {
        return ['sigla' => '—', 'badge' => 'text-bg-light text-muted'];
    }
    if ($nota >= 7.0) {
        return ['sigla' => 'TEA', 'badge' => 'text-bg-success'];
    }
    if ($nota >= 4.0) {
        return ['sigla' => 'TEP', 'badge' => 'text-bg-warning'];
    }
    return ['sigla' => 'TED', 'badge' => 'text-bg-danger'];
}

/**
 * Verifica que el usuario sea Profesor (5) o Administrador (7).
 */
function profTieneAcceso(): bool
{
    return adminTieneAcceso([5, 7]);
}

/**
 * Obtiene las comisiones (curso + materia) asignadas al profesor.
 *
 * @return array<int, array<string, mixed>>
 */
function profObtenerComisiones(mysqli $db, int $dniProfesor): array
{
    $stmt = $db->prepare(
        'SELECT DISTINCT
                c.id AS idCurso,
                c.anio,
                c.division,
                c.orientacion,
                c.turno,
                m.id AS idMateria,
                m.nombre AS nombreMateria,
                cm.modulos,
                pm.situacionRevista,
                pm.tomaPosesion,
                (SELECT COUNT(*) FROM alumno a WHERE a.idCurso = c.id AND (a.baja IS NULL OR a.baja = 0)) AS cantAlumnos
         FROM profesormateria pm
         INNER JOIN materia m ON m.id = pm.idMateria
         LEFT JOIN cursomateria cm ON cm.idMateria = m.id
         LEFT JOIN curso c ON c.id = cm.idCurso
         WHERE pm.dni = ?
         ORDER BY c.anio ASC, c.division ASC, m.nombre ASC'
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('i', $dniProfesor);
    $stmt->execute();
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $filas;
}

/**
 * Obtiene cursos disponibles para el profesor (los suyos si tiene asignaciones,
 * o todos los cursos del sistema como respaldo si aún no tiene `cursomateria` cargado).
 *
 * @return array{cursos: array<int, array<string, mixed>>, esRespaldo: bool}
 */
function profObtenerCursos(mysqli $db, int $dniProfesor): array
{
    $stmt = $db->prepare(
        'SELECT DISTINCT c.id, c.anio, c.division, c.orientacion, c.turno
         FROM profesormateria pm
         INNER JOIN cursomateria cm ON cm.idMateria = pm.idMateria
         INNER JOIN curso c ON c.id = cm.idCurso
         WHERE pm.dni = ?
         ORDER BY c.anio ASC, c.division ASC'
    );
    $propios = [];
    if ($stmt) {
        $stmt->bind_param('i', $dniProfesor);
        $stmt->execute();
        $propios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    if (!empty($propios)) {
        return ['cursos' => $propios, 'esRespaldo' => false];
    }

    $todos = $db->query('SELECT id, anio, division, orientacion, turno FROM curso ORDER BY anio ASC, division ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];
    return ['cursos' => $todos, 'esRespaldo' => true];
}

/**
 * Obtiene materias disponibles para el profesor (las suyas en `profesormateria`,
 * o todas las materias si aún no tiene asignaciones).
 *
 * @return array{materias: array<int, array<string, mixed>>, esRespaldo: bool}
 */
function profObtenerMaterias(mysqli $db, int $dniProfesor): array
{
    $stmt = $db->prepare(
        'SELECT DISTINCT m.id, m.nombre, m.anio
         FROM profesormateria pm
         INNER JOIN materia m ON m.id = pm.idMateria
         WHERE pm.dni = ?
         ORDER BY m.nombre ASC'
    );
    $propias = [];
    if ($stmt) {
        $stmt->bind_param('i', $dniProfesor);
        $stmt->execute();
        $propias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    if (!empty($propias)) {
        return ['materias' => $propias, 'esRespaldo' => false];
    }

    $todas = $db->query('SELECT id, nombre, anio FROM materia ORDER BY nombre ASC')?->fetch_all(MYSQLI_ASSOC) ?? [];
    return ['materias' => $todas, 'esRespaldo' => true];
}

/**
 * Obtiene los alumnos activos de un curso dado.
 *
 * @return array<int, array<string, mixed>>
 */
function profObtenerAlumnosPorCurso(mysqli $db, int $idCurso): array
{
    if ($idCurso <= 0) {
        return [];
    }

    $stmt = $db->prepare(
        'SELECT a.dni,
                p.nombre,
                p.apellido,
                ic.correo,
                ic.numCelular
         FROM alumno a
         INNER JOIN personas p ON p.dni = a.dni
         LEFT JOIN infocontacto ic ON ic.dni = a.dni
         WHERE a.idCurso = ?
           AND (a.baja IS NULL OR a.baja = 0)
           AND (p.baja IS NULL OR p.baja = 0)
         GROUP BY a.dni
         ORDER BY p.apellido ASC, p.nombre ASC'
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('i', $idCurso);
    $stmt->execute();
    $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $filas;
}

/**
 * Formatea un curso como "1° 1° Basico (Mañana)".
 *
 * @param array<string, mixed> $curso
 */
function profFormatearCurso(array $curso): string
{
    $anio = (string) ($curso['anio'] ?? '-');
    $div  = (string) ($curso['division'] ?? '-');
    $ori  = trim((string) ($curso['orientacion'] ?? ''));
    $tur  = trim((string) ($curso['turno'] ?? ''));

    $base = "{$anio}° {$div}°";
    if ($ori !== '') {
        $base .= " {$ori}";
    }
    if ($tur !== '') {
        $base .= " ({$tur})";
    }
    return $base;
}
