<?php
    require_once('./srv/utilidades.php');

    // ID del alumno que deseas obtener
    $alumno_id = 47017573;

    // Consulta SQL para obtener los datos del alumno
    $consulta = $conexion->prepare("SELECT nombre, apellido FROM personas WHERE dni = ?");
    $consulta->bind_param("i", $alumno_id);
    $consulta->execute();
    $resultado = $consulta->get_result();

    if ($resultado->num_rows > 0) {
        $user = $resultado->fetch_assoc();
    } else {
        echo "No se encontraron datos.";
        exit;
    }
    $resultado -> free_result();
    $consulta -> close();
?>
<html lang="es">
<head>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="./css/styles.css">
</head>
<body>
    <div class="sidebar">
        <!-- Logo -->
        <div class="logo-content">
            <div class="logo">
                <img src="./images/ui/escudo.png" class="logo-img">
            </div>
        </div>

        <!-- Menu hamburguesa -->
        <i class="bx bx-menu" id="btn"></i>


        <!-- Usuario -->
        <div class="usuario">
            <a href="dashboard_alumno.php">
                <div class="profile-picture-container">
                    <img src="./images/user_profiles/<?php echo($_SESSION['SESION']['USERNAME']);?>_128px.webp" onerror="this.onerror=null; this.src='./images/user_profiles/default.jpg'"alt="Foto de Perfil" class="pic">
                </div>
            </a>

            <div class="info-usuario">
                <div class="nombre-apellido">
                    <span class="nombre"><?php echo htmlspecialchars($user['nombre'])?></span>
                    <span class="apellido"><?php echo htmlspecialchars($user['apellido']); ?></span>
                </div>
            </div>
        </div>

        <!-- Boton -->
        <ul class="list-name">
            <li class="list-item">
                <a href="info_alumno.php" data-bs-toggle="tooltip" title="Informacion">
                <i class='bx bx-library' ></i>
                <span class="links-name">Informacion</span>
                </a>
            </li>
        </ul>  

        <!-- Cerrar sesion -->
        <ul class="list-logout">
            <li class="list-logout">
                <a href="index.php">
                    <i class='bx bx-log-out'></i>
                    <span class="links-name">Cerrar Sesion</span>
                </a>
            </li>
        </ul>

    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="./public/js/script_2.js"></script>
</body>
</html>
