<?php
    include("../conexion.php");
    session_start();
    if (!isset($_SESSION['inicio_sesion'])) {
        header("Location: ../login.php");
        exit();
    }

    $dni_profesor = $_SESSION['usuario'];

    $con = mysqli_connect($host, $user, $pwd, $bd) or die("ERROR DE CONEXIÓN");

    // Traer materias y cursos del profesor
    $query = "
        SELECT m.nombre AS materia, c.nombre AS curso
        FROM profesor_materia_curso pmc
        JOIN materias m ON m.ID = pmc.id_materias
        JOIN curso c ON c.ID = pmc.id_curso
        WHERE pmc.id_profesor = $dni_profesor
    ";
    $resultado = mysqli_query($con, $query) or die("Error en consulta");
    
    $query2 = "SELECT usuarios.DNI, datos_personales.Nombre,datos_personales.Apellido FROM usuarios, datos_personales WHERE usuarios.DNI=datos_personales.DNI_user and usuarios.DNI=$_SESSION[usuario]"; //trae todos los datos de los usuarios
    $res_nombre=mysqli_query($con,$query2) or die ("error de consulta");
    $nombre_profesor = "Profesor"; // Valor por defecto por si no hay coincidencia
    if ($fila_nombre = mysqli_fetch_assoc($res_nombre)) {
        $nombre_profesor = $fila_nombre['Nombre']." ".$fila_nombre['Apellido'];
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Profesor</title>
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
            <h2>Bienvenido, <?= $nombre_profesor; ?></h2>
        </div>

        <div class="seccion">
            <h3>📚 Materias y Cursos Asignados</h3>
            <ul class="list">
                <?php while ($row = mysqli_fetch_array($resultado)) { ?>
                    <li><?= $row['materia'] . " - " . $row['curso']; ?></li>
                <?php } ?>
            </ul>
        </div>

        <div class="button-group">
            <a href="cargar_materia.php" ><button>➕ Cargar Materias</button></a>
            <a href="cargar_notas.php" ><button>📝 Cargar Notas</button></a><br><br>
            <a href="../cerrar_sesion.php" ><button>🚪 Cerrar sesión</button></a>
        </div>
    </div>
</body>
</html>

