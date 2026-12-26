<?php
	include("../conexion.php");
	session_start();
	if (!isset($_SESSION['inicio_sesion'])) {
		header("Location: ../login.php");
		exit();
	}

	$dni_alumno = $_SESSION['usuario'];
	$con = mysqli_connect($host, $user, $pwd, $bd) or die("ERROR DE CONEXION");
	
	$query2 = "SELECT usuarios.DNI, datos_personales.Nombre,datos_personales.Apellido FROM usuarios, datos_personales WHERE usuarios.DNI=datos_personales.DNI_user and usuarios.DNI=$_SESSION[usuario]"; //trae todos los datos de los usuarios
    $res_nombre=mysqli_query($con,$query2) or die ("error de consulta");
    $nombre_alumno = "Alumno"; // Valor por defecto por si no hay coincidencia
    if ($fila_nombre = mysqli_fetch_assoc($res_nombre)) {
        $nombre_alumno = $fila_nombre['Nombre']." ".$fila_nombre['Apellido'];
    }

// Materias y curso
$query = "
    SELECT m.nombre AS materia, c.nombre AS curso
    FROM alumno_curso ac
    JOIN curso c ON c.ID = ac.id_curso
    JOIN profesor_materia_curso pmc ON pmc.id_curso = c.ID
    JOIN materias m ON m.ID = pmc.id_materias
    WHERE ac.id_alumno = $dni_alumno
";
$resultado = mysqli_query($con, $query);

// Notas
$query_notas = "
    SELECT m.nombre as materia, n.nota
    FROM notas n
    JOIN materias m ON m.ID = n.id_materia
    WHERE n.dni_alumno = $dni_alumno
";
$notas = mysqli_query($con, $query_notas);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Alumno</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">
        <span>Panel de Alumno</span>
        <a href="editar_perfil.php" class="profile-icon" title="Editar perfil">
            <img src="../perfil.png" alt="Perfil">
        </a>
    </div>
    <div class="container">
        <div class="bienvenida">
            <h2>Bienvenido, <?= $nombre_alumno; ?></h2>
        </div>

        <div class="seccion">
            <h3>📘 Materias y Curso</h3>
            <ul class="list">
                <?php while ($row = mysqli_fetch_array($resultado)) { ?>
                    <li><?= $row['materia'] . " - " . $row['curso']; ?></li>
                <?php } ?>
            </ul>
        </div>

        <div class="seccion">
            <h3>📑 Notas</h3>
            <ul class="list">
                <?php while ($row = mysqli_fetch_array($notas)) { ?>
                    <li><?= $row['materia'] . ": " . $row['nota']; ?></li>
                <?php } ?>
            </ul>
        </div>

        
        <a href="../cerrar_sesion.php"><button>🚪 Cerrar sesión</button></a>
        
    </div>
</body>
</html>

