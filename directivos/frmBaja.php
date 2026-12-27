<?php 
include("../header.php");
include("../Conexion.php");
?>
<div class="container d-fluid flex-column ms-2">
	<h1>BAJA BASE DE DATOS: PAÑOL</h1><br><br>
	<h2>Personas</h2>
	<form method="post" action="AltaUser.php">
		<input type="text" name="dni" placeholder="DNI"><br>
		<input type="submit">		
        <button>
      		<a href="index.php"> Volver</a>
		</button>

	</form>
</div>



<?php 
include("../footer.php");
?>