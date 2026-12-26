<?php
include("../conexion.php");
session_start();
if (!isset($_SESSION['inicio_sesion'])) {
    header("Location: ../login.php");
    exit();
}

$con = mysqli_connect($host, $user, $pwd, $bd) or die("Error de conexión");

list($id_alumno, $id_materia) = explode('-', $_POST['alumno_materia']);
$nota = $_POST['nota'];

// Verifica si ya hay una nota
$query_check = "SELECT * FROM notas WHERE dni_alumno = $id_alumno AND id_materia = $id_materia";
$result_check = mysqli_query($con, $query_check);

if (mysqli_num_rows($result_check) > 0) {
    $query = "UPDATE notas SET nota = $nota WHERE dni_alumno = $id_alumno AND id_materia = $id_materia";
} else {
    $query = "INSERT INTO notas (dni_alumno, id_materia, nota) VALUES ($id_alumno, $id_materia, $nota)";
}

mysqli_query($con, $query) or die("Error al guardar nota");
header("Location: index.php");
exit();
?>
