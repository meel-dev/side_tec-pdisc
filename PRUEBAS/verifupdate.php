<?php
    require('utilidades2.php');
    $password_ingresada = $_POST['pwd']; // Contraseña ingresada
    $DNI = $_POST['dni'];
    echo $DNI;
    $consulta =
    $conexion -> prepare("SELECT `password` FROM `personas` WHERE `dni`= ?");
    $consulta -> bind_param('i',$DNI);
    $consulta -> execute();
    $resultado = $consulta -> get_result();
    if($resultado -> num_rows > 0){
        $d = $resultado -> fetch_row();
        $hash_guardado = $d[0];
    }
    echo $password_ingresada."<br><br>".$hash_guardado;
    if (password_verify($password_ingresada, $hash_guardado)) {
        echo "Contraseña correcta.";
    } else {
        echo "Contraseña incorrecta.";
    }
?>
<a href="./"></a>