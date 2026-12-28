<?php
declare(strict_types=1);

require_once(__DIR__ . '/../funciones_administrador.php');

if (!adminTieneAcceso([7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para administradores.</div>';
    return;
}

adminAsegurarTablaSolicitudes($conexion);

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'resolver') {
        $idPeticion  = (int) ($_POST['id_peticion'] ?? 0);
        $nuevoEstado = (int) ($_POST['nuevo_estado'] ?? -1);
        $observacion = (string) ($_POST['observacion'] ?? '');
        $alerta      = adminActualizarEstadoPeticion($conexion, $idPeticion, $nuevoEstado, $observacion);
    } elseif ($accion === 'crear') {
        $dni           = (int) ($_POST['dni'] ?? 0);
        $idMateriaRaw  = trim((string) ($_POST['id_materia'] ?? ''));
        $idMateria     = $idMateriaRaw !== '' ? (int) $idMateriaRaw : null;
        $tipoSolicitud = (int) ($_POST['tipo_solicitud'] ?? 1);
        $contenido     = (string) ($_POST['contenido'] ?? '');
        $alerta        = adminCrearPeticion($conexion, $dni, $idMateria, $tipoSolicitud, $contenido);
    } elseif ($accion === 'eliminar') {
        $idPeticion = (int) ($_POST['id_peticion'] ?? 0);
        $alerta     = adminEliminarPeticion($conexion, $idPeticion);
    }
}

$filtroEstado = isset($_GET['estado']) ? trim((string) $_GET['estado']) : 'todas';
if (!in_array($filtroEstado, ['todas', '0', '1', '2', '3'], true)) {
    $filtroEstado = 'todas';
}
$busqueda = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

$contadores    = adminContarPeticionesPorEstado($conexion);
$peticiones    = adminListarPeticiones($conexion, $filtroEstado, $busqueda);
$estadosInfo   = adminEstadosPeticion();
$tiposPeticion = adminTiposPeticion();

// Listas auxiliares para el formulario de nueva petición
$resPersonas = $conexion->query(
    'SELECT dni, nombre, apellido FROM personas WHERE baja IS NULL OR baja = 0 ORDER BY apellido ASC, nombre ASC'
);
$listaPersonas = $resPersonas ? $resPersonas->fetch_all(MYSQLI_ASSOC) : [];

$resMaterias = $conexion->query('SELECT id, nombre, anio FROM materia ORDER BY nombre ASC');
$listaMaterias = $resMaterias ? $resMaterias->fetch_all(MYSQLI_ASSOC) : [];

