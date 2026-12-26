<?php
    session_start();
    require "../Conexion.php";
    $con = mysqli_connect($host,$user,$pwd,$bd) or die ("ERROR DE CONEXION"); //establece conexion con la base de datos
    $con->begin_transaction();
    try {
        //INSERTAR EN USUARIOS
        $stmt =$con->prepare("UPDATE `datos_personales` SET `DNI_user`=?, Nombre = ? , Apellido = ? , Fecha_nacimiento = ? ,Localidad = ?, Calle =?, Numero = ?, Telefono = ?  WHERE DNI_user=?");
        $stmt->bind_param("isssssiii",$_POST ['dni'],$_POST ['nombre'],$_POST ['apellido'],$_POST ['Fecha_nac'],$_POST ['localidad'],$_POST ['calle'],$_POST ['numero'],$_POST ['telefono'],$_POST ['dni']);
        $stmt->execute();
        
        //INSERTAR EN DATOS PERSONALES
        $stmt =$con->prepare("UPDATE `usuarios` SET `DNI`=?, Contraseña = ? , Permiso = ?  WHERE DNI=?");
        $stmt->bind_param("iiii",$_POST ['dni'],$_POST ['contra'],$_POST ['perfil'],$_POST ['dni']);
        $stmt->execute();

        $con->commit();
        header("Location: index.php");
        exit(); 
    }catch (Exception $e) {
        $con->rollback();
        echo "Error en la modificación de usuario: " . $e->getMessage();
    }
    
    echo "Datos actualizados";
    header("location: index.php");
    exit();
?>