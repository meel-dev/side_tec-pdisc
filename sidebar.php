<?php
require_once('./srv/utilidades.php');

$logueado   = !empty($_SESSION['EXTRA']['Logueado']);
$multicargo = !empty($_SESSION['EXTRA']['MULTICARGO']);
$username   = (string) ($_SESSION['SESION']['USERNAME'] ?? '');
$cargo      = (int) ($_SESSION['SESION']['CARGO_ACTUAL'] ?? 0);
$nombre     = htmlspecialchars((string) ($_SESSION['ADICIONALES']['NOMBRE'] ?? ''), ENT_QUOTES, 'UTF-8');
$apellido   = htmlspecialchars((string) ($_SESSION['ADICIONALES']['APELLIDO'] ?? ''), ENT_QUOTES, 'UTF-8');
$fotoPerfil = './images/user_profiles/' . rawurlencode($username) . '_128px.webp';
?>
<aside class="sidebar">
    <!-- Logo -->
    <div class="logo-content">
        <div class="logo">
            <img src="./images/ui/escudo.png" alt="Escudo E.E.S.T. N°2" class="logo-img">
        </div>
    </div>

    <!-- Menú hamburguesa -->
    <i class="bx bx-menu" id="btn" role="button" aria-label="Expandir o contraer menú"></i>

    <!-- Botón de cambio de cargo (solo usuarios multicargo) -->
    <?php if ($logueado && $multicargo): ?>
        <div class="transfer">
            <a href="./srv/cambiar_cargo.php" title="Cambiar cargo">
                <i class="bx bx-transfer-alt"></i>
            </a>
        </div>
    <?php endif; ?>

    <!-- Perfil de usuario -->
    <div class="usuario">
        <?php if ($logueado): ?>
            <a href="perfil.php" class="profile-link" title="Ver perfil">
                <div class="profile-picture-container">
                    <img
                        src="<?= htmlspecialchars($fotoPerfil, ENT_QUOTES, 'UTF-8') ?>"
                        onerror="this.onerror=null; this.src='./images/user_profiles/default.jpg';"
                        alt="Foto de Perfil"
                        class="pic"
                    >
                </div>
            </a>
            <div class="info-usuario">
                <div class="nombre-apellido">
                    <span class="nombre"><?= $nombre ?></span>
                    <span class="apellido"><?= $apellido ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Botones por rol -->
    <div class="sidebar-menu">
        <?php
        if ($logueado) {
            $rutasBotones = [
                2 => './padres/botones.html',
                3 => './alumnos/botones.html',
                4 => './preceptores/botones.html',
                5 => './profesores/botones.html',
                6 => './directivos/botones.html',
                7 => './administradores/botones.html',
            ];

            if (isset($rutasBotones[$cargo]) && is_file($rutasBotones[$cargo])) {
                include($rutasBotones[$cargo]);
            }
        }
        ?>
    </div>

    <!-- Iniciar / Cerrar sesión -->
    <ul class="list-logger">
        <li>
            <?php if ($logueado): ?>
                <a href="./srv/cerrar_sesion.php">
                    <i class="bx bx-log-out"></i>
                    <span class="links-name">Cerrar sesión</span>
                </a>
            <?php else: ?>
                <a href="login.php">
                    <i class="bx bx-log-in"></i>
                    <span class="links-name">Iniciar sesión</span>
                </a>
            <?php endif; ?>
        </li>
    </ul>
</aside>