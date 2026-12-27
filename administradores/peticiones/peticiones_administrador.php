<?php
    include('../header_administrador.php');
    include_once('../../Conexion.php');
    $Con = conectar_bd();

    if(isset($_SESSION['dniPersona']) && ($_SESSION['cargoPersona'] = "7") || ($_SESSION['cargoPersona'] = "7;5") || ($_SESSION['cargoPersona'] = "7;6")){
?>


<?php
        include('../footer.php');
    }
    else{
        header('Location: ../login/index.php');
        exit();
    }
?>