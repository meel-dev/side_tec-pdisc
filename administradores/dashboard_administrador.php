<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_administrador.php');

if (!adminTieneAcceso([7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para administradores.</div>';
    return;
}

$resumen        = adminObtenerResumen($conexion);
$tiposPeticion  = adminTiposPeticion();
$categoriasNot  = adminCategoriasNoticias();
$nombreAdmin    = trim((string) ($_SESSION['ADICIONALES']['NOMBRE'] ?? 'Administrador'));
$totalPerfiles  = max(1, (int) array_sum(array_map(static fn (array $r): int => (int) $r['cantidad'], $resumen['distribucion'])));
$totalAlumnosOr = max(1, (int) array_sum(array_map(static fn (array $r): int => (int) $r['cantidad'], $resumen['matriculaPorOrientacion'])));
$petEstados     = $resumen['peticionesPorEstado'];
?>

<div class="pb-4">
    <!-- Encabezado ejecutivo -->
    <div class="card border-0 shadow-sm mb-4 text-white overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #334155 55%, #0f172a 100%);">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-uppercase small fw-semibold opacity-75 mb-1">
                    <i class="bx bx-shield-quarter me-1"></i>Gobierno del Sistema · Dirección / Vicedirección
                </div>
                <h2 class="mb-1 text-start fw-bold">Hola, <?= htmlspecialchars($nombreAdmin, ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="mb-0 opacity-75 small">
                    Supervisión integral de la E.E.S.T. N°2 "República Argentina": accesos, peticiones docentes, métricas académicas y comunicación institucional.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?vista=roles" class="btn btn-light btn-sm fw-semibold">
                    <i class="bx bx-key me-1"></i>Roles y claves
                </a>
                <a href="index.php?vista=peticiones" class="btn btn-warning btn-sm fw-semibold">
                    <i class="bx bx-envelope me-1"></i>Peticiones
                    <?php if ($resumen['peticionesPendientes'] > 0): ?>
                        <span class="badge text-bg-dark ms-1"><?= (int) $resumen['peticionesPendientes'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?vista=noticias" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bx bx-news me-1"></i>Constructor de noticias
                </a>
            </div>
        </div>
    </div>

    <!-- Alertas prioritarias -->
    <?php if ($resumen['peticionesPendientes'] > 0 || $resumen['invitadosPendientes'] > 0): ?>
        <div class="row g-3 mb-4">
            <?php if ($resumen['peticionesPendientes'] > 0): ?>
                <div class="col-md-6">
                    <div class="alert alert-warning d-flex justify-content-between align-items-center mb-0 shadow-sm" role="alert">
                        <div>
                            <i class="bx bx-bell me-1"></i>
                            Tenés <strong><?= (int) $resumen['peticionesPendientes'] ?></strong> petición(es) pendiente(s) de autorización.
                        </div>
                        <a href="index.php?vista=peticiones&estado=0" class="btn btn-sm btn-warning">Revisar</a>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($resumen['invitadosPendientes'] > 0): ?>
                <div class="col-md-6">
                    <div class="alert alert-info d-flex justify-content-between align-items-center mb-0 shadow-sm" role="alert">
                        <div>
                            <i class="bx bx-user-check me-1"></i>
                            Hay <strong><?= (int) $resumen['invitadosPendientes'] ?></strong> usuario(s) con cargo <em>Invitado</em> sin asignar.
                        </div>
                        <a href="index.php?vista=roles&rol=1" class="btn btn-sm btn-info">Asignar cargos</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- KPIs principales -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted small fw-semibold">Personas</span>
                        <span class="badge rounded-pill text-bg-primary bg-opacity-10 text-primary p-2"><i class="bx bx-group fs-5"></i></span>
                    </div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['personas'] ?></div>
                    <div class="small text-muted">
                        <span class="text-success fw-semibold"><?= (int) $resumen['personasActivas'] ?></span> activas ·
                        <span class="text-danger"><?= (int) $resumen['personasBaja'] ?></span> baja
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted small fw-semibold">Alumnos</span>
                        <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success p-2"><i class="bx bxs-graduation fs-5"></i></span>
                    </div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['alumnos'] ?></div>
                    <div class="small text-muted">En <strong><?= (int) $resumen['cursos'] ?></strong> cursos</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted small fw-semibold">Académico</span>
                        <span class="badge rounded-pill text-bg-info bg-opacity-10 text-info p-2"><i class="bx bx-book-bookmark fs-5"></i></span>
                    </div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['materias'] ?></div>
                    <div class="small text-muted">Materias · <strong><?= (int) $resumen['notas'] ?></strong> notas</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted small fw-semibold">Presencialidad</span>
                        <span class="badge rounded-pill text-bg-success bg-opacity-10 text-success p-2"><i class="bx bx-calendar-check fs-5"></i></span>
                    </div>
                    <div class="fs-3 fw-bold"><?= htmlspecialchars((string) $resumen['tasaPresencialidad'], ENT_QUOTES, 'UTF-8') ?>%</div>
                    <div class="small text-muted"><?= (int) $resumen['asistencias'] ?> registros</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 <?= $resumen['peticionesPendientes'] > 0 ? 'border-start border-warning border-4' : '' ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted small fw-semibold">Peticiones</span>
                        <span class="badge rounded-pill text-bg-warning bg-opacity-25 text-dark p-2"><i class="bx bx-envelope fs-5"></i></span>
                    </div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['peticionesPendientes'] ?></div>
                    <div class="small text-muted">Pendientes · <?= (int) $petEstados[1] ?> aprob.</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="text-muted small fw-semibold">Noticias</span>
                        <span class="badge rounded-pill text-bg-dark bg-opacity-10 text-dark p-2"><i class="bx bx-news fs-5"></i></span>
                    </div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['noticiasPublicadas'] ?></div>
                    <div class="small text-muted">Publicadas · <?= (int) $resumen['noticiasBorrador'] ?> borrador</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Analítica visual: Distribución por perfiles + Estado de peticiones y orientación -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <span class="fw-semibold"><i class="bx bx-pie-chart-alt-2 me-1 text-primary"></i>Distribución de cuentas por perfil</span>
                    <a href="index.php?vista=roles" class="btn btn-sm btn-outline-primary">Administrar roles</a>
                </div>
                <div class="card-body">
                    <?php if (empty($resumen['distribucion'])): ?>
                        <p class="text-muted text-center my-3">Sin perfiles cargados.</p>
                    <?php else:
                        $coloresBarra = ['bg-primary', 'bg-success', 'bg-info', 'bg-warning', 'bg-dark', 'bg-secondary'];
                        $idxColor     = 0;
                        foreach ($resumen['distribucion'] as $d):
                            $cant = (int) $d['cantidad'];
                            $pct  = round(($cant / $totalPerfiles) * 100);
                            $clsB = $coloresBarra[$idxColor % count($coloresBarra)];
                            $idxColor++;
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-medium"><?= htmlspecialchars(adminFormatearCargos((string) $d['cargos']), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-muted"><strong><?= $cant ?></strong> usuario(s) (<?= $pct ?>%)</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar <?= $clsB ?>" role="progressbar" style="width: <?= $pct ?>%;" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        <?php endforeach;
                    endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="row g-3 h-100">
                <!-- Resumen de peticiones -->
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                            <span class="fw-semibold"><i class="bx bx-task me-1 text-warning"></i>Estado de peticiones docentes</span>
                            <a href="index.php?vista=peticiones" class="btn btn-sm btn-outline-secondary">Ir a peticiones</a>
                        </div>
                        <div class="card-body">
                            <div class="row g-2 text-center">
                                <div class="col-3">
                                    <div class="p-2 rounded bg-warning bg-opacity-10">
                                        <div class="fs-4 fw-bold text-warning"><?= (int) $petEstados[0] ?></div>
                                        <div class="small text-muted">Pendientes</div>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 rounded bg-success bg-opacity-10">
                                        <div class="fs-4 fw-bold text-success"><?= (int) $petEstados[1] ?></div>
                                        <div class="small text-muted">Aprobadas</div>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 rounded bg-info bg-opacity-10">
                                        <div class="fs-4 fw-bold text-info"><?= (int) $petEstados[2] ?></div>
                                        <div class="small text-muted">Ejecutadas</div>
                                    </div>
                                </div>
                                <div class="col-3">
                                    <div class="p-2 rounded bg-danger bg-opacity-10">
                                        <div class="fs-4 fw-bold text-danger"><?= (int) $petEstados[3] ?></div>
                                        <div class="small text-muted">Rechazadas</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Matrícula por orientación -->
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                            <span class="fw-semibold"><i class="bx bx-bar-chart-alt-2 me-1 text-success"></i>Matrícula activa por orientación</span>
                            <a href="index.php?vista=inscripciones" class="btn btn-sm btn-outline-secondary">Inscripciones</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($resumen['matriculaPorOrientacion'])): ?>
                                <p class="text-muted small text-center mb-0">Sin alumnos asignados a cursos.</p>
                            <?php else:
                                foreach ($resumen['matriculaPorOrientacion'] as $or):
                                    $cantOr = (int) $or['cantidad'];
                                    $pctOr  = round(($cantOr / $totalAlumnosOr) * 100);
                                    ?>
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span><?= htmlspecialchars((string) $or['orientacion'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="fw-semibold"><?= $cantOr ?> alumno(s)</span>
                                        </div>
                                        <div class="progress" style="height: 7px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pctOr ?>%;"></div>
                                        </div>
                                    </div>
                                <?php endforeach;
                            endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fila inferior: Últimas peticiones + Últimas noticias + Accesos de gobierno -->
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <span class="fw-semibold"><i class="bx bx-time-five me-1 text-warning"></i>Últimas peticiones pendientes</span>
                    <a href="index.php?vista=peticiones&estado=0" class="btn btn-sm btn-outline-primary">Ver todas</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Solicitante</th>
                                    <th>Tipo</th>
                                    <th>Detalle</th>
                                    <th class="text-end">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($resumen['ultimasPeticiones'])): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="bx bx-check-circle text-success fs-4 d-block mb-1"></i>
                                            No hay peticiones pendientes por resolver.
                                        </td>
                                    </tr>
                                <?php else:
                                    foreach ($resumen['ultimasPeticiones'] as $pet):
                                        $solicitante = trim((string) ($pet['apellido'] ?? '') . ' ' . (string) ($pet['nombre'] ?? ''));
                                        if ($solicitante === '') {
                                            $solicitante = 'DNI ' . (int) $pet['dni'];
                                        }
                                        $tipoTexto = $tiposPeticion[(int) $pet['tipoSolicitud']] ?? 'Solicitud';
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><?= (int) $pet['id'] ?></td>
                                            <td class="small">
                                                <div><?= htmlspecialchars($solicitante, ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-muted"><?= htmlspecialchars((string) ($pet['fechaSolicitud'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td><span class="badge text-bg-secondary"><?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?></span></td>
                                            <td class="small"><?= htmlspecialchars(mb_strimwidth((string) ($pet['contenido'] ?? ''), 0, 75, '...'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="text-end">
                                                <a href="index.php?vista=peticiones&estado=0" class="btn btn-sm btn-primary">Gestionar</a>
                                            </td>
                                        </tr>
                                    <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <span class="fw-semibold"><i class="bx bx-news me-1 text-primary"></i>Tablón de noticias</span>
                    <a href="index.php?vista=noticias" class="btn btn-sm btn-primary">Abrir constructor</a>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (empty($resumen['ultimasNoticias'])): ?>
                        <div class="list-group-item text-center text-muted py-4">Sin comunicados publicados.</div>
                    <?php else:
                        foreach ($resumen['ultimasNoticias'] as $not):
                            $catInfo = $categoriasNot[$not['categoria']] ?? ['badge' => 'text-bg-secondary', 'icono' => 'bx-news'];
                            ?>
                            <a href="index.php?vista=noticias&editar=<?= (int) $not['id'] ?>" class="list-group-item list-group-item-action py-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge <?= htmlspecialchars($catInfo['badge'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $not['categoria'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="small text-muted">
                                        <?php if (!empty($not['destacada'])): ?>
                                            <i class="bx bxs-star text-warning me-1" title="Destacada"></i>
                                        <?php endif; ?>
                                        <?= !empty($not['publicada']) ? 'Publicada' : 'Borrador' ?>
                                    </span>
                                </div>
                                <div class="fw-semibold small text-dark"><?= htmlspecialchars((string) $not['titulo'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="small text-muted mt-1"><?= htmlspecialchars(date('d/m/Y', strtotime((string) $not['fecha_publicacion'])), ENT_QUOTES, 'UTF-8') ?></div>
                            </a>
                        <?php endforeach;
                    endif; ?>
                </div>
                <div class="card-footer bg-white border-top d-flex flex-wrap gap-2">
                    <a href="index.php?vista=personas" class="btn btn-sm btn-outline-dark flex-fill">
                        <i class="bx bx-group me-1"></i>Personas
                    </a>
                    <a href="index.php?vista=cursos_materias" class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bx bx-book me-1"></i>Cursos y Materias
                    </a>
                    <a href="index.php?vista=planta_docente" class="btn btn-sm btn-outline-secondary flex-fill">
                        <i class="bx bx-briefcase me-1"></i>Planta Docente
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
