<?php
   include("../Conexion.php");
   include("../header.php");

   $con = conectar_bd();
   $query="SELECT profesores.CUIL, profesores.nombre, profesores.apellido,DP_profesores.correo_ABC, DP_profesores.situacion_Revista,DP_profesores.toma_Posesion,profesor_titulo.nombreT,DP_profesores.baja  FROM profesores,DP_profesores,profesor_titulo WHERE profesores.CUIL=DP_profesores.CUIL_PROF AND profesores.CUIL='$_GET[cuil]'";
   $resultado=mysqli_query($con,$query) or die ("error de consulta");//guarda todos los datos

   while($row=mysqli_fetch_array($resultado)){//crea un array
      //echo "$row[CUIL]  ";
      //echo "$row[Nombre]  ";
      //echo "$row[Apellido]  ";
      //echo "$row[Correo]  ";
      //echo "$row[SR]  ";
      //echo "$row[TP]  ";
      //echo "$row[Titulo]";
      //echo "$row[Baja]";
?>
   <div class="container d-flex column flex ms-4">
      <form method="POST" action="Modificacion.php">
         <h3>Modificar datos del Profesor</h3><br>
         CUIL: <?php
         echo "$row[CUIL] ";
         ?>
         <input type="number" name="cuil" placeholder="CUIL" value=<?php echo "$row[CUIL]"; ?> hidden> <br><br>
         <input type="text" name="nom" placeholder="Nombre" value=<?php echo "$row[nombre]"; ?>><br><br>
         <input type="text" name="ape" placeholder="Apellido" value=<?php echo "$row[apellido]"; ?>><br><br>
         <input type="text" name="correo" placeholder="Correo ABC" value=<?php echo "$row[correo_ABC]"; ?>><br><br>
         <select name="situacion_revista">
            <option value="TITULAR">Titular</option>
            <option value="PROVISIONAL">Provisional</option>
            <option value="SUPLENTE">Suplente</option>
         </select><br><br>
         <input type="date" name="tomaP" placeholder="Toma Posicion" value=<?php echo "$row[toma_Posesion]"; ?>><br><br>
         <input type="text" name="titulo" placeholder="Titulo Nombre" value=<?php echo "$row[nombreT]"; ?>><br><br>
         <input type="text" name="baja" placeholder="Baja" value=<?php echo "$row[baja]"; ?>><br><br>
         <input type="submit" value="Enviar datos" class="btn btn-primary">
         <a class="btn btn-danger" href="index.php">  Cancelar</a><br><br> 
      </form>      
   </div>

<?php 
   }
   include("../footer.php");
?>