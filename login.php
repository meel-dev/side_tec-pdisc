<?php
include("conexion.php");
session_start();
if (isset($_SESSION['inicio_sesion'])) {
	if ($_SESSION['permiso'] == 1) {
		header('Location: admin/index.php');
	} elseif ($_SESSION['permiso'] == 2) {
		header('Location: profesor/index.php');
	} else {
		header('Location: alumno/index.php');
	}
	exit();
}

$con = mysqli_connect($host, $user, $pwd, $bd) or die("Error de conexión");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
	if (isset($_POST['dni']) && isset($_POST['passw'])) {
		$dni = $_POST['dni'];
		$contrasena = $_POST['passw'];

		$query = "SELECT * FROM usuarios WHERE DNI = $dni and (Baja=0 or Baja is NULL)";
		$result = mysqli_query($con, $query) or die("Error de consulta");

		if ($result) {
			$usuario = mysqli_fetch_assoc($result);

			if ($usuario && $usuario['Contrasena'] == $contrasena) {
				$_SESSION['inicio_sesion'] = true;
				$_SESSION['usuario'] = $usuario['DNI'];
				$_SESSION['permiso'] = $usuario['Permiso'];

				if ($usuario['Permiso'] == 1) {
					header('Location: admin/index.php');
				} elseif ($usuario['Permiso'] == 2) {
					header('Location: profesor/index.php');
				} else {
					header('Location: alumno/index.php');
				}
				exit();
			} else {
				$error = "DNI o contraseña incorrectos.";
			}
		}
	}
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<title>Iniciar sesión</title>
	<link rel="stylesheet" href="login.css">
</head>
<body>
	<div class="login-container">
		<div class="login-left">
			<h1>¡Bienvenido!</h1>
			<p>Accedé a tu panel según tu rol</p>
		</div>
		<div class="login-right">
			<h2>Iniciar sesión</h2>
			<form method="POST" action="">
				<input type="text" name="dni" placeholder="DNI" required>
				<input type="password" name="passw" placeholder="Contraseña" required>
				<button type="submit">Ingresar</button>
				<?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
			</form>
		</div>
	</div>

</body>
</html>
