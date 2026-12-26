<?php
session_start();
include("../conexion.php");
$con = mysqli_connect($host, $user, $pwd, $bd) or die("Error de conexión");

// Alta
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['alta'])) {
    $nombre = trim($_POST['nombre']);
    $stmt = $con->prepare("INSERT INTO curso (nombre) VALUES (?)");
    $stmt->bind_param("s", $nombre);
    $stmt->execute();
    header("Location: cursos.php");
    exit();
}

// Baja
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    // Eliminar de profesor_materia_curso
    $stmt = $con->prepare("DELETE FROM profesor_materia_curso WHERE id_curso = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Eliminar de alumno_curso
    $stmt = $con->prepare("DELETE FROM alumno_curso WHERE id_curso = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Eliminar curso
    $stmt = $con->prepare("DELETE FROM curso WHERE ID = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: cursos.php");
    exit();
}

// Lista
$resultado = mysqli_query($con, "SELECT * FROM curso");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Cursos</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Gestión de Cursos</div>
    <div class="container">

        <form method="POST" class="form">
            <input type="text" name="nombre" placeholder="Nombre del curso" required>
            <input type="submit" name="alta" value="Agregar Curso">
        </form>

        <table>
            <thead>
                <tr><th>ID</th><th>Nombre</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php while ($fila = mysqli_fetch_array($resultado)) { ?>
                    <tr>
                        <td><?= $fila['ID'] ?></td>
                        <td><?= $fila['nombre'] ?></td>
                        <td>
                            <a class="btn-link" href="modificar_curso.php?id=<?= $fila['ID'] ?>">Modificar</a> |
                            <a class="btn-link delete" href="cursos.php?eliminar=<?= $fila['ID'] ?>" onclick="return confirm('¿Eliminar este curso?')">Eliminar</a>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <a href="index.php" class="back-button"><button>← Volver</button></a>
    </div>
</body>
</html>
