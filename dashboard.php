<?php
require('./sidebar.php');

$logueado = !empty($_SESSION['EXTRA']['Logueado']);
$cargo    = (int) ($_SESSION['SESION']['CARGO_ACTUAL'] ?? 1);
$vista    = isset($_GET['vista']) ? trim((string) $_GET['vista']) : 'inicio';

/**
 * Mapa de vistas permitidas por cargo (whitelist).
 * Evita accesos a módulos de otros roles y vulnerabilidades de inclusión de archivos (LFI).
 */
$rutasPorCargo = [
    // Invitado
    1 => [
        'inicio'   => './default/noticias.php',
        'noticias' => './default/noticias.php',
    ],
    // Padres
    2 => [
        'inicio'   => './padres/indexPadres.php',
        'noticias' => './default/noticias.php',
    ],
    // Alumnos
    3 => [
        'inicio'   => './alumnos/indexAlumnos.php',
        'noticias' => './default/noticias.php',
    ],
    // Preceptores
    4 => [
        'inicio'       => './preceptores/indexPreceptores.php',
        'asistencias'  => './preceptores/asistencias.php',
        'alumnos'      => './preceptores/listadoAlumnos.php',
        'libro_matriz' => './preceptores/libro_matriz.php',
        'previas'      => './preceptores/previas.php',
        'actas'        => './preceptores/actas.php',
        'noticias'     => './default/noticias.php',
    ],
    // Profesores
    5 => [
        'inicio'         => './profesores/dashboard_profesores.php',
        'cargar_notas'   => './profesores/cargar_notas.php',
        'cierre_periodo' => './profesores/cierre_periodo.php',
        'alumnos'        => './profesores/alumnos.php',
        'noticias'       => './default/noticias.php',
    ],
    // Directivos (Secretaría)
    6 => [
        'inicio'          => './directivos/index.php',
        'personas'        => './directivos/index.php',
        'cursos_materias' => './directivos/cursos_materias.php',
        'planta_docente'  => './directivos/planta_docente.php',
        'inscripciones'   => './directivos/inscripciones.php',
        'noticias'        => './default/noticias.php',
    ],
    // Administradores (Dirección / Vicedirección)
    7 => [
        'inicio'          => './administradores/dashboard_administrador.php',
        'roles'           => './administradores/roles.php',
        'peticiones'      => './administradores/peticiones.php',
        'personas'        => './directivos/index.php',
        'cursos_materias' => './directivos/cursos_materias.php',
        'planta_docente'  => './directivos/planta_docente.php',
        'inscripciones'   => './directivos/inscripciones.php',
        'noticias'        => './default/noticias.php',
    ],
];

$archivoVista = './default/noticias.php';

if ($logueado) {
    $vistasDelCargo = $rutasPorCargo[$cargo] ?? $rutasPorCargo[1];
    $archivoVista   = $vistasDelCargo[$vista] ?? $vistasDelCargo['inicio'];
}
?>
<main class="container">
    <?php if (is_file($archivoVista)): ?>
        <?php include($archivoVista); ?>
    <?php else: ?>
        <div class="alert alert-warning mt-3" role="alert">
            La sección solicitada todavía no está disponible (<code><?= htmlspecialchars($archivoVista, ENT_QUOTES, 'UTF-8') ?></code>).
        </div>
    <?php endif; ?>
</main>
<?php
require('./footer.php');
