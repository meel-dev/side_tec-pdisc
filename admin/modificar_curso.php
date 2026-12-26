<?php
session_start();
include("../conexion.php");
$con = mysqli_connect($host, $user, $pwd, $bd) or die("Error de conexión");

if (!isset($_GET['id'])) {
    header("Location: cursos.php");
    exit();
}

$id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nuevo_nombre = $_POST['nombre'];
    $stmt = $con->prepare("UPDATE curso SET nombre=? WHERE ID=?");
    $stmt->bind_param("si", $nuevo_nombre, $id);
    $stmt->execute();
    header("Location: cursos.php");
    exit();
}

$res = $con->prepare("SELECT nombre FROM curso WHERE ID=?");
$res->bind_param("i", $id);
$res->execute();
$res->bind_result($nombre);
$res->fetch();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Modificar Curso</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Modificar curso</div>
    <div class="container">
        <form method="POST" class="form">
            <input type="text" name="nombre" value="<?= htmlspecialchars($nombre) ?>" required>
            <input type="submit" value="Guardar cambios">
        </form>
        <a href="cursos.php" class="back-button"><button>← Cancelar</button></a>

    </div>
</body>
</html>