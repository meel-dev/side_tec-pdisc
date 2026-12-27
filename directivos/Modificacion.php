<?php 
include("Conexion.php");

$con = mysqli_connect($Host,$User,$Pwd,$BD) or die("Error de Conexion a la Base de Datos.");

$query="UPDATE Persona SET
		Nombre='$_POST[nom]',
		Apellido='$_POST[ape]',
		Curso='$_POST[curso]',
		Rol='$_POST[rol]',
        Numero='$_POST[num]',
        Calle='$_POST[calle]',
		Localidad='$_POST[local]', 
        Numero_de_telefono='$_POST[tel]',
        Baja='$_POST[baja]',
        Observacion_baja='$_POST[obsB]',
        Fecha_baja='$_POST[fechaB]' 
		WHERE DNI='$_POST[dni]'";

mysqli_query($con,$query) or die ("error de consulta");

echo "Datos actualizados";
?>
<br><br>
<form method="POST" action="..\frmMod.html">
<input type="submit" value="Volver">
</form>
