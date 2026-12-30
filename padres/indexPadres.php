<?php
declare(strict_types=1);

require_once(__DIR__ . '/../srv/utilidades.php');

$cargoActual    = (int) ($_SESSION['SESION']['CARGO_ACTUAL'] ?? 0);
$dniResponsable = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);

if (empty($_SESSION['EXTRA']['Logueado']) || !in_array($cargoActual, [2, 7], true)) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para padres y responsables.</div>';
    return;
}

// Consultar hijos a cargo en `responsable`
$hijos    = [];
$stmtHijo = $conexion->prepare(
    'SELECT r.dniAlumno, p.nombre, p.apellido, c.anio, c.division, c.orientacion
     FROM responsable r
     INNER JOIN personas p ON p.dni = r.dniAlumno
     LEFT JOIN alumno a ON a.dni = r.dniAlumno
     LEFT JOIN curso c ON c.id = a.idCurso
     WHERE r.dniResponsable = ?
     ORDER BY p.apellido ASC, p.nombre ASC'
);
if ($stmtHijo) {
    $stmtHijo->bind_param('i', $dniResponsable);
    $stmtHijo->execute();
    $hijos = $stmtHijo->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtHijo->close();
}

if (empty($hijos)) {
    ?>
    <div class="py-3">
        <div class="card border-0 shadow-sm text-center p-5" style="border-radius: 16px;">
            <i class="bx bx-home-heart text-primary fs-1 d-block mb-3"></i>
            <h3 class="fw-bold mb-2">Portal de Familias</h3>
            <p class="text-muted mb-4">
                Todavía no tenés estudiantes vinculados a tu cuenta en <code>responsable</code>.<br>
                Solicitá en Secretaría (Equipo Directivo) que vinculen a tus hijos a cargo desde <strong>Inscripciones y Responsables</strong>.
            </p>
            <div>
                <a href="index.php?vista=noticias" class="btn btn-primary btn-sm px-4">
                    <i class="bx bx-news me-1"></i>Ver noticias institucionales
                </a>
            </div>
        </div>
    </div>
    <?php
    return;
}

// Selección del hijo activo (si tiene más de uno, permite cambiarlo con <select>)
$dnisHijos     = array_map(static fn (array $h): int => (int) $h['dniAlumno'], $hijos);
$dniSolicitado = isset($_GET['hijo']) ? (int) $_GET['hijo'] : 0;
$dniHijoActivo = in_array($dniSolicitado, $dnisHijos, true) ? $dniSolicitado : $dnisHijos[0];
$tabActual     = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'boletin';
?>

<?php if (count($hijos) > 1): ?>
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 14px;">
        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small fw-semibold text-muted">
                <i class="bx bx-group me-1 text-success"></i>Estudiantes a cargo (<?= count($hijos) ?>)
            </div>
            <form method="GET" action="index.php" class="d-flex align-items-center gap-2">
                <input type="hidden" name="vista" value="inicio">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tabActual, ENT_QUOTES, 'UTF-8') ?>">
                <label for="selector_hijo" class="small text-muted mb-0 text-nowrap">Ver trayectoria de:</label>
                <select id="selector_hijo" name="hijo" class="form-select form-select-sm" style="min-width: 250px;" onchange="this.form.submit()">
                    <?php foreach ($hijos as $h):
                        $dniH  = (int) $h['dniAlumno'];
                        $curso = !empty($h['anio']) ? ' — ' . $h['anio'] . '° ' . $h['division'] . '° ' . ($h['orientacion'] ?? '') : '';
                        ?>
                        <option value="<?= $dniH ?>" <?= $dniH === $dniHijoActivo ? 'selected' : '' ?>>
                            <?= htmlspecialchars(trim($h['apellido'] . ', ' . $h['nombre']) . $curso, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php
// Reutiliza exactamente las mismas consultas y vista gráfica de `alumnos/indexAlumnos.php`
$modoPadre         = true;
$dniAlumnoObjetivo = $dniHijoActivo;
include(__DIR__ . '/../alumnos/indexAlumnos.php');
