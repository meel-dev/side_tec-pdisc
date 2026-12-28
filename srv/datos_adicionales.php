<?php
    session_start();
    require('utilidades.php');
    // require('session_check.php');

$consulta_datosAdicionales = 
$conexion -> prepare("SELECT personas.nombre, personas.apellido, personas.fechaNacimiento,
infocontacto.numTelefono, infocontacto.numCelular, infocontacto.correo, infocontacto.correoProfesional
FROM personas, perfil, infocontacto
WHERE personas.dni = ? AND personas.dni = perfil.dni
AND personas.dni = infoContacto.dni");
$consulta_datosAdicionales -> bind_param('i',$_SESSION['SESION']['USERNAME']);
$consulta_datosAdicionales -> execute();
$resultadoConsulta_datosAdicionales = $consulta_datosAdicionales -> get_result();
if($resultadoConsulta_datosAdicionales -> num_rows > 0){
    $datosAdicionales = $resultadoConsulta_datosAdicionales -> fetch_assoc();
    //print_r($datosAdicionales);
}

//----
if(is_null($datosAdicionales['nombre'])){
    $_SESSION['ADICIONALES']['NOMBRE'] = "nombre";
}
    else{$_SESSION['ADICIONALES']['NOMBRE'] = $datosAdicionales['nombre'];
}
//----
if(is_null($datosAdicionales['apellido'])){
    $_SESSION['ADICIONALES']['APELLIDO'] = "apellido";
}
    else{$_SESSION['ADICIONALES']['APELLIDO'] = $datosAdicionales['apellido'];
}
//----
if(is_null($datosAdicionales['fechaNacimiento'])){
    $_SESSION['ADICIONALES']['EDAD'] = "No configurada!";
}
    else{$_SESSION['ADICIONALES']['EDAD'] = calcularEdad($datosAdicionales['fechaNacimiento']);
}
//----
if(is_null($datosAdicionales['telefonoFijo'])){
    $_SESSION['ADICIONALES']['FIJO'] = "No configurado!";
}
else{
    $_SESSION['ADICIONALES']['FIJO'] = $datosAdicionales['telefonoFijo'];
}
//----
if(is_null($datosAdicionales['numCelular'])){
    $_SESSION['ADICIONALES']['CELULAR'] = "No configurado!";
}
else{
    $_SESSION['ADICIONALES']['CELULAR'] = $datosAdicionales['numCelular'];
}
//----
if(isset($_SESSION['SESION']['CARGO_ACTUAL'])){
    switch($_SESSION['SESION']['CARGO_ACTUAL']){
        case 1:case 2:case 3:
            $_SESSION['EXTRA']['esCorreoABC'] = FALSE;
        break;
        case 4:case 5:case 6:case 7:
            $_SESSION['EXTRA']['esCorreoABC'] = TRUE;
        break;
    }
    if($_SESSION['EXTRA']['esCorreoABC'] === TRUE){
        if(!is_null($datosAdicionales['correoABC'])){
            $_SESSION['EXTRA']['CORREO_ABC'] = $datosAdicionales['correoABC'];
        }
        else{
            $_SESSION['EXTRA']['CORREO_ABC'] = "No configurado!";
        }
    }
    else{
        if(!is_null($datosAdicionales['correo'])){
            $_SESSION['EXTRA']['CORREO_PER'] = $datosAdicionales['correo'];
        }
        else{
            $_SESSION['EXTRA']['CORREO_PER'] = "No configurado!";
        }
    }
}
//---
if((!isset($_SESSION['EXTRA']['CORREO_PER']))&&(!isset($_SESSION['EXTRA']['CORREO_ABC']))){
    $_SESSION['ADICIONALES']['CORREO_DEF'] = "Configurar correo!";
}
else if((!isset($_SESSION['EXTRA']['CORREO_PER']))&&(isset($_SESSION['EXTRA']['CORREO_ABC']))){
    $_SESSION['ADICIONALES']['CORREO_DEF'] = $_SESSION['EXTRA']['CORREO_ABC'];
}else if((isset($_SESSION['EXTRA']['CORREO_PER']))&&(!isset($_SESSION['EXTRA']['CORREO_ABC']))){
    $_SESSION['ADICIONALES']['CORREO_DEF'] = $_SESSION['EXTRA']['CORREO_PER'];
}else{
    $_SESSION['ADICIONALES']['CORREO_DEF'] = $_SESSION['EXTRA']['CORREO_ABC'];
}
//print_r($_SESSION['ADICIONALES']);
//echo('Inicio sesion <br>');
//echo ($_SESSION['EXTRA']['Logueado']);
header("Location: ../index.php");
exit();