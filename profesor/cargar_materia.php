<?php
    session_start();
    require "../Conexion.php";
    $con = mysqli_connect($host, $user, $pwd, $bd) or die("Error de conexión");

    // Obtener materias disponibles
    $materias = mysqli_query($con, "SELECT * FROM materias");

    // Obtener cursos disponibles
    $cursos = mysqli_query($con, "SELECT * FROM curso");

    // Obtener ID del profesor logueado
    $dni_profesor = $_SESSION['usuario'];

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $id_materia = $_POST['materia'];
        $id_curso = $_POST['curso'];

        // Verificamos que no esté ya asignado
        $check = mysqli_query($con, "SELECT * FROM profesor_materia_curso WHERE id_profesor = '$dni_profesor' AND id_materias = '$id_materia' AND id_curso = '$id_curso'");
        if (mysqli_num_rows($check) == 0) {
            $insert = mysqli_query($con, "INSERT INTO profesor_materia_curso (id_profesor, id_materias, id_curso) VALUES ('$dni_profesor', '$id_materia', '$id_curso')");
            if ($insert) {
                $mensaje_exito="✅ Materia cargada correctamente";
            } else {
                $mensaje_error="❌ Error al asignar materia";
            }
        } else {
            $mensaje_error=" Ya estás asignado a esa materia y curso";
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cargar Materia</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="header">
        <span>Asignar Materia a Curso</span>
        <a href="editar_perfil.php" class="profile-icon" title="Editar perfil">
            <img src="../perfil.png" alt="Perfil">
        </a>
    </div>    

    <div class="container">
        <?php if (!empty($mensaje_error)): ?>
            <div class="error-message">
                <p>⚠️ <?php echo htmlspecialchars($mensaje_error); ?></p>
            </div>
        <?php elseif (!empty($mensaje_exito)): ?>
            <div class="success-message">
                <?php echo $mensaje_exito; ?>
            </div>
        <?php endif; ?>
        
        <h2>📝 Cargar Nueva Materia</h2>

        <form method="POST" class="formulario">
            <label for="materia">Materia:</label>
            <select name="materia" id="materia" required>
                <option value="" disabled selected>Seleccione una materia</option>
                <?php while($m = mysqli_fetch_assoc($materias)) { ?>
                    <option value="<?= $m['ID'] ?>"><?= $m['nombre'] ?></option>
                <?php } ?>
            </select><br><br>

            <label for="curso">Curso:</label>
            <select name="curso" id="curso" required>
                <option value="" disabled selected>Seleccione un curso</option>
                <?php while($c = mysqli_fetch_assoc($cursos)) { ?>
                    <option value="<?= $c['ID'] ?>"><?= $c['nombre'] ?></option>
                <?php } ?>
            </select><br><br>

            <input type="submit" value="Asignar Materia">
        </form>
        <a href="index.php" class="back-button"><button>← Volver</button></a>
    </div>
</body>
</html>
