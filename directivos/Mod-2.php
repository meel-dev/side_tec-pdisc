<?php
   include("../Conexion.php");
   include("../header.php");

   $Con = conectar_bd();
   $query="select * from personas WHERE DNI='$_POST[dni]'";
   $resultado=mysqli_query($Con,$query) or die ("error de consulta");//guarda todos los datos

   while($row=mysqli_fetch_array($resultado)){//crea un array
      //echo "$row[DNI]  ";
      //echo "$row[Nombre]  ";
      //echo "$row[Apellido]  ";
      //echo "$row[Curso]  ";
      //echo "$row[Rol]  ";
      //echo "$row[Numero]  ";
      //echo "$row[Calle]";
      //echo "$row[Localidad]";
      //echo "$row[Numero_de_telefono]  ";
      //echo "$row[Baja]  ";
      //echo "$row[Observacion_baja]  ";
      //echo "$row[Fecha_baja]<br>";
?>
   <div class="container d-flex column flex ms-2">
      <form method="POST" action="Modificacion.php">
         DNI: <?php
         echo "$row[DNI] <br>";
         ?>
         <input type="text" name="dni" value=<?php echo "$row[DNI]"; ?> hidden> <br>
         Nombre: <input type="text" name="nom" value=<?php echo "$row[Nombre]"; ?>><br>
         Apellido: <input type="text" name="ape" value=<?php echo "$row[Apellido]"; ?>><br>
         Curso: <input type="text" name="curso" value=<?php echo "$row[Curso]"; ?>><br>
         Rol: <input type="text" name="rol" value=<?php echo "$row[Rol]"; ?>><br>
         Numero: <input type="text" name="num" value=<?php echo "$row[Numero_Calle]"; ?>><br>
         Calle: <input type="text" name="calle" value=<?php echo "$row[Calle]"; ?>><br>
         Localidad: <input type="text" name="local" value=<?php echo "$row[Localidad]"; ?>><br>
         Telefono: <input type="text" name="tel" value=<?php echo "$row[Telefono]"; ?>><br>
         Baja: <input type="text" name="baja" value=<?php echo "$row[Baja]"; ?>><br>
         Observaciones: <input type="text" name="obsB" value=<?php echo "$row[Observacion_Baja]"; ?>><br>
         Fecha de baja: <input type="text" name="fechaB" value=<?php echo "$row[Fecha_Baja]"; ?>><br>
         <input type="submit">
      </form>      
   </div>

<?php 
   }
   include("../footer.php");
?>