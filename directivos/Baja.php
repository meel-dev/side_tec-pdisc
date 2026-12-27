<?php
   include("../Conexion.php");
   include("../header.php");

   $con = conectar_bd();
   $query="SELECT profesores.CUIL, profesores.nombre, profesores.apellido,DP_profesores.correo_ABC, DP_profesores.situacion_Revista,DP_profesores.toma_Posesion,profesor_titulo.nombreT,DP_profesores.baja,DP_profesores.obs_Baja	FROM profesores,DP_profesores,profesor_titulo WHERE profesores.CUIL=DP_profesores.CUIL_PROF AND profesores.CUIL='$_GET[cuil]'";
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
   <div class="container d-flex column flex mx-4 ">
		<form method="POST" action="Baja-2.php">
			<h3>Dar de Baja a un Profesor</h3><br>
		   <input type="text" name="cuil" value=<?php echo "$row[CUIL]"; ?> hidden>
		   CUIL: <?php
		   echo "$row[CUIL] <br>"
		   ?><br>
			Nombre: <?php echo "$row[nombre]"; ?> <br><br>
	      Apellido: <?php echo "$row[apellido]"; ?><br><br>
	      Correo: <?php echo "$row[correo_ABC]"; ?><br><br>
	      Situacion revista: <?php echo "$row[situacion_Revista]"; ?><br><br>
	      Toma Posesion: <?php echo "$row[toma_Posesion]"; ?><br><br>
			Baja: <?php echo "$row[baja]"; ?>
	      <select name="baja">
				<option value="0">Activo</option>
				<option value="1">Baja</option>
			</select> <br><br>
			Observaciones:<br>
			<input type="textarea" name="obser" value=<?php echo"$row[obs_Baja]"; ?> required> <br><br>
   	
         <input type="submit" value="Enviar datos" class="btn btn-primary">
         <a class="btn btn-danger" href="index.php">  Cancelar</a><br><br> 
      </form>      
   </div>

<?php 
   }
   include("../footer.php");
?>