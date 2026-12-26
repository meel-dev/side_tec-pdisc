<?php
session_start();
include("../conexion.php");
$con = mysqli_connect($host, $user, $pwd, $bd) or die("Error de conexión");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['alta'])) {
    $nombre = trim($_POST['nombre']);
    $stmt = $con->prepare("INSERT INTO materias (nombre) VALUES (?)");
    $stmt->bind_param("s", $nombre);
    $stmt->execute();
    header("Location: materias.php");
    exit();
}

if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];

    // Primero eliminamos los registros relacionados en profesor_materia_curso
    $stmt = $con->prepare("DELETE FROM profesor_materia_curso WHERE id_materias = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    // Luego eliminamos la materia
    $stmt = $con->prepare("DELETE FROM materias WHERE ID = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: materias.php");
    exit();
}


$resultado = mysqli_query($con, "SELECT * FROM materias");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Materias</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">Gestión de Materias</div>
    <div class="container">

        <form method="POST" class="form">
            <input type="text" name="nombre" placeholder="Nombre de la materia" required>
            <input type="submit" name="alta" value="Agregar Materia">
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
                            <a class="btn-link" href="modificar_materia.php?id=<?= $fila['ID'] ?>">Modificar</a> |
                            <a class="btn-link delete" href="materias.php?eliminar=<?= $fila['ID'] ?>" onclick="return confirm('¿Eliminar esta materia?')">Eliminar</a>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <a href="index.php" class="back-button"><button>← Volver</button></a>
    </div>
</body>
</html>
