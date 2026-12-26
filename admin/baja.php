<?php
    session_start();
    require "../Conexion.php";
    $con = mysqli_connect($host,$user,$pwd,$bd) or die ("ERROR DE CONEXION"); //establece conexion con la base de datos
    
    
    if ($_SERVER['REQUEST_METHOD']==='POST'){
        $stmt=$con->prepare(
            "UPDATE usuarios SET Baja = ?, Obs_baja = ? WHERE DNI = ?"
            );
        $stmt->bind_param("isi",$_POST['baja'],$_POST['observacion'],$_POST['dni']);
        $stmt->execute();    
        header("location: index.php");
        exit();
    }
    $query = "SELECT usuarios.DNI, datos_personales.Nombre FROM usuarios, datos_personales WHERE usuarios.DNI=datos_personales.DNI_user"; //trae todos los datos de los usuarios
    $resultado=mysqli_query($con,$query) or die ("error de consulta");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Baja de Usuarios</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Baja de Usuarios</div>
    
    <div class="form-container">
        <form method="POST" action="">
            <label>Usuario:</label>
            <select name="dni" required>
                <?php 
                while($fila=mysqli_fetch_array($resultado)){ ?>
                    <option value="<?php echo $fila['DNI'] ?>">
                        <?php echo "$fila[DNI] - $fila[Nombre]"; ?>
                    </option>
                <?php } ?>
            </select>

            <label>Estado:</label>
            <select name="baja" required>
                <option value="1">Baja</option>
                <option value="0">Activo</option>
            </select>

            <label>Observación:</label>
            <input type="text" name="observacion" placeholder="Observación">

            <input type="submit" value="Guardar">
            <a href="index.php" class="back-button"><button type="button">← Volver</button></a>
        </form>
    </div> 
</body>
</html>
