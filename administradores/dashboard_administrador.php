<?php
    include('header_administrador.php');
    //include_once("../Conexion.php");

    //if(isset($_SESSION['dniPersona']) && ($_SESSION['cargoPersona'] = "7") || ($_SESSION['cargoPersona'] = "7;5") || ($_SESSION['cargoPersona'] = "7;6")){
?>

<head>
    <title>Inicio: administrador</title>
</head>

<div class="container">
    <h2>Informacion para administrador</h2>
    <p>Bienvenido administrador, aquí puede ver información relevante sobre la gestión escolar y el rendimiento de los estudiantes.</p>
</div>

<?php
        include('../footer.php');
    //}
    //else{
        //header('Location: ../login/index.php');
        //exit();
    //}
?>