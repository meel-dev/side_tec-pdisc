<?php
declare(strict_types=1);

require_once(__DIR__ . '/funciones_administrador.php');

if (!adminTieneAcceso([7])) {
    echo '<div class="alert alert-danger mt-3" role="alert">Acceso denegado. Esta sección es exclusiva para administradores.</div>';
    return;
}

$etiquetasRoles = adminEtiquetasRoles();
$alerta         = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = trim((string) ($_POST['accion'] ?? ''));

    if ($accion === 'actualizar_roles') {
        $dni         = (int) ($_POST['dni'] ?? 0);
        $cargosInput = isset($_POST['cargos']) && is_array($_POST['cargos']) ? $_POST['cargos'] : ['1'];

        if ($dni <= 0) {
            $alerta = ['tipo' => 'danger', 'mensaje' => 'DNI inválido para actualizar roles.'];
        } else {
            $cargosStr = adminNormalizarCargos($cargosInput, true);

            $conexion->begin_transaction();
            try {
                $stmtDel = $conexion->prepare('DELETE FROM perfil WHERE dni = ?');
                $stmtDel->bind_param('i', $dni);
                $stmtDel->execute();
                $stmtDel->close();

                $stmtIns = $conexion->prepare('INSERT INTO perfil (dni, cargos) VALUES (?, ?)');
                $stmtIns->bind_param('is', $dni, $cargosStr);
                $stmtIns->execute();
                $stmtIns->close();

                $conexion->commit();
                $alerta = [
                    'tipo'    => 'success',
                    'mensaje' => "Cargos actualizados para DNI {$dni}: " . adminFormatearCargos($cargosStr) . '.',
                ];
            } catch (Throwable $e) {
                $conexion->rollback();
                $alerta = ['tipo' => 'danger', 'mensaje' => 'Error al actualizar cargos: ' . $e->getMessage()];
            }
        }
    } elseif ($accion === 'resetear_password') {
        $dni       = (int) ($_POST['dni'] ?? 0);
        $usarDni   = !empty($_POST['usar_dni']);
        $nuevaPass = $usarDni ? (string) $dni : (string) ($_POST['nueva_password'] ?? '');
        $resReset  = adminResetearPassword($conexion, $dni, $nuevaPass);
        $alerta    = ['tipo' => $resReset['tipo'], 'mensaje' => $resReset['mensaje']];
    }
}

$filtroRol = isset($_GET['rol']) ? trim((string) $_GET['rol']) : 'todos';
$busqueda  = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

$sql = '
    SELECT p.dni,
           p.nombre,
           p.apellido,
           p.baja,
           COALESCE(MAX(pf.cargos), "1") AS cargos
    FROM personas p
    LEFT JOIN perfil pf ON pf.dni = p.dni
    WHERE 1 = 1
';

$tipos  = '';
$params = [];

if ($filtroRol !== 'todos' && isset($etiquetasRoles[$filtroRol])) {
    $sql     .= ' AND CONCAT(";", COALESCE(pf.cargos, "1"), ";") LIKE ?';
    $tipos   .= 's';
    $params[] = '%;' . $filtroRol . ';%';
}

if ($busqueda !== '') {
    $like     = '%' . $busqueda . '%';
    $sql     .= ' AND (CAST(p.dni AS CHAR) LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ?)';
    $tipos   .= 'sss';
    array_push($params, $like, $like, $like);
}

$sql .= ' GROUP BY p.dni ORDER BY CASE WHEN TRIM(COALESCE(MAX(pf.cargos), "1")) = "1" THEN 0 ELSE 1 END ASC, p.apellido ASC, p.nombre ASC';

