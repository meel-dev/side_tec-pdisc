<?php
session_start(); // Iniciar sesión al comienzo 
//--------------------------------------conexion
$EsIndex = 1;
if(!isset($_SESSION['EXTRA']['Logueado'])){
    $_SESSION['EXTRA']['Logueado'] = FALSE;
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


// // conexionectar a la base de datos conexion manejo de errores
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
// try {
//     $conexion = mysqli_conexionnect($Host,$UserBD,$PasswordBD,$BD) or die("Error de conexion a la base de datos");
// } catch (Exception $e) {
//     die('Fallo de conexionexión: ' . $e->getMessage());
// }

//--------------------------------------conexion


// Recibir el año y división desde la URL de manera segura
$anio = mysqli_real_escape_string($conexion, $_GET['anio']);
$division = mysqli_real_escape_string($conexion, $_GET['division']);

// Inicializar variables para evitar que estén indefinidas
$orderBy = isset($_GET['orderBy']) ? $_GET['orderBy'] : 'nombre'; // Default es 'nombre'
$status = isset($_GET['status']) ? $_GET['status'] : '0'; // Default es alta (0)

// Validación para evitar inyecciones SQL en la variable de ordenamiento
$validColumns = ['nombre', 'apellido'];
if (!in_array($orderBy, $validColumns)) {
    $orderBy = 'nombre'; // Default si no es válido
}

// Validación del filtro de estado
$validStatus = ['0', '1']; // 0 = Alta, 1 = Baja
if (!in_array($status, $validStatus)) {
    $status = '0'; // Default si no es válido
}

// conexionsulta preparada para obtener el ID del curso basado en el año y la división
$queryIDcurso = $conexion->prepare("SELECT id FROM curso WHERE anio = ? AND division = ?");
$queryIDcurso->bind_param("ss", $anio, $division);
$queryIDcurso->execute();
$resultID = $queryIDcurso->get_result();

// Obtener el ID del curso
$res = $resultID->fetch_assoc();
$idCurso = $res['id'] ?? null; // Aquí tienes el id del curso

// Verificar si se obtuvo un ID de curso válido
if (!$idCurso) {
    die("No se encontró un curso para el año $anio y la división $division.");
}

// Mostrar el valor del id para depuración
echo "ID del curso: " . $idCurso;

// conexionstruir la conexionsulta para obtener los alumnos
$queryAlumno = $conexion->prepare("SELECT 
        personas.dni AS DNI_alumno,
        personas.nombre,
        personas.apellido,
        curso.anio,
        curso.division,
        curso.orientacion,
        curso.turno
    FROM personas
    JOIN alumno ON personas.dni = alumno.dni
    JOIN curso ON alumno.idCurso = curso.id
    WHERE curso.id = ? AND alumno.baja = ?");
$queryAlumno->bind_param("ii", $idCurso, $status);
$queryAlumno->execute();
$result = $queryAlumno->get_result();

if (isset($result)){
    echo("¡Sí funciona!");
}
?>


<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" conexiontent="width=device-width, initial-scale=1.0">
    <title>Listado de Alumnos</title>
</head>
<body>
    <header>
        <h1 class='text-center-titulo'>Listado de Alumnosss </h1>
    </header>

    <div class='conexiontainer-table'>
        <!-- Tabla de resultados -->
        <table class='table table-striped'>
            <thead class='table-sky-blue'>
                <tr>
                    <th>DNI</th>
                    <th>Nombre</th>
                    <th>Apellido</th>
                    <th>Orientacion</th>
                    <th>Turno</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $row['DNI_alumno']; ?></td>
                    <td><?php echo $row['nombre']; ?></td>
                    <td><?php echo $row['apellido']; ?></td>
                    <td><?php echo $row['orientacion']; ?></td>
                    <td><?php echo $row['turno']; ?></td>
                    <td class="acciones">
                        <a class="btn-accion" href="./libroMatriz/vistaLibro.php?alumno=<?php echo $row['DNI_alumno']; ?>&curso=<?php echo $idCurso; ?>">
                            <img src="../SVG/lapiz.svg" alt="libroMatriz" class="iconexiono">
                        </a>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <br>

    <script>
        function changeFilter() {
            var selectedOrder = document.getElementById("orderSelect").value;
            var selectedStatus = document.getElementById("statusSelect").value;
            window.location.href = "?orderBy=" + selectedOrder + "&status=" + selectedStatus;
        }
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
</body>
</html>
