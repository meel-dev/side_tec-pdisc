<?php
    require_once('./srv/utilidades.php');

    // ID del alumno que deseas obtener
    $alumno_id = 47017573;

    // Consulta SQL para obtener los datos del alumno
    $stmt = $conexion->prepare("SELECT nombre, apellido FROM personas WHERE dni = ?");
    $stmt->bind_param("i", $alumno_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
    } else {
        echo "No se encontraron datos.";
        exit;
    }
    $result -> free_result();
    $stmt->close();
?>

<html lang="es">
<head>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="./public/css/styles.css">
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
        <!-- Botonsito para modificar -->
        <div class="transfer">
            <a href="#" data-bs-toggle="modal" data-bs-target="#editarPerfilModal">
                <i class='bx bx-dots-vertical-rounded'></i>
            </a>
        </div>



        <!-- Usuario -->
        <div class="usuario">
            <a href="dashboard_alumno.php">
                <div class="profile-picture-container">
                    <img src="./images/user_profiles/<?php echo($_SESSION['SESION']['USERNAME']);?>_128px.webp" onerror="this.onerror=null; this.src='./images/user_profiles/default.jpg'" alt="Foto de Perfil" class="pic">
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

                <!-- Boton -->
        <ul class="list-name">
            <li class="list-item">
                <a href="info_alumno.php" data-bs-toggle="tooltip" title="Datos Personales">
                <i class='bx bx-library' ></i>
                <span class="links-name">Datos Personales</span>
                </a>
            </li>
        </ul>  

        <!-- Contacto -->
<!--         <ul class="list-name">
            <li class="list-item">
            <a href="#" data-bs-toggle="modal" data-bs-target="#contacto">
                <i class='bx bxs-contact'></i>
                <span class="links-name">Contacto</span>
                </a>
            </li>
        </ul>  -->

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


<!-- <div class="modal fade" id="contacto" tabindex="-1" aria-labelledby="contacto" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contacto">Contacto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
            <ul class="list-name">
            <li class="list-item">
                <a href="info_alumno.php" data-bs-toggle="tooltip" title="Informacion">
                <i class='bx bx-library' ></i>
                <span class="links-name">Informacion</span>
                </a>
            </li>
        </ul> 
            </div>
        </div>
    </div>
</div> -->


<!-- MODIFICAR -->
<div class="modal fade" id="editarPerfilModal" tabindex="-1" aria-labelledby="editarPerfilModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editarPerfilModalLabel">Editar Perfil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="guardar_datos.php" method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" value="Juan" required>
                            </div>
                            <div class="mb-3">
                                <label for="apellido" class="form-label">Apellido</label>
                                <input type="text" class="form-control" id="apellido" name="apellido" value="Pérez" required>
                            </div>
                            <div class="mb-3">
                                <label for="telefono" class="form-label">Teléfono</label>
                                <input type="text" class="form-control" id="telefono" name="telefono" value="123456789" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="juan.perez@example.com" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="fecha_nacimiento" class="form-label">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento" required>
                            </div>
                            <div class="mb-3">
                                <label for="numero_calle" class="form-label">Número de Calle</label>
                                <input type="text" class="form-control" id="numero_calle" name="numero_calle">
                            </div>
                            <div class="mb-3">
                                <label for="nombre_calle" class="form-label">Nombre de Calle</label>
                                <input type="text" class="form-control" id="nombre_calle" name="nombre_calle">
                            </div>
                            <div class="mb-3">
                                <label for="localidad" class="form-label">Localidad</label>
                                <input type="text" class="form-control" id="localidad" name="localidad">
                            </div>
                            <div class="mb-3">
                                <label for="foto_perfil" class="form-label">Foto de Perfil</label>
                                <input type="file" class="form-control" id="foto_perfil" name="foto_perfil">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </form>
            </div>
        </div>
    </div>
</div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="./public/js/script_2.js"></script>
</body>
</html>
