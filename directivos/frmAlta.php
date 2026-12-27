<?php 
include("../header.php"); 
include("../Conexion.php");
$Con = conectar_bd();
?>
<script src="scripts.js"></script>
<div class="container d-flex flex-column ms-4">
	<form method="POST" action="#">
			<h4>Agregar profesor</h4><br>
			<input type="number" name="cuil" placeholder="Cuil" maxlength="11" required> <br><br>
			<input type="password" name="pwd" placeholder="Contraseña" maxlength="40" required>
			<input type="checkbox" onclick="ShowPassword()">Mostrar contraseña  <br><br>
			<input type="submit" value="Buscar">
	</form>
	<form method="POST" action="Alta-2.php">
		<?php
			if($_SERVER["REQUEST_METHOD"] == "POST"){
				$Query = "SELECT CUIL FROM profesores";
				$resultado = mysqli_query($Con,$Query) or die("Error de Conexion");
				$encontro = 0;
				while($fila = mysqli_fetch_array($resultado)){
					if($fila['CUIL'] == $_POST['cuil']){
						echo 'Ya existe ese cuil, ingrese otro';
					}
					else{
						echo 'Presione el boton de "Guardar datos"';
						$encontro = 1;
					}

				}
				if($encontro != 0){
					echo '<input type="number" name="cuil" value='.$_POST['cuil'].' hidden>';
					echo '<input type="password" name="pwd" value='.$_POST['pwd'].' hidden>';
					echo '<input type="submit" value="Guardar datos">';
				}
			}
		?>
	</form>
</div> 

<?php include("../footer.php"); ?>