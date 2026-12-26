<?php
    session_start();
    require "../Conexion.php";
    $con = mysqli_connect($host,$user,$pwd,$bd) or die ("ERROR DE CONEXION"); //establece conexion con la base de datos
    $query = "SELECT usuarios.DNI,usuarios.Contrasena,usuarios.Permiso,datos_personales.Nombre,datos_personales.Apellido,datos_personales.Fecha_nacimiento,datos_personales.Localidad,datos_personales.Calle,datos_personales.Numero,datos_personales.Telefono, usuarios.Baja,usuarios.Obs_baja FROM usuarios,datos_personales WHERE usuarios.DNI=datos_personales.DNI_user"; //trae todos los datos de los usuarios
    $resultado = mysqli_query($con, $query) or die("error de consulta");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ver Usuarios</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Ver Usuarios</div>

    <div class="container-view">

        <form method="POST" action="">
            <table>
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Contraseña</th>
                        <th>Perfil</th>
                        <th>Nombre</th>
                        <th>Apellido</th>
                        <th>Fecha de Nacimiento</th>
                        <th>Localidad</th>
                        <th>Calle</th>
                        <th>Numero</th>
                        <th>Teléfono</th>
                        <th>Baja</th>
                        <th>Obser. Baja</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($fila = mysqli_fetch_array($resultado)) { ?>
                        <tr>
                            <td><?php echo $fila['DNI']; ?></td>
                            <td><?php echo $fila['Contrasena']; ?></td>
                            <td><?php echo $fila['Permiso']; ?></td>
                            <td><?php echo $fila['Nombre']; ?></td>
                            <td><?php echo $fila['Apellido']; ?></td>
                            <td><?php echo $fila['Fecha_nacimiento']; ?></td>
                            <td><?php echo $fila['Localidad']; ?></td>
                            <td><?php echo $fila['Calle']; ?></td>
                            <td><?php echo $fila['Numero']; ?></td>
                            <td><?php echo $fila['Telefono']; ?></td>
                            <td><?php echo $fila['Baja']; ?></td>
                            <td><?php echo $fila['Obs_baja']; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <br>
            <a href="index.php" class="back-button"><button type="button">← Volver</button></a>

        </form>
    </div>
</body>
</html>
