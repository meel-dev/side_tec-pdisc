<?php
    session_start();
    require "../Conexion.php";
    $con = mysqli_connect($host,$user,$pwd,$bd) or die ("ERROR DE CONEXION"); //establece conexion con la base de datos
    $user_array=NULL;

    if ($_SERVER['REQUEST_METHOD']==='POST'){
        $stmt=$con->prepare(
            "SELECT usuarios.DNI,usuarios.Contrasena,usuarios.Permiso,datos_personales.Nombre,datos_personales.Apellido,datos_personales.Fecha_nacimiento,datos_personales.Localidad,datos_personales.Calle,datos_personales.Numero,datos_personales.Telefono FROM usuarios,datos_personales WHERE usuarios.DNI=datos_personales.DNI_user AND usuarios.DNI=?"
            );
        $stmt->bind_param("i",$_POST['dni']);
        $stmt->execute();
        $resultado= $stmt->get_result();
        
        if($resultado->num_rows>0){
            $user_array=$resultado->fetch_assoc();
        }
    }
    $query = "SELECT usuarios.DNI, datos_personales.Nombre FROM usuarios, datos_personales WHERE usuarios.DNI=datos_personales.DNI_user"; //trae todos los datos de los usuarios
    $resultado2=mysqli_query($con,$query) or die ("error de consulta");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Modificación de Usuarios</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Modificación de Usuarios</div>
    
    <div class="form-container">
        <form method="POST" action="">
            <select name="dni">
                <?php 
                while($fila=mysqli_fetch_array($resultado2)){ ?>
                    <option value="<?php echo "$fila[DNI]"?>"> <?php echo "$fila[DNI] - $fila[Nombre]"; ?></option>
                
            <?php }
                ?>
            </select><br>
            <input type="submit"> 
            <button>
                <a href="index.php"> Volver</a>
            </button>
        </form> 
        <?php

        if($user_array){?>
            <form method= "POST" action= "mod-2.php">
                <input type="hidden" name="dni" value="<?php echo $user_array['DNI']; ?>" required><br>
                Contaseña: <input type="password" name="contra" value="<?php echo $user_array['Contrasena'] ?>" required><br> 
                Perfil: 
                <select name="perfil" required>
                    <option value="1">Administrador</option>
                    <option value="2">Profesor</option>
                    <option value="3">Alumno</option>
                </select> <br><br>
                Nombre: <input type="text" name="nombre" value="<?php echo $user_array['Nombre'] ?>" required><br>
                Apellido:<input type="text" name="apellido" value="<?php echo $user_array['Apellido'] ?>" required> <br>
                Fecha de nacimiento:<input type="date" name="fecha_nac" value="<?php echo $user_array['Fecha_nacimiento'] ?>" required> <br>
                Localidad: <input type="text" name="localidad" value="<?php echo $user_array['Localidad'] ?>" required><br>
                Calle:<input type="text" name="calle" value="<?php echo $user_array['Calle'] ?>" required><br>
                Numero:<input type="number" name="numero" value="<?php echo $user_array['Numero'] ?>" required min="3"><br>
                Telefono:<input type="number" name="telefono" value="<?php echo $user_array['Telefono'] ?>" required min="10"><br>
                
                <input type="submit" name="modificar" value="Modificar Usuario">

            </form>
        <?php }
        ?>
    </div>
    
</body>
</html>