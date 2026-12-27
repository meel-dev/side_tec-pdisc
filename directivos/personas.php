<?php include("../header.php"); ?>

<div class="container d-flex flex-column ms-2">
	<h2>Personas</h2><br>
	<form method="post" action="AltaPers.php">
        <input type="number" name="dni" placeholder="DNI" min="1000000" required><br><br>
        <input type="text" name="nom" placeholder="Nombre" required><br><br>
        <input type="text" name="ape" placeholder="Apellido" required><br><br>
      	<select name="curso">
			<option value="1ro">1ro</option>
			<option value="2do">2do</option>
			<option value="3ro">3ro</option>
			<option value="4to">4to</option>
			<option value="5to">5to</option>
			<option value="6to">6to</option>
			<option value="7mo">7mo</option>
		</select> <br><br>
		<select name="rol">
			<option value="Profesor">Profesor</option>
			<option value="Alumno">Alumno</option>
		</select> <br><br>
        <input type="number" name="num" placeholder="Numero" required>
        <input type="text" name="calle" placeholder="Calle" required>
        <input type="text" name="local" placeholder="Localidad" required><br><br>
        <input type="text" name="tel" placeholder="Telefono" required><br><br>
      	Baja Estado: <select name="baja">
			<option value="0">Activo</option>
			<option value="1">Baja</option>
		</select> <br><br>
        <input type="text" name="obser" placeholder="Observaciones" required> <br><br>
        <input type="submit" value="Cargar a la BD">
        <button>
      		<a href="index.php"> Volver</a>
		</button>
	</form>
</div>

<?php include("../footer.php"); ?>