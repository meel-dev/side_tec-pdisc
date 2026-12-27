<?php
include("../header.php");
include("../Conexion.php");
?>
<div class="container d-flex column flex ms-2">
	<form method="post" action="Mod-2.php">
		<h1> Formulario de Modificación</h1>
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