$dniActual = (int) ($_SESSION['SESION']['USERNAME'] ?? 0);
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0">Gestión de Peticiones</h2>
            <p class="text-muted small mb-0">Revisá, aprobá o rechazá solicitudes docentes y administrativas.</p>
        </div>
        <div class="d-flex gap-2">
            <button
                class="btn btn-sm btn-primary"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#collapseNuevaPeticion"
                aria-expanded="false"
                aria-controls="collapseNuevaPeticion"
            >
                <i class="bx bx-plus-circle me-1"></i>Nueva petición
            </button>
            <a href="index.php?vista=inicio" class="btn btn-sm btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>Volver al panel
            </a>
        </div>
    </div>

    <?php if ($alerta !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alerta['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <!-- Resumen por estado -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="index.php?vista=peticiones&estado=0" class="text-decoration-none">
                <div class="card shadow-sm text-center h-100 <?= $filtroEstado === '0' ? 'border-warning border-2' : '' ?>">
                    <div class="card-body py-3">
                        <div class="text-muted small">Pendientes</div>
                        <div class="fs-3 fw-bold text-warning"><?= (int) $contadores[0] ?></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="index.php?vista=peticiones&estado=1" class="text-decoration-none">
                <div class="card shadow-sm text-center h-100 <?= $filtroEstado === '1' ? 'border-success border-2' : '' ?>">
                    <div class="card-body py-3">
                        <div class="text-muted small">Aprobadas</div>
                        <div class="fs-3 fw-bold text-success"><?= (int) $contadores[1] ?></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="index.php?vista=peticiones&estado=2" class="text-decoration-none">
                <div class="card shadow-sm text-center h-100 <?= $filtroEstado === '2' ? 'border-info border-2' : '' ?>">
                    <div class="card-body py-3">
                        <div class="text-muted small">Ejecutadas</div>
                        <div class="fs-3 fw-bold text-info"><?= (int) $contadores[2] ?></div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="index.php?vista=peticiones&estado=3" class="text-decoration-none">
                <div class="card shadow-sm text-center h-100 <?= $filtroEstado === '3' ? 'border-danger border-2' : '' ?>">
                    <div class="card-body py-3">
                        <div class="text-muted small">Rechazadas</div>
                        <div class="fs-3 fw-bold text-danger"><?= (int) $contadores[3] ?></div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Formulario colapsable para registrar una nueva petición -->
    <div class="collapse mb-4" id="collapseNuevaPeticion">
        <div class="card shadow-sm">
            <div class="card-header bg-light fw-semibold">Registrar nueva petición</div>
            <div class="card-body">
                <form method="POST" action="index.php?vista=peticiones&estado=<?= urlencode($filtroEstado) ?>&q=<?= urlencode($busqueda) ?>" class="row g-3">
                    <input type="hidden" name="accion" value="crear">

                    <div class="col-md-4">
                        <label for="pet_dni" class="form-label">Solicitante</label>
                        <select id="pet_dni" name="dni" class="form-select" required>
                            <option value="">Seleccionar persona...</option>
                            <?php foreach ($listaPersonas as $per): ?>
                                <option value="<?= (int) $per['dni'] ?>" <?= ((int) $per['dni'] === $dniActual) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(trim($per['apellido'] . ', ' . $per['nombre']) . ' (DNI ' . $per['dni'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="pet_tipo" class="form-label">Tipo de solicitud</label>
                        <select id="pet_tipo" name="tipo_solicitud" class="form-select" required>
                            <?php foreach ($tiposPeticion as $codTipo => $labelTipo): ?>
                                <option value="<?= (int) $codTipo ?>"><?= htmlspecialchars($labelTipo, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="pet_materia" class="form-label">Materia (opcional)</label>
                        <select id="pet_materia" name="id_materia" class="form-select">
                            <option value="">Sin materia específica</option>
                            <?php foreach ($listaMaterias as $mat): ?>
                                <option value="<?= (int) $mat['id'] ?>">
                                    <?= htmlspecialchars($mat['nombre'] . ' (' . ($mat['anio'] ?? '-') . ')', ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="pet_contenido" class="form-label">Detalle de la solicitud</label>
                        <textarea id="pet_contenido" name="contenido" class="form-control" rows="2" placeholder="Describí el motivo o pedido..." required></textarea>
                    </div>

                    <div class="col-12 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#collapseNuevaPeticion">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bx bx-save me-1"></i>Guardar petición</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Filtros y buscador -->
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="index.php" class="row g-2 align-items-center">
                <input type="hidden" name="vista" value="peticiones">

                <div class="col-md-5">
                    <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Filtrar por estado">
                        <a href="index.php?vista=peticiones&estado=todas&q=<?= urlencode($busqueda) ?>" class="btn <?= $filtroEstado === 'todas' ? 'btn-dark' : 'btn-outline-dark' ?>">Todas</a>
                        <a href="index.php?vista=peticiones&estado=0&q=<?= urlencode($busqueda) ?>" class="btn <?= $filtroEstado === '0' ? 'btn-warning' : 'btn-outline-warning' ?>">Pendientes</a>
                        <a href="index.php?vista=peticiones&estado=1&q=<?= urlencode($busqueda) ?>" class="btn <?= $filtroEstado === '1' ? 'btn-success' : 'btn-outline-success' ?>">Aprobadas</a>
                        <a href="index.php?vista=peticiones&estado=2&q=<?= urlencode($busqueda) ?>" class="btn <?= $filtroEstado === '2' ? 'btn-info' : 'btn-outline-info' ?>">Ejecutadas</a>
                        <a href="index.php?vista=peticiones&estado=3&q=<?= urlencode($busqueda) ?>" class="btn <?= $filtroEstado === '3' ? 'btn-danger' : 'btn-outline-danger' ?>">Rechazadas</a>
                    </div>
                </div>

                <div class="col-md-5">
                    <input type="hidden" name="estado" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">
                    <input
                        type="search"
                        name="q"
                        class="form-control form-control-sm"
                        placeholder="Buscar por DNI, nombre, materia o detalle..."
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Buscar</button>
                    <?php if ($busqueda !== '' || $filtroEstado !== 'todas'): ?>
                        <a href="index.php?vista=peticiones" class="btn btn-sm btn-outline-secondary" title="Limpiar filtros">
                            <i class="bx bx-x"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Listado de peticiones -->
    <div class="table-responsive card shadow-sm">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Solicitante</th>
                    <th scope="col">Tipo / Materia</th>
                    <th scope="col">Detalle</th>
                    <th scope="col">Fechas</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($peticiones)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No se encontraron peticiones con los filtros seleccionados.
                        </td>
                    </tr>
                <?php else:
                    $actionUrl = 'index.php?vista=peticiones&estado=' . urlencode($filtroEstado) . '&q=' . urlencode($busqueda);
                    foreach ($peticiones as $pet):
                        $idPet       = (int) $pet['id'];
                        $estadoPet   = (int) $pet['estado'];
                        $infoEstado  = $estadosInfo[$estadoPet] ?? ['texto' => 'Desconocido', 'badge' => 'text-bg-secondary'];
                        $tipoTexto   = $tiposPeticion[(int) $pet['tipoSolicitud']] ?? 'Solicitud';
                        $nombreCompl = trim((string) ($pet['apellido'] ?? '') . ', ' . (string) ($pet['nombre'] ?? ''), ', ');
                        if ($nombreCompl === '') {
                            $nombreCompl = 'Usuario no encontrado';
                        }
                        ?>
                        <tr>
                            <td class="fw-semibold"><?= $idPet ?></td>
                            <td>
                                <div><?= htmlspecialchars($nombreCompl, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="small text-muted">DNI: <?= (int) $pet['dni'] ?></div>
                            </td>
                            <td>
                                <div><span class="badge text-bg-secondary"><?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?></span></div>
                                <?php if (!empty($pet['nombreMateria'])): ?>
                                    <div class="small text-muted mt-1"><?= htmlspecialchars((string) $pet['nombreMateria'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 320px;">
                                <div class="small"><?= nl2br(htmlspecialchars((string) ($pet['contenido'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
                                <?php if (!empty($pet['observacion'])): ?>
                                    <div class="small text-muted mt-1">
                                        <strong>Obs.:</strong> <?= htmlspecialchars((string) $pet['observacion'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap">
                                <div><strong>Sol.:</strong> <?= htmlspecialchars((string) ($pet['fechaSolicitud'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
                                <div><strong>Res.:</strong> <?= htmlspecialchars((string) ($pet['fechaResolucion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= htmlspecialchars($infoEstado['badge'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($infoEstado['texto'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($estadoPet === 0): ?>
                                    <form method="POST" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-end">
                                        <input type="hidden" name="accion" value="resolver">
                                        <input type="hidden" name="id_peticion" value="<?= $idPet ?>">
                                        <input
                                            type="text"
                                            name="observacion"
                                            class="form-control form-control-sm"
                                            style="width: 145px;"
                                            placeholder="Obs. opcional"
                                            maxlength="255"
                                        >
                                        <button type="submit" name="nuevo_estado" value="1" class="btn btn-sm btn-success" title="Aprobar petición">
                                            <i class="bx bx-check"></i> Aprobar
                                        </button>
                                        <button type="submit" name="nuevo_estado" value="3" class="btn btn-sm btn-danger" title="Rechazar petición">
                                            <i class="bx bx-x"></i> Rechazar
                                        </button>
                                    </form>
                                <?php elseif ($estadoPet === 1): ?>
                                    <form method="POST" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" class="d-inline">
                                        <input type="hidden" name="accion" value="resolver">
                                        <input type="hidden" name="id_peticion" value="<?= $idPet ?>">
                                        <input type="hidden" name="observacion" value="<?= htmlspecialchars((string) ($pet['observacion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" name="nuevo_estado" value="2" class="btn btn-sm btn-outline-info" title="Marcar como ejecutada">
                                            <i class="bx bx-check-double"></i> Ejecutada
                                        </button>
                                        <button type="submit" name="nuevo_estado" value="3" class="btn btn-sm btn-outline-danger" title="Revocar / Rechazar">
                                            <i class="bx bx-block"></i>
                                        </button>
                                    </form>
                                <?php elseif ($estadoPet === 3): ?>
                                    <form method="POST" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" class="d-inline">
                                        <input type="hidden" name="accion" value="resolver">
                                        <input type="hidden" name="id_peticion" value="<?= $idPet ?>">
                                        <input type="hidden" name="observacion" value="">
                                        <button type="submit" name="nuevo_estado" value="0" class="btn btn-sm btn-outline-warning" title="Volver a pendiente">
                                            <i class="bx bx-revision"></i> Reabrir
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form
                                    method="POST"
                                    action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    class="d-inline ms-1"
                                    onsubmit="return confirm('¿Eliminar la petición #<?= $idPet ?>?');"
                                >
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id_peticion" value="<?= $idPet ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Eliminar petición">
                                        <i class="bx bx-trash"></i>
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
