<?php
session_start(); // Iniciar sesión al comienzo

// Verificar si el usuario está logueado
if (!isset($_SESSION['EXTRA']['Logueado']) || $_SESSION['EXTRA']['Logueado'] !== TRUE) {
    echo "Usuario no logueado.";
    exit();
}

// Definir la ruta raíz para cargar los archivos requeridos
$Raiz = explode('/', __DIR__);
for ($i=0; $i < 1; $i++) { 
    array_pop($Raiz);
}
$RaizDef = NULL;
foreach ($Raiz as $Directorio) {
    if ($RaizDef == NULL) {
        $RaizDef = '/';
    } else {
        $RaizDef = $RaizDef . $Directorio . '/';
    }
}
$RaizDef = $RaizDef . "srv/";
require($RaizDef . 'utilidades.php');

// Obtener el DNI del usuario en la sesión y mostrar información de la sesión
echo "<h1>Estás interactuando con: {$_SESSION['SESION']['USERNAME']}</h1>";
echo "<h2>DNI: {$_SESSION['SESION']['USERNAME']}</h2>";
echo "<h2>CARGO: {$_SESSION['SESION']['CARGO_ACTUAL']}</h2>";


// Consulta para obtener los cursos con sus divisiones según el DNI del usuario
$queryCurso = "SELECT 
        personas.dni,
        personas.nombre,
        personas.apellido,
        curso.anio, 
        curso.division, 
        curso.orientacion, 
        curso.turno
    FROM 
        personas
    JOIN 
        preceptorCurso ON personas.dni = preceptorCurso.dni
    JOIN 
        curso ON preceptorCurso.idCurso = curso.id
    WHERE personas.dni = '{$_SESSION['SESION']['USERNAME']}'"; 

$resultCursos = mysqli_query($conexion, $queryCurso) or die("ERROR AL OBTENER CURSOS");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de Cursos</title>
    <link rel="stylesheet" href="../CSS/header.css">
    <link rel="stylesheet" href="../CSS/index.css">
</head>
<body>
    <header>
        <h1 class='text-center-titulo'>Cursos Asignados</h1><br>
    </header>

    <div class='container-table'>
        <table class='table table-striped'>
            <thead class='table-sky-blue'>
                <tr>
                    <th>Año</th>
                    <th>División</th>
                    <th>Orientación</th>
                    <th>Turno</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $anioActual = ''; // Variable para agrupar por año
                while($rowCurso = mysqli_fetch_array($resultCursos)) { 
                    // Si el año cambia, lo mostramos de nuevo
                    if ($anioActual != $rowCurso['anio']) {
                        $anioActual = $rowCurso['anio'];
                    ?>
                    <tr>
                        <td><?php echo $rowCurso['anio']; ?></td>
                        <td colspan="4"></td> <!-- Columnas vacías para alinear la división -->
                    </tr>
                    <?php } ?>
                    <tr>
                        <td></td> <!-- Año ya mostrado, celda vacía -->
                        <td><?php echo $rowCurso['division']; ?></td>
                        <td><?php echo $rowCurso['orientacion']; ?></td>
                        <td><?php echo $rowCurso['turno']; ?></td>
                        <td>
                            <!-- Botón que redirige con la información del curso -->
                            <form action="listadoAlumnos.php" method="GET">
                                <input type="hidden" name="anio" value="<?php echo $rowCurso['anio']; ?>">
                                <input type="hidden" name="division" value="<?php echo $rowCurso['division']; ?>">
                                <button type="submit" class="btn btn-primary">Seleccionar</button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
</body>
</html>
