<?php
include("../conexion.php");
session_start();
if (!isset($_SESSION['inicio_sesion'])) {
    header("Location: ../login.php");
    exit();
}

$dni_profesor = $_SESSION['usuario'];
$con = mysqli_connect($host, $user, $pwd, $bd) or die("Error de conexión");

// Selecciona alumnos, materias y cursos
$query = "
    SELECT a.id_alumno, dp.Nombre, dp.Apellido, m.ID as id_materia, m.nombre AS materia
    FROM alumno_curso a
    JOIN datos_personales dp ON dp.DNI_user = a.id_alumno
    JOIN curso c ON c.ID = a.id_curso
    JOIN profesor_materia_curso pmc ON pmc.id_curso = c.ID
    JOIN materias m ON m.ID = pmc.id_materias
    WHERE pmc.id_profesor = $dni_profesor
";

$res = mysqli_query($con, $query);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cargar Notas</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">
        <span>Cargar Notas</span>
        <a href="editar_perfil.php" class="profile-icon" title="Editar perfil">
            <img src="../perfil.png" alt="Perfil">
        </a>
    </div>

    <div class="container">
        <h2>📋 Ingresar Nota de Alumno</h2>

        <form method="POST" action="guardar_nota.php" class="formulario">
            <label for="alumno_materia">Alumno:</label>
            <select name="alumno_materia" id="alumno_materia" required>
                <?php while ($f = mysqli_fetch_array($res)) { ?>
                    <option value="<?= $f['id_alumno'] ?>-<?= $f['id_materia'] ?>">
                        <?= $f['Nombre'] . " " . $f['Apellido'] . " - " . $f['materia'] ?>
                    </option>
                <?php } ?>
            </select><br><br>

            <label for="nota">Nota:</label>
            <input type="number" name="nota" id="nota" min="1" max="10" required><br><br>

            <input type="submit" value="Guardar Nota">
        </form>
        <a href="index.php" class="back-button"><button>← Volver</button></a>

    </div>
</body>
</html>
