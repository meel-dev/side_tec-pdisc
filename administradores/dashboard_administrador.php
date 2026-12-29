<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_administrador.php');

if (!adminTieneAcceso([7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para administradores.</div>';
    return;
}

$resumen       = adminObtenerResumen($conexion);
$tiposPeticion = adminTiposPeticion();
?>

<div class="py-2">
    <h2 class="mb-2">Panel de Administración</h2>
    <p class="text-center text-muted mb-4">Resumen general de la institución, peticiones pendientes y accesos rápidos de gestión.</p>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-2">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Personas</div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['personas'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Alumnos</div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['alumnos'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Cursos</div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['cursos'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Materias</div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['materias'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Notas</div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['notas'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-muted small">Asistencias</div>
                    <div class="fs-3 fw-bold"><?= (int) $resumen['asistencias'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($resumen['peticionesPendientes'] > 0 || $resumen['invitadosPendientes'] > 0): ?>
        <div class="row g-3 mb-4">
            <?php if ($resumen['peticionesPendientes'] > 0): ?>
                <div class="col-md-6">
                    <div class="alert alert-warning d-flex justify-content-between align-items-center mb-0 shadow-sm" role="alert">
                        <div>
                            <i class="bx bx-envelope me-1"></i>
                            Tenés <strong><?= (int) $resumen['peticionesPendientes'] ?></strong> petición(es) pendiente(s) de revisión.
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

    <div class="row g-3 mb-4">
        <div class="col-md-7">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light fw-semibold">Distribución de cuentas por perfil</div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Perfil / Cargos</th>
                                <th class="text-end">Usuarios</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($resumen['distribucion'])): ?>
                                <tr><td colspan="2" class="text-center text-muted py-3">Sin perfiles cargados.</td></tr>
                            <?php else:
                                foreach ($resumen['distribucion'] as $d): ?>
                                    <tr>
                                        <td><?= htmlspecialchars(adminFormatearCargos((string) $d['cargos']), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end fw-semibold"><?= (int) $d['cantidad'] ?></td>
                                    </tr>
                                <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light fw-semibold">Accesos rápidos</div>
                <div class="card-body d-grid gap-2">
                    <a href="index.php?vista=peticiones" class="btn btn-primary d-flex justify-content-between align-items-center">
                        <span><i class="bx bx-envelope me-1"></i>Gestionar peticiones</span>
                        <span class="badge text-bg-light"><?= (int) $resumen['peticionesPendientes'] ?></span>
                    </a>
                    <a href="index.php?vista=roles" class="btn btn-outline-primary d-flex justify-content-between align-items-center">
                        <span><i class="bx bx-shield-quarter me-1"></i>Gestionar roles</span>
                        <span class="badge text-bg-info"><?= (int) $resumen['invitadosPendientes'] ?></span>
                    </a>
                    <a href="index.php?vista=personas" class="btn btn-outline-dark d-flex justify-content-between align-items-center">
                        <span><i class="bx bx-group me-1"></i>Gestionar personas</span>
                        <span class="badge text-bg-secondary"><?= (int) $resumen['personas'] ?></span>
                    </a>
                    <a href="index.php?vista=noticias" class="btn btn-outline-secondary text-start">
                        <i class="bx bx-news me-1"></i>Ver noticias institucionales
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Últimas peticiones pendientes</span>
            <a href="index.php?vista=peticiones" class="btn btn-sm btn-outline-primary">Ver todas</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Solicitante</th>
                            <th>Tipo</th>
                            <th>Materia</th>
                            <th>Detalle</th>
                            <th>Fecha</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($resumen['ultimasPeticiones'])): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">No hay peticiones pendientes por resolver.</td>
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
                                    <td><?= (int) $pet['id'] ?></td>
                                    <td><?= htmlspecialchars($solicitante, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="badge text-bg-secondary"><?= htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars((string) ($pet['nombreMateria'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small"><?= htmlspecialchars((string) ($pet['contenido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-nowrap"><?= htmlspecialchars((string) ($pet['fechaSolicitud'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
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
