<?php    
    $_SESSION['cargoPersona'] = '7;5';
    $_SESSION['dniPersona'] = 44555666; // Angelico

    if(isset($_SESSION['dniPersona']) && ($_SESSION['cargoPersona'] = "7") || ($_SESSION['cargoPersona'] = "7;5") || ($_SESSION['cargoPersona'] = "7;6")){
?>

<head>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="./styles.css">
</head>

<body>
    <div class="slidebar">
        <!-- Logo -->
<!--         <div class="logo-content">
            <div class="logo">
                <img src="../images/ui/escudo.png" class="logo-img">
            </div>
        </div> -->

        <!-- Menu hamburguesa -->
        <i class="bx bx-menu" id="btn"></i>

        <!-- Usuario -->
        <div class="usuario">
            <a href="dashboard_directivo.php">
            <div class="profile-picture-container">
                <img src="../images/user_profiles/default.jpg" alt="Foto de Perfil" class="pic">
            </div>
            </a>

            <div class="info-usuario">
                <div class="nombre-email">
                    <span class="nombre">Director rodriguez</span>
                    <span class="email">administrador@gmail.com</span>
<!--                     <span class="email">Ultima conexion: 1111</span> -->
                </div>
                <a href="modificar_profesores.php">
                <i class='bx bx-dots-vertical-rounded'></i>
                </a>
            </div>
        </div>

        <!-- Botones -->
        <ul class="list-name">
            <li class="list-item">
                <a href="crear_user.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Crear usuario</span>
                </a>
            </li>
            
            <li class="list-item">
                <a href="lista_cuerpo_educativo.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Cuerpo educativo</span>
                </a>
            </li>

            <!-- Dropdown -->
<!--              <div class="dropdown">
                <div id="accordion">
                    <div class="card">
                        <div class="card-header" id="headingOne">
                            <h5 class="mb-0">
                                <button class="btn btn-link collapsed" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                                    <i class='bx bxl-postgresql'></i>
                                    <span class="links-name">Reportes</span>
                                </button>
                            </h5>
                        </div>

                        <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-bs-parent="#accordion">
                            <div class="card-body">
                                <a href="reportes_administrador.php">Reportes</a>
                            </div>
                        </div>

                        <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-bs-parent="#accordion">
                            <div class="card-body">
                                <a href="actas_administrador.php">Actas</a>
                            </div>
                        </div>

                        <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-bs-parent="#accordion">
                            <div class="card-body">
                                <a href="peticiones_administrador.php">Peticiones</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div> 
            
            <li class="list-item">
                <a href="seteo_planilla.php">
                    <i class='bx bxl-postgresql'></i>
                    <span class="links-name">Seteo de planilla</span>
                </a>
            </li>
        </ul> -->

        

        <ul class="list-logout">
            <!-- Cambiar de cuenta -->
            <?php
                if($_SESSION['cargoPersona'] == '7;5'){?>
                    <li class="list-logout">
                        <a href="dashboard_profesores.php">
                            <i class='bx bxl-postgresql'></i>
                            <span class="links-name">Cambiar a: Profesor</span>
                        </a>
                    </li>
            <?php } ?>
            <?php
                if($_SESSION['cargoPersona'] == "7;6"){?>
                    <li class="list-item">
                        <a href="dashboard_directivo.php">
                            <i class='bx bxl-postgresql'></i>
                            <span class="links-name">Cambiar a: Directivo</span>
                        </a>
                    </li>
            <?php } ?>

            <!-- Cerrar sesión -->
            <li class="list-logout">
                <a href="index.php">
                    <i class='bx bx-log-out'></i>
                    <span class="links-name">Cerrar Sesión</span>
                </a>
            </li>
        </ul>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="../js/script.js"></script>
</body>


<?php

    }
    else{
        header('Location: ../login.php');
        exit();
    }
?>
