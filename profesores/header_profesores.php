<?php
    $_SESSION['dniPersona'] = 22111333;
    if(isset($_SESSION['dniPersona'])){
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="slidebar">
        <!-- Logo -->
        <div class="logo-content">
            <div class="logo">
                <img src="../images/ui/escudo.png" class="logo-img">
            </div>
        </div>

        <!-- Menu hamburguesa -->
        <i class="bx bx-menu" id="btn"></i>


        <!-- Usuario -->
        <div class="usuario">
            <a href="dashboard_profesores.php"><!--si el usuario aprieta su foto de perfil, lo lleva al index(? -->
            <div class="profile-picture-container">
                <img src="../imagenes/user_profiles/default.jpg" alt="Foto de Perfil" class="pic">
            </div>
            </a>

            <div class="info-usuario">
                <div class="nombre-email">
                    <span class="nombre">profesor rodriguez</span>
                    <span class="email">profesor@gmail.com</span>
<!--                     <span class="email">Ultima conexion: 1111</span> -->
                </div>
                <a href="modificar_profresores.php">
                <i class='bx bx-dots-vertical-rounded'></i>
                </a>
            </div>
        </div>

        <!-- Boton para profesores-->
        <ul class="list-name">
            <li class="list-item">
                <a href="dashboard_profesores.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Inicio</span>
                </a>
            </li>

            <li class="list-item">
                <a href="materias_profesores.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Materias</span>
                </a>
            </li>
            
            <li class="list-item">
                <a href="instacia_evaluacion.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Instacia de evaluación</span>
                </a>
            </li>
            
            <li class="list-item">
                <a href="periodo/cierre_periodo.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Cierre de periodo</span>
                </a>
            </li>
                <!--<a href="cursos.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Cuerpo Academico</span>
                </a>-->
        </ul> 

<!--         <ul class="list-name">
            <li class="list-item">
                <a href="#">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Materias</span>
                </a>
            </li>
        </ul>  -->

        <!-- Dropdown -->


        
        <!-- Cambiar usuario -->
        <?php //if($_SESSION['cargoPersona'] == "5;6"){ ?>
        <ul class="list-logout">
            <li class="list-logout">
                <a href="../login/index.php">
                    <i class='bx bx-log-out'></i>
                    <span class="links-name">Cambiar Sesión a directivo</span>
                </a>
            </li>
        </ul> <?php //} ?>
        
        <?php //if($_SESSION['cargoPersona'] == "5;7"){ ?>
            <ul class="list-logout">
            <li class="list-logout">
                <a href="../login/index.php">
                    <i class='bx bx-log-out'></i>
                    <span class="links-name">Cambiar Sesión a directivo</span>
                </a>
            </li>
        </ul> <?php //} ?>

        <!-- Cerrar sesion -->
        <ul class="list-logout">
            <li class="list-logout">
                <a href="../login/index.php">
                    <i class='bx bx-log-out'></i>
                    <span class="links-name">Cerrar Sesión</span>
                </a>
            </li>
        </ul>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="../js/script.js"></script>
</body>
</html>

<?php
    }
    else{
        header('Location: ../login.php');
        exit();
    }
?>
