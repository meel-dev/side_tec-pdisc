<?php
    require_once('./srv/utilidades.php');
?>
<div class="sidebar">
    <!-- Logo -->
    <div class="logo-content">
        <div class="logo">
            <img src="./images/ui/escudo.png" class="logo-img">
        </div>
    </div>

    <!-- Menu hamburguesa -->
    <i class="bx bx-menu" id="btn"></i>
    <!-- Botonsito para modificar -->
    <?php
        if(isset($_SESSION['EXTRA']['MULTICARGO'])){
            echo('
                <div class="transfer">
                    <a href="./srv/cambiar_cargo.php">
                        <i class="bx bx-transfer-alt"></i>
                    </a>
                </div>
            ');
        }
    ?>
    <!-- Usuario -->
    <div class="usuario">
        <?php if($_SESSION['EXTRA']['Logueado'] == TRUE){
            $imagen = '<a href="perfil.php"><img src="./images/user_profiles/'.$_SESSION['SESION']['USERNAME'].'_128px.webp" onerror="this.onerror=null; this.src="/images/user_profiles/default.jpg" alt="Foto de Perfil" class="pic"></a>';
            echo('
            <a href="perfil.php">
                <div class="profile-picture-container">
                    '.$imagen.'
                </div>
            </a>
            ');
        }
        ?>
        

        <div class="info-usuario">
            <div class="nombre-apellido">
                <span class="nombre"><?php if(isset($_SESSION['ADICIONALES']['NOMBRE'])){echo $_SESSION['ADICIONALES']['NOMBRE'];}?></span>
                <span class="apellido"><?php if(isset($_SESSION['ADICIONALES']['APELLIDO'])){echo $_SESSION['ADICIONALES']['APELLIDO'];}?></span>
            </div>
        </div>
    </div>

    <!-- Botones -->
    <?php
        if(isset($_SESSION['SESION'])){
            switch($_SESSION['SESION']['CARGO_ACTUAL']){
                case 2:
                    include('./padres/botones.html');
                    break;
                case 3:
                    include('./alumnos/botones.html');
                    break;
                case 4:
                    include('./preceptores/botones.html');
                    break;
                case 5:
                    include('./profesores/botones.html');
                    break;
                case 6:
                    include('./directivos/botones.html');
                    break;
                case 7:
                    include('./administradores/botones.html');
                    break;
            }
        }
    ?>

    <!-- Cerrar sesion -->
    <?php if($_SESSION['EXTRA']['Logueado'] == TRUE){
        echo('
        <ul class="list-logger">
            <li class="list-logger">
                <a href="./srv/cerrar_sesion.php">
                    <i class="bx bx-log-out"></i>
                    <span class="links-name">Cerrar Sesion</span>
                </a>
            </li>
        </ul>
        ');
    }
    else{
        echo('
        <ul class="list-logger">
            <li class="list-logger">
                <a href="login.php">
                    <i class="bx bx-log-in" style="color:#ffffff"></i>
                    <span class="links-name">Iniciar sesion</span>
                </a>
            </li>
        </ul>
        ');
    }
    ?>

</div>
