<?php
    require('./srv/session_check.php');
    switch($_SESSION['SESION']['CARGO_ACTUAL']){
        case 1:
            $txtCargo = "Invitado";
        break;
        case 2:
            $txtCargo = "Padre";
            $avisCorreo = 'correo@ejemplo.com';
        break;
        case 3:
            $txtCargo = "Alumno";
            $avisCorreo = 'correo@ejemplo.com';
        break;
        case 4:
            $txtCargo = "Preceptor";
            $avisCorreo = 'correo@abc.gob.ar';
        break;
        case 5:
            $txtCargo = "Profesor";
            $avisCorreo = 'correo@abc.gob.ar';
        break;
        case 6:
            $txtCargo = "Directivo";
            $avisCorreo = 'correo@abc.gob.ar';
        break;
        case 7:
            $txtCargo = "Administrador";
            $avisCorreo = 'correo@abc.gob.ar';
        break;
    }
    if($_SESSION['ADICIONALES']['CORREO_DEF'] === "No configurado!"){
        $correo = '<input type="mail" name="confCorreo" id="confCorreo" placeholder="'.$avisCorreo.'"';
        $label = '<label for="confCorreo"><strong>Correo: </strong></label>';
    }
    else{
        if(isset($_SESSION['EXTRA']['CORREO_PER']) && $_SESSION['ADICIONALES']['CORREO_DEF']==$_SESSION['EXTRA']['CORREO_PER']){
            // echo('Correo');
            $correo = '<input type="mail" name="confCorreo" id="confCorreo" value="'.$_SESSION['ADICIONALES']['CORREO_DEF'].'" placeholder="'.$avisCorreo >'"';
            $label = '<label for="confCorreo"><strong>Correo electronico: </strong></label>';
        }
        else if(isset($_SESSION['EXTRA']['CORREO_ABC']) && $_SESSION['ADICIONALES']['CORREO_DEF']==$_SESSION['EXTRA']['CORREO_ABC']){
            // echo('CorreoABC');
            $correo = '<input type=mail name="confCorreoABC" id="confCorreo" value="'.$_SESSION['ADICIONALES']['CORREO_DEF'].'" placeholder="'.$avisCorreo >'"';
            $label = '<label for="confCorreo"><strong>Correo ABC: </strong></label>';
        }
    }
?>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="ie=edge">
        <link rel="shortcut icon" href="favicon.png" type="image/x-icon">
        <title>SIDE: Perfil</title>        
    </head>
    <body>
        <?php
            if(!isset($_POST['editMode'])){
                include('./srv/perf_base.html');
            }
            else{
                include('./srv/perf_edit.html');
            }
        ?>
    </body>
</html>
<?php
    // echo("---------------Debug--------------<br>");
    // if (!empty($_SESSION)) {
    //     foreach ($_SESSION as $key => $value) {
    //         echo "\$_SESSION[$key] : $value<br>";
    //     }
    // } else {
    //     echo "No hay variables de sesión.<br>";
    // }
?>