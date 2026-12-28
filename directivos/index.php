<?php
require_once(__DIR__ . '/../srv/utilidades.php');

$filtroRol = isset($_GET['rol']) ? trim((string) $_GET['rol']) : 'todos';

// Consulta adaptada a las tablas reales de `sidetec2` (personas, perfil, infocontacto, profesores)
$sql = '
    SELECT p.dni,
           p.nombre,
           p.apellido,
           p.baja,
           COALESCE(pf.cargos, "1") AS cargos,
           ic.correo,
           ic.correoProfesional,
           pr.situacionRevista,
           pr.tomaPosesion
    FROM personas p
    LEFT JOIN perfil pf ON pf.dni = p.dni
    LEFT JOIN infocontacto ic ON ic.dni = p.dni
    LEFT JOIN profesores pr ON pr.dni = p.dni
';

if ($filtroRol === 'profesores') {
    $sql .= " WHERE pf.cargos LIKE '%5%'";
}
$sql .= ' GROUP BY p.dni ORDER BY p.apellido ASC, p.nombre ASC';

$resultado = $conexion->query($sql);

$etiquetasRoles = [
    '1' => 'Invitado',
    '2' => 'Padre',
    '3' => 'Alumno',
    '4' => 'Preceptor',
    '5' => 'Profesor',
    '6' => 'Directivo',
    '7' => 'Administrador',
];
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="mb-0">Panel de Directivos — Gestión de personal y usuarios</h2>
        <div class="d-flex gap-2">
            <a href="index.php?vista=inicio&rol=todos" class="btn btn-sm <?= $filtroRol === 'todos' ? 'btn-dark' : 'btn-outline-dark' ?>">Todos</a>
            <a href="index.php?vista=inicio&rol=profesores" class="btn btn-sm <?= $filtroRol === 'profesores' ? 'btn-dark' : 'btn-outline-dark' ?>">Solo profesores</a>
            <a href="index.php?vista=alta" class="btn btn-sm btn-primary"><i class="bx bx-user-plus me-1"></i>Agregar persona</a>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars((string) ($_SESSION['type'] ?? 'info'), ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars((string) $_SESSION['message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
        <?php
        unset($_SESSION['message'], $_SESSION['type']);
    endif; ?>

    <div class="table-responsive card shadow-sm">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th scope="col">DNI</th>
                    <th scope="col">Nombre</th>
                    <th scope="col">Apellido</th>
                    <th scope="col">Roles</th>
                    <th scope="col">Correo</th>
                    <th scope="col">Sit. Revista / Toma</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado && $resultado->num_rows > 0):
                    while ($row = $resultado->fetch_assoc()):
                        $rolesTexto = [];
                        foreach (explode(';', (string) $row['cargos']) as $codigo) {
                            $codigo = trim($codigo);
                            if (isset($etiquetasRoles[$codigo])) {
                                $rolesTexto[] = $etiquetasRoles[$codigo];
                            }
                        }
                        $correoMostrar = $row['correoProfesional'] ?: ($row['correo'] ?: 'Sin correo');
                        $estaDeBaja    = !empty($row['baja']);
                        ?>
                        <tr>
                            <td><?= (int) $row['dni'] ?></td>
                            <td><?= htmlspecialchars((string) $row['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['apellido'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(implode(', ', $rolesTexto), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $correoMostrar, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if (!empty($row['situacionRevista']) || !empty($row['tomaPosesion'])): ?>
                                    <?= htmlspecialchars((string) ($row['situacionRevista'] ?? '-') . ' / ' . (string) ($row['tomaPosesion'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $estaDeBaja ? 'text-bg-danger' : 'text-bg-success' ?>">
                                    <?= $estaDeBaja ? 'Baja' : 'Activo' ?>
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <a href="index.php?vista=modificar&dni=<?= (int) $row['dni'] ?>" class="btn btn-sm btn-warning" title="Modificar">
                                    <i class="fa-solid fa-user-pen"></i>
                                </a>
                                <a href="index.php?vista=baja&dni=<?= (int) $row['dni'] ?>" class="btn btn-sm btn-danger" title="Dar de baja">
                                    <i class="fa-solid fa-user-slash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile;
                else: ?>
                    <tr><td colspan="8" class="text-center text-muted py-3">No se encontraron personas registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>