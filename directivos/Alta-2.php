<?php
   include("../Conexion.php");
   $Con = conectar_bd(); //LLAMAR FUNCION QUE CONECTA A LA BD
   $Query = "INSERT INTO usuario_sistema (ID,DNI-CUIL,Tipo_Documento,Password,Fecha_Creacion,id_cargo)
   VALUES (NULL,NULL,NULL,'$_POST[pwd]','2024-07-02',3)"; //mando los datos ingresados a la tabla usuarios_sistema
   
   mysqli_query($Con,$Query) or die("Error de Consulta");
   //--------------
   $_SESSION['message']='La carga fue exitosa';
   $_SESSION['type']='success';
   header("Location: index.php");
   exit();
   ?>
   