$usuarios = [];
$stmt     = $conexion->prepare($sql);
if ($stmt) {
    if ($tipos !== '') {
        $stmt->bind_param($tipos, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        $usuarios = $res->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
}

$actionUrl = 'index.php?vista=roles&rol=' . urlencode($filtroRol) . '&q=' . urlencode($busqueda);
?>

<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h2 class="mb-0 text-start">Gestión de Roles, Multicargo y Contraseñas</h2>
            <p class="text-muted small mb-0">Asigná uno o múltiples cargos en <code>perfil</code> (ej. <code>7;5</code> o <code>6;5</code>) y gestioná el reseteo de accesos.</p>
        </div>
        <a href="index.php?vista=inicio" class="btn btn-sm btn-outline-secondary">
            <i class="bx bx-arrow-back me-1"></i>Volver al panel
        </a>
    </div>

    <?php if ($alerta !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($alerta['tipo'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alerta['mensaje'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="index.php" class="row g-2 align-items-center">
                <input type="hidden" name="vista" value="roles">

                <div class="col-md-4">
                    <select name="rol" class="form-select form-select-sm" aria-label="Filtrar por rol">
                        <option value="todos" <?= $filtroRol === 'todos' ? 'selected' : '' ?>>Todos los roles</option>
                        <?php foreach ($etiquetasRoles as $cod => $nombreRol):
                            $codStr = (string) $cod;
                            ?>
                            <option value="<?= htmlspecialchars($codStr, ENT_QUOTES, 'UTF-8') ?>" <?= $filtroRol === $codStr ? 'selected' : '' ?>>
                                <?= htmlspecialchars($nombreRol, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <input
                        type="search"
                        name="q"
                        class="form-control form-control-sm"
                        placeholder="Buscar por DNI, nombre o apellido..."
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filtrar</button>
                    <?php if ($filtroRol !== 'todos' || $busqueda !== ''): ?>
                        <a href="index.php?vista=roles" class="btn btn-sm btn-outline-secondary" title="Limpiar filtros">
                            <i class="bx bx-x"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive card shadow-sm">
        <table class="table table-striped table-hover mb-0 align-middle">
            <thead class="table-dark">
                <tr>
                    <th scope="col">DNI</th>
                    <th scope="col">Usuario</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Cargos asignados (Multicargo)</th>
                    <th scope="col" class="text-end">Seguridad</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($usuarios)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No se encontraron usuarios.</td>
                    </tr>
                <?php else:
                    foreach ($usuarios as $u):
                        $dniU         = (int) $u['dni'];
                        $nombreU      = trim((string) $u['apellido'] . ', ' . (string) $u['nombre'], ', ');
                        $estaDeBaja   = !empty($u['baja']);
                        $cargosActual = array_filter(array_map('trim', explode(';', (string) $u['cargos'])));
                        $esMulticargo = count($cargosActual) > 1;
                        ?>
                        <tr>
                            <td class="fw-semibold text-nowrap">
                                <?= $dniU ?>
                                <?php if ($esMulticargo): ?>
                                    <div><span class="badge text-bg-info">Multicargo</span></div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($nombreU, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge <?= $estaDeBaja ? 'text-bg-danger' : 'text-bg-success' ?>">
                                    <?= $estaDeBaja ? 'Baja' : 'Activo' ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" class="d-flex flex-wrap align-items-center gap-2">
                                    <input type="hidden" name="accion" value="actualizar_roles">
                                    <input type="hidden" name="dni" value="<?= $dniU ?>">
                                    <?php foreach ($etiquetasRoles as $codR => $labelR):
                                        $codRStr = (string) $codR;
                                        $checked = in_array($codRStr, $cargosActual, true);
                                        $chkId   = 'rol_' . $dniU . '_' . $codRStr;
                                        ?>
                                        <div class="form-check form-check-inline mb-0">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="cargos[]"
                                                value="<?= htmlspecialchars($codRStr, ENT_QUOTES, 'UTF-8') ?>"
                                                id="<?= htmlspecialchars($chkId, ENT_QUOTES, 'UTF-8') ?>"
                                                <?= $checked ? 'checked' : '' ?>
                                            >
                                            <label class="form-check-label small" for="<?= htmlspecialchars($chkId, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($labelR, ENT_QUOTES, 'UTF-8') ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                    <button type="submit" class="btn btn-sm btn-primary ms-auto">
                                        <i class="bx bx-save me-1"></i>Guardar
                                    </button>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-warning js-btn-reset-pwd"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalResetPassword"
                                    data-dni="<?= $dniU ?>"
                                    data-nombre="<?= htmlspecialchars($nombreU, ENT_QUOTES, 'UTF-8') ?>"
                                    title="Resetear contraseña"
                                >
                                    <i class="bx bx-key me-1"></i>Clave
                                </button>
                            </td>
                        </tr>
                    <?php endforeach;
                endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal para resetear contraseña -->
<div class="modal fade" id="modalResetPassword" tabindex="-1" aria-labelledby="modalResetPasswordLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="accion" value="resetear_password">
                <input type="hidden" name="dni" id="reset_dni" value="">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalResetPasswordLabel">
                        <i class="bx bx-key me-1"></i>Resetear contraseña
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Usuario: <strong id="reset_nombre"></strong> (DNI <span id="reset_dni_texto"></span>)
                    </p>

                    <div class="mb-3">
                        <label for="reset_nueva_password" class="form-label">Nueva contraseña temporal</label>
                        <input
                            type="password"
                            class="form-control"
                            id="reset_nueva_password"
                            name="nueva_password"
                            minlength="4"
                            maxlength="64"
                            placeholder="Mínimo 4 caracteres"
                        >
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="reset_usar_dni" name="usar_dni">
                        <label class="form-check-label small" for="reset_usar_dni">
                            Usar el DNI del usuario como contraseña temporal
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-sm btn-warning">
                        <i class="bx bx-check me-1"></i>Actualizar contraseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const botones = document.querySelectorAll('.js-btn-reset-pwd');
    const inputDni = document.getElementById('reset_dni');
    const textoDni = document.getElementById('reset_dni_texto');
    const textoNombre = document.getElementById('reset_nombre');
    const inputPwd = document.getElementById('reset_nueva_password');
    const checkDni = document.getElementById('reset_usar_dni');

    botones.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (inputDni) inputDni.value = btn.dataset.dni || '';
            if (textoDni) textoDni.textContent = btn.dataset.dni || '';
            if (textoNombre) textoNombre.textContent = btn.dataset.nombre || '';
            if (inputPwd) {
                inputPwd.value = '';
                inputPwd.disabled = false;
                inputPwd.required = true;
            }
            if (checkDni) checkDni.checked = false;
        });
    });

    if (checkDni && inputPwd) {
        checkDni.addEventListener('change', () => {
            inputPwd.disabled = checkDni.checked;
            inputPwd.required = !checkDni.checked;
            if (checkDni.checked) {
                inputPwd.value = '';
            }
        });
    }
})();
</script